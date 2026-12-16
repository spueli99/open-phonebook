<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class DeviceCallPlanResolverTest extends TestCase
{
    public function testResolvesOnlyAssignedApprovedIndoorDevice(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
        $devices->method('findDevice')->with('phone-01')->willReturn($this->device());
        $this->activeLocations($locations);
        $targets->method('findForUnit')->with(8)->willReturn($this->plan());

        $result = $this->resolver($devices, $locations, $targets)->resolve('phone-01');
        self::assertNotNull($result);
        self::assertSame(8, $result->unitId);
        self::assertSame('phone-01', $result->device->deviceId);
        self::assertSame([
            'sip:we08@10.30.8.20',
            'sip:we08@10.30.8.21:5060',
        ], $result->destinationUris);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $result->fingerprint);

        $again = $this->resolver($devices, $locations, $targets)->resolve('phone-01');
        self::assertNotNull($again);
        self::assertSame($result->fingerprint, $again->fingerprint);
    }

    public function testRejectsUnapprovedAndSuspendedDevicesBeforeReadingLocations(): void
    {
        $statuses = [
            DeviceLifecycleStatus::Registered,
            DeviceLifecycleStatus::Suspended,
            DeviceLifecycleStatus::Retired,
        ];

        foreach ($statuses as $status) {
            $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
            $locations = $this->createMock(LocationRepositoryInterface::class);
            $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
            $devices->method('findDevice')->willReturn($this->device($status));
            $locations->expects(self::never())->method('findUnit');
            $targets->expects(self::never())->method('findForUnit');

            self::assertNull($this->resolver($devices, $locations, $targets)->resolve('phone-01'));
        }
    }

    public function testRejectsInactiveAndDoorStationDevices(): void
    {
        $cases = [
            $this->device(DeviceLifecycleStatus::Approved, false),
            $this->device(DeviceLifecycleStatus::Approved, true, null),
            $this->device(DeviceLifecycleStatus::Approved, true, 8, null),
        ];

        foreach ($cases as $device) {
            $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
            $locations = $this->createMock(LocationRepositoryInterface::class);
            $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
            $devices->method('findDevice')->willReturn($device);
            $targets->expects(self::never())->method('findForUnit');
            self::assertNull($this->resolver($devices, $locations, $targets)->resolve('phone-01'));
        }
    }

    public function testRejectsCrossBuildingUnitBeforeReadingTargets(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device());
        $locations->method('findUnit')->willReturn(new Unit(8, 9, 'u8', 'Unit', 'WE08', true));
        $targets->expects(self::never())->method('findForUnit');
        self::assertNull($this->resolver($devices, $locations, $targets)->resolve('phone-01'));
    }

    public function testRejectsInactiveBuildingOrSite(): void
    {
        foreach ([false, true] as $buildingActive) {
            $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
            $locations = $this->createMock(LocationRepositoryInterface::class);
            $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
            $devices->method('findDevice')->willReturn($this->device());
            $locations->method('findUnit')->willReturn(new Unit(8, 5, 'u8', 'Unit', 'WE08', true));
            $locations->method('findBuilding')->willReturn(
                new Building(5, 1, 'b5', 'House', '5', $buildingActive)
            );
            $locations->method('findSite')->willReturn(new Site(1, 's1', 'Estate', false));
            $targets->expects(self::never())->method('findForUnit');
            self::assertNull($this->resolver($devices, $locations, $targets)->resolve('phone-01'));
        }
    }

    public function testMissingPlanFailsClosed(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device());
        $this->activeLocations($locations);
        $targets->method('findForUnit')->willReturn(null);

        self::assertNull($this->resolver($devices, $locations, $targets)->resolve('phone-01'));
    }

    public function testFingerprintChangesWithDestinationOrder(): void
    {
        $identity = new DeviceIdentity('phone-01', 'Fanvil', 'i56A', 'aa:bb:cc:dd:ee:ff');
        $plan = $this->plan();
        $a = new \OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan(
            $identity,
            8,
            array_map(static fn (DirectSipDestination $d): string => $d->uri, $plan->destinations)
        );
        $b = new \OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan(
            $identity,
            8,
            ['sip:we08@10.30.8.21:5060', 'sip:we08@10.30.8.20']
        );

        self::assertNotSame($a->fingerprint, $b->fingerprint);
    }

    private function device(
        DeviceLifecycleStatus $status = DeviceLifecycleStatus::Approved,
        bool $active = true,
        ?int $unitId = 8,
        ?int $buildingId = 5
    ): ManagedDevice {
        return new ManagedDevice(
            new DeviceIdentity('phone-01', 'Fanvil', 'i56A', 'aa:bb:cc:dd:ee:ff'),
            'model-01',
            $unitId,
            'Indoor',
            $active,
            $buildingId,
            $status
        );
    }

    private function plan(): UnitCallTargets
    {
        return new UnitCallTargets(8, [
            new DirectSipDestination('sip:we08@10.30.8.20'),
            new DirectSipDestination('sip:we08@10.30.8.21:5060'),
        ]);
    }

    /**
     * @param LocationRepositoryInterface&MockObject $locations
     */
    private function activeLocations(LocationRepositoryInterface $locations): void
    {
        $locations->method('findUnit')->willReturn(new Unit(8, 5, 'u8', 'Unit', 'WE08', true));
        $locations->method('findBuilding')->willReturn(
            new Building(5, 1, 'b5', 'House', '5', true)
        );
        $locations->method('findSite')->willReturn(new Site(1, 's1', 'Estate', true));
    }

    private function resolver(
        DeviceCatalogRepositoryInterface $devices,
        LocationRepositoryInterface $locations,
        UnitCallTargetRepositoryInterface $targets
    ): DeviceCallPlanResolver {
        return new DeviceCallPlanResolver($devices, $locations, $targets, new DirectSipTelephonyAdapter());
    }
}
