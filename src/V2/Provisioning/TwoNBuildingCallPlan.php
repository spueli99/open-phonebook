<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;

/**
 * Builds a door-station call plan from the apartments in its own building.
 * No request supplied list of units is trusted.
 */
final readonly class TwoNBuildingCallPlan
{
    public function __construct(private UnitCallTargetRepositoryInterface $targets)
    {
    }

    /**
     * @return array<string,list<string>>
     */
    public function forDoor(AdminOverview $overview, string $deviceId, bool $offlineReview = false): array
    {
        $door = null;

        foreach ($overview->devices as $device) {
            if ($device->identity->deviceId === $deviceId) {
                $door = $device;
                break;
            }
        }

        if (
            $door === null
            || !$door->isActive
            || (
                $door->status !== DeviceLifecycleStatus::Approved
                && !($offlineReview && $door->status === DeviceLifecycleStatus::Registered)
            )
            || $door->identity->manufacturer !== '2N'
            || $door->identity->model !== 'IP Verso 2.0'
            || $door->unitId !== null
            || $door->buildingId === null
        ) {
            throw new InvalidArgumentException('Choose an approved 2N door station assigned to a building.');
        }

        $buildingActive = false;
        foreach ($overview->buildings as $building) {
            if ($building->id === $door->buildingId && $building->isActive) {
                $buildingActive = true;
                break;
            }
        }
        if (!$buildingActive) {
            throw new InvalidArgumentException('Door building is inactive.');
        }

        $result = [];
        foreach ($overview->units as $unit) {
            if (!$unit->isActive || $unit->buildingId !== $door->buildingId) {
                continue;
            }

            $code = $unit->code ?? '';
            if (preg_match('/^WE[0-9]{2}$/D', $code) !== 1 || isset($result[$code])) {
                throw new InvalidArgumentException('Door building has an invalid or duplicate unit code.');
            }

            $plan = $this->targets->findForUnit($unit->id);
            if ($plan === null || $plan->unitId !== $unit->id) {
                throw new InvalidArgumentException('Missing call targets for apartment: ' . $code);
            }

            $localPeers = array_map(
                static fn ($destination): string => $destination->uri,
                $plan->destinations
            );
            $externalPeers = array_map(
                static fn ($phone): string => $phone->toTwoNPeer(),
                $plan->phoneDestinations
            );
            $result[$code] = array_merge($localPeers, $externalPeers);
        }

        if ($result === []) {
            throw new InvalidArgumentException('No apartments in the door station building.');
        }

        ksort($result, SORT_STRING);
        return $result;
    }
}
