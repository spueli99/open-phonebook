<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceEnrollmentPolicyRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use PHPUnit\Framework\TestCase;

final class TrustedDeviceEnrollmentServiceTest extends TestCase
{
    public function testTrustedRegistrationAutoApprovesWithTestedProvisioning(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $policies = $this->createMock(DeviceEnrollmentPolicyRepositoryInterface::class);
        $device = $this->device();
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', 'Fanvil', 'i56A', 'tested-fw'));
        $catalog->method('capabilities')->willReturn([
            DeviceCapability::HttpProvisioning->value => CapabilityVerification::DeviceTested,
        ]);
        $catalog->expects(self::once())->method('addDevice')->with($device);
        $catalog->expects(self::once())->method('changeDeviceStatus')
            ->with('device-01', DeviceLifecycleStatus::Registered, DeviceLifecycleStatus::Approved)
            ->willReturn(true);
        $catalog->method('findDevice')->willReturnOnConsecutiveCalls(
            $device,
            $this->device(DeviceLifecycleStatus::Approved)
        );
        $locations->method('findBuilding')->willReturn(new Building(5, 1, 'b5', 'House', '5', true));
        $locations->method('findSite')->willReturn(new Site(1, 's1', 'Site', true));
        $policies->method('allowsAutoApproval')->with(5, 'model-01')->willReturn(true);

        $result = $this->service($catalog, $locations, $policies)->register($device);
        self::assertSame(DeviceLifecycleStatus::Approved, $result->status);
    }

    public function testDisabledPolicyNeverApproves(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $policies = $this->createMock(DeviceEnrollmentPolicyRepositoryInterface::class);
        $device = $this->device();
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', 'Fanvil', 'i56A'));
        $catalog->expects(self::once())->method('addDevice');
        $catalog->expects(self::never())->method('changeDeviceStatus');
        $locations->method('findBuilding')->willReturn(new Building(5, 1, 'b5', 'House', '5', true));
        $locations->method('findSite')->willReturn(new Site(1, 's1', 'Site', true));
        $policies->method('allowsAutoApproval')->willReturn(false);

        self::assertSame(
            DeviceLifecycleStatus::Registered,
            $this->service($catalog, $locations, $policies)->register($device)->status
        );
    }

    public function testDocumentedOnlyProvisioningCannotAutoApprove(): void
    {
        $catalog = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $policies = $this->createMock(DeviceEnrollmentPolicyRepositoryInterface::class);
        $device = $this->device();
        $catalog->method('findModel')->willReturn(new DeviceModel('model-01', 'Fanvil', 'i56A', 'fw-1'));
        $catalog->method('capabilities')->willReturn([
            DeviceCapability::HttpProvisioning->value => CapabilityVerification::Documented,
        ]);
        $catalog->expects(self::once())->method('addDevice');
        $catalog->expects(self::never())->method('changeDeviceStatus');
        $locations->method('findBuilding')->willReturn(new Building(5, 1, 'b5', 'House', '5', true));
        $locations->method('findSite')->willReturn(new Site(1, 's1', 'Site', true));
        $policies->method('allowsAutoApproval')->willReturn(true);

        self::assertSame(
            DeviceLifecycleStatus::Registered,
            $this->service($catalog, $locations, $policies)->register($device)->status
        );
    }

    private function device(
        DeviceLifecycleStatus $status = DeviceLifecycleStatus::Registered
    ): ManagedDevice {
        return new ManagedDevice(
            new DeviceIdentity('device-01', 'Fanvil', 'i56A', '02:00:00:00:00:01'),
            'model-01',
            null,
            'Indoor',
            true,
            5,
            $status
        );
    }

    private function service(
        DeviceCatalogRepositoryInterface $catalog,
        LocationRepositoryInterface $locations,
        DeviceEnrollmentPolicyRepositoryInterface $policies
    ): TrustedDeviceEnrollmentService {
        return new TrustedDeviceEnrollmentService(
            new DeviceManagementService($catalog, $locations),
            $catalog,
            $locations,
            $policies
        );
    }
}
