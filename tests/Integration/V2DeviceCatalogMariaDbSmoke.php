<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$catalog = new MariaDbDeviceCatalogRepository($database);
$locations = new LocationManagementService(new LocationRepository($database));

$site = $locations->createSite('v2 catalog smoke');
$building = $locations->createBuilding($site->id, 'Example building', 'BLDG');
$unit = $locations->createUnit($building->id, 'Example apartment', 'APT01');

$model = new DeviceModel(UuidV4::generate(), 'Fanvil', 'i56A', 'test-firmware');
$catalog->addModel($model);
$catalog->setCapability(
    $model->id,
    DeviceCapability::DirectSip,
    CapabilityVerification::Documented
);
$catalog->setCapability(
    $model->id,
    DeviceCapability::DirectSip,
    CapabilityVerification::DeviceTested
);

$loadedModel = $catalog->findModel($model->id);
if ($loadedModel === null || $loadedModel->model !== 'i56A') {
    throw new RuntimeException('Model read-back failed.');
}

if (
    ($catalog->capabilities($model->id)['direct_sip'] ?? null)
    !== CapabilityVerification::DeviceTested
) {
    throw new RuntimeException('Capability verification update failed.');
}

$deviceId = UuidV4::generate();
$mac = sprintf('02:11:22:%02x:%02x:%02x', random_int(0, 255), random_int(0, 255), random_int(0, 255));
$device = new ManagedDevice(
    new DeviceIdentity($deviceId, 'Fanvil', 'i56A', $mac),
    $model->id,
    $unit->id,
    'Apartment test station',
    true,
    $building->id
);
$manager = new DeviceManagementService($catalog, new LocationRepository($database));
$manager->register($device);

$loaded = $catalog->findDevice($deviceId);
if (
    $loaded === null || $loaded->unitId !== $unit->id
    || $loaded->identity->macAddress !== $mac
    || $loaded->deviceModelId !== $model->id
    || $loaded->buildingId !== $building->id
    || $loaded->status !== DeviceLifecycleStatus::Registered
) {
    throw new RuntimeException('Managed device read-back failed.');
}

$approved = $manager->transition($deviceId, DeviceLifecycleStatus::Approved);
if ($approved->status !== DeviceLifecycleStatus::Approved) {
    throw new RuntimeException('Device approval failed.');
}

if (
    $catalog->changeDeviceStatus(
        $deviceId,
        DeviceLifecycleStatus::Registered,
        DeviceLifecycleStatus::Suspended
    )
) {
    throw new RuntimeException('Stale lifecycle transition must be rejected.');
}

$suspended = $manager->transition($deviceId, DeviceLifecycleStatus::Suspended);
$retired = $manager->transition($deviceId, DeviceLifecycleStatus::Retired);

if (
    $suspended->status !== DeviceLifecycleStatus::Suspended
    || $retired->status !== DeviceLifecycleStatus::Retired
) {
    throw new RuntimeException('Lifecycle transitions were not persisted.');
}

$duplicatesRejected = false;

try {
    $catalog->addDevice(
        new ManagedDevice(
            new DeviceIdentity(UuidV4::generate(), 'Fanvil', 'i56A', $mac),
            $model->id,
            $unit->id,
            'Duplicate MAC'
        )
    );
} catch (\PDOException $exception) {
    $duplicatesRejected = $exception->getCode() === '23000';
}

if (!$duplicatesRejected) {
    throw new RuntimeException('Duplicate device MAC must be rejected.');
}

echo "MariaDB v2 device catalog smoke passed.\n";
