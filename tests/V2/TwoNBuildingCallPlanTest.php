<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\TestCase;

final class TwoNBuildingCallPlanTest extends TestCase
{
    public function testSelectsOnlyApartmentsInDoorBuilding(): void
    {
        $site = new Site(1, 'site-id', 'Estate', true);
        $houseFive = new Building(5, 1, 'h5', 'House Five', '5', true);
        $houseNine = new Building(9, 1, 'h9', 'House Nine', '9', true);
        $unitSeven = new Unit(7, 5, 'u7', 'Apartment 7', 'WE07', true);
        $unitEight = new Unit(8, 5, 'u8', 'Apartment 8', 'WE08', true);
        $unitFourteen = new Unit(14, 9, 'u14', 'Apartment 14', 'WE14', true);
        $door = new ManagedDevice(
            new DeviceIdentity('door-h05', '2N', 'IP Verso 2.0', 'aa:bb:cc:dd:ee:ff'),
            'model-2n',
            null,
            'WEG-Intercom-H05',
            true,
            5,
            DeviceLifecycleStatus::Approved
        );

        $repository = new class implements UnitCallTargetRepositoryInterface {
            public function findForUnit(int $unitId): ?UnitCallTargets
            {
                if ($unitId < 1) {
                    return null;
                }
                return new UnitCallTargets($unitId, [
                    new DirectSipDestination('sip:we' . $unitId . '@10.30.' . $unitId . '.10'),
                ]);
            }
        };

        $actual = (new TwoNBuildingCallPlan($repository))->forDoor(
            new AdminOverview(
                [$site],
                [$houseFive, $houseNine],
                [$unitSeven, $unitEight, $unitFourteen],
                [],
                [$door]
            ),
            'door-h05'
        );

        self::assertSame([
            'WE07' => ['sip:we7@10.30.7.10'],
            'WE08' => ['sip:we8@10.30.8.10'],
        ], $actual);
    }

    public function testMissingApartmentPlanBlocksExport(): void
    {
        $door = new ManagedDevice(
            new DeviceIdentity('door-h05', '2N', 'IP Verso 2.0', 'aa:bb:cc:dd:ee:ff'),
            'model-2n',
            null,
            'Door',
            true,
            5,
            DeviceLifecycleStatus::Approved
        );
        $repository = new class implements UnitCallTargetRepositoryInterface {
            public function findForUnit(int $unitId): ?UnitCallTargets
            {
                return null;
            }
        };

        $this->expectException(InvalidArgumentException::class);
        (new TwoNBuildingCallPlan($repository))->forDoor(
            new AdminOverview(
                [new Site(1, 'site', 'Site', true)],
                [new Building(5, 1, 'h5', 'House Five', '5', true)],
                [new Unit(7, 5, 'u7', 'Apartment 7', 'WE07', true)],
                [],
                [$door]
            ),
            'door-h05'
        );
    }
}
