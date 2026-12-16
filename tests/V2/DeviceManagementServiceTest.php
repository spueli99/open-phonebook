<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use PHPUnit\Framework\TestCase;

final class DeviceManagementServiceTest extends TestCase
{
    public function testRegistersDoorStationForBuildingWithoutApartment(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $device = $this->device(null, 5);

        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', '2N', 'IP Verso 2.0'));
        $locations->method('findBuilding')->with(5)->willReturn(
            new Building(5, 1, 'building-id', 'Building', null, true)
        );
        $locations->method('findSite')->with(1)->willReturn(
            new Site(1, 'site-id', 'Site', true)
        );
        $catalog->expects(self::once())->method('addDevice')->with($device);

        (new DeviceManagementService($catalog, $locations))->register($device);
    }

    public function testRejectsApartmentInDifferentBuilding(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', '2N', 'IP Verso 2.0'));
        $locations->method('findUnit')->with(8)->willReturn(
            new Unit(8, 7, 'unit-id', 'Apartment', 'WE08', true)
        );
        $catalog->expects(self::never())->method('addDevice');

        $this->expectException(InvalidArgumentException::class);

        (new DeviceManagementService($catalog, $locations))->register($this->device(8, 5));
    }

    public function testRejectsUnknownManufacturerModelCombination(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', 'Fanvil', 'i56A'));
        $catalog->expects(self::never())->method('addDevice');

        $this->expectException(InvalidArgumentException::class);

        (new DeviceManagementService($catalog, $locations))->register($this->device(null, 5));
    }

    public function testCannotRegisterWithoutBuilding(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', '2N', 'IP Verso 2.0'));

        $this->expectException(InvalidArgumentException::class);

        (new DeviceManagementService($catalog, $locations))->register($this->device(null, null));
    }

    private function device(?int $unitId, ?int $buildingId): ManagedDevice
    {
        return new ManagedDevice(
            new DeviceIdentity('device-01', '2N', 'IP Verso 2.0', 'aa:bb:cc:dd:ee:ff'),
            'model-01',
            $unitId,
            'Door station',
            true,
            $buildingId,
            DeviceLifecycleStatus::Registered
        );
    }
}
