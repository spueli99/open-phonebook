<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Provisioning\ProvisioningRequest;
use OpenPhonebook\V2\Provisioning\YealinkT54wBuildingAdapter;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BuildingDoorProfileTest extends TestCase
{
    public function testHouseSpecificEncryptedDoorCodeAndDeviceConfig(): void
    {
        $database = SqliteV2ConnectionFactory::memory();
        SqliteV2Schema::initialize($database);
        $locations = new LocationRepository($database);
        $manager = new LocationManagementService($locations);
        $site = $manager->createSite('WEG');
        $house13 = $manager->createBuilding($site->id, 'Haus 13', 'H13');
        $house5 = $manager->createBuilding($site->id, 'Haus 5', 'H05');
        $unit20 = $manager->createUnit($house13->id, 'Wohnung 20', 'WE20');
        $unit08 = $manager->createUnit($house5->id, 'Wohnung 08', 'WE08');
        $catalog = new SqliteDeviceCatalogRepository($database);
        $model = new DeviceModel('t54w-model', 'Yealink', 'SIP-T54W', '96.87.0.20');
        $catalog->addModel($model);
        $devices = new DeviceManagementService($catalog, $locations);
        $we20 = new DeviceIdentity('we20-phone', 'Yealink', 'SIP-T54W', '02:aa:bb:cc:dd:20');
        $we08 = new DeviceIdentity('we08-phone', 'Yealink', 'SIP-T54W', '02:aa:bb:cc:dd:08');

        foreach ([[$we20, $unit20->id, $house13->id], [$we08, $unit08->id, $house5->id]] as $entry) {
            $devices->register(new ManagedDevice($entry[0], $model->id, $entry[1], 'WE Telefon', true, $entry[2]));
            $devices->transition($entry[0]->deviceId, DeviceLifecycleStatus::Approved);
        }

        $key = str_repeat('k', 64);
        $doors = new BuildingDoorProfileRepository($database, $key);
        $doors->save($house13->id, 'sip:door@10.30.30.13', '731942');
        $row = $database->query('SELECT encrypted_dtmf FROM v2_building_door_profiles');
        self::assertInstanceOf(\PDOStatement::class, $row);
        $cipher = $row->fetchColumn();
        self::assertIsString($cipher);
        self::assertStringNotContainsString('731942', $cipher);
        self::assertTrue($doors->configured($house13->id));
        self::assertFalse($doors->configured($house5->id));
        $savedHouse = $doors->forBuilding($house13->id);
        self::assertNotNull($savedHouse);
        self::assertSame('731942', $savedHouse['dtmf_code']);
        self::assertNull($doors->forBuilding($house5->id));

        $adapter = new YealinkT54wBuildingAdapter($catalog, $doors);
        $request = new ProvisioningRequest($we20->deviceId, 'rev1', 'https://localhost/provision/');
        $unverified = $adapter->render($we20, $request, ['display_name' => 'WE20']);
        self::assertStringNotContainsString('731942', $unverified->content);

        $catalog->setCapability($model->id, DeviceCapability::DirectSip, CapabilityVerification::DeviceTested);
        $catalog->setCapability($model->id, DeviceCapability::DoorUnlock, CapabilityVerification::DeviceTested);
        $configured = $adapter->render($we20, $request, ['display_name' => 'WE20']);
        self::assertStringContainsString('account.1.dtmf.type = 1', $configured->content);
        self::assertStringContainsString('linekey.1.type = 13', $configured->content);
        self::assertStringContainsString('linekey.1.value = sip:door@10.30.30.13', $configured->content);
        self::assertStringContainsString('linekey.2.type = 11', $configured->content);
        self::assertStringContainsString('linekey.2.value = 731942', $configured->content);

        $other = $adapter->render(
            $we08,
            new ProvisioningRequest($we08->deviceId, 'rev1', 'https://localhost/provision/'),
            ['display_name' => 'WE08']
        );
        self::assertStringNotContainsString('731942', $other->content);
        self::assertStringNotContainsString('sip:door@10.30.30.13', $other->content);

        $doors->save($house13->id, 'sip:door@10.30.30.13', '846275');
        $changed = $adapter->render($we20, $request, ['display_name' => 'WE20']);
        self::assertStringContainsString('linekey.2.value = 846275', $changed->content);
        self::assertStringNotContainsString('731942', $changed->content);
        self::assertNotSame($configured->configurationRevision, $changed->configurationRevision);
    }

    public function testRejectsInvalidCodeAndWrongEncryptionKey(): void
    {
        $database = SqliteV2ConnectionFactory::memory();
        SqliteV2Schema::initialize($database);
        $locations = new LocationRepository($database);
        $house = (new LocationManagementService($locations))->createSite('WEG');
        $building = (new LocationManagementService($locations))->createBuilding($house->id, 'Haus 13', 'H13');
        $doors = new BuildingDoorProfileRepository($database, str_repeat('a', 64));
        $doors->save($building->id, 'sip:door@10.30.30.13', '5678');

        try {
            $doors->save($building->id, 'sip:door@10.30.30.13', "1234\naccount.1.password = pwn");
            self::fail('Injected door codes cannot be accepted.');
        } catch (InvalidArgumentException) {
            // Expected.
        }

        $this->expectException(RuntimeException::class);
        (new BuildingDoorProfileRepository($database, str_repeat('b', 64)))->forBuilding($building->id);
    }
}
