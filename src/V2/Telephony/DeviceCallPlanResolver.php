<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;

/**
 * Resolves approved indoor device -> active unit -> desired SIP plan.
 *
 * Not an authentication boundary and not connected to any HTTP delivery route.
 */
final readonly class DeviceCallPlanResolver
{
    public function __construct(
        private DeviceCatalogRepositoryInterface $devices,
        private LocationRepositoryInterface $locations,
        private UnitCallTargetRepositoryInterface $targets,
        private DirectSipTelephonyAdapter $directSip
    ) {
    }

    public function resolve(string $deviceId): ?ResolvedDeviceCallPlan
    {
        if ($deviceId === '') {
            return null;
        }

        $device = $this->devices->findDevice($deviceId);

        if (
            $device === null
            || !$device->isActive
            || $device->status !== DeviceLifecycleStatus::Approved
            || $device->unitId === null
            || $device->buildingId === null
        ) {
            return null;
        }

        $unit = $this->locations->findUnit($device->unitId);

        if (
            $unit === null
            || !$unit->isActive
            || $unit->buildingId !== $device->buildingId
        ) {
            return null;
        }

        $building = $this->locations->findBuilding($unit->buildingId);

        if ($building === null || !$building->isActive) {
            return null;
        }

        $site = $this->locations->findSite($building->siteId);

        if ($site === null || !$site->isActive) {
            return null;
        }

        $plan = $this->targets->findForUnit($unit->id);

        if ($plan === null || $plan->unitId !== $unit->id || $plan->destinations === []) {
            return null;
        }

        $uris = array_map(
            static fn (DirectSipDestination $destination): string => $destination->uri,
            $plan->destinations
        );

        return new ResolvedDeviceCallPlan(
            $device->identity,
            $unit->id,
            $this->directSip->resolveDestinations($device->identity, $uris)
        );
    }
}
