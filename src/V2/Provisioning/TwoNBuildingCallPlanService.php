<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;

/**
 * Stable six-apartment desired-state preview; no vendor XML fields are guessed.
 * The apartment ordering here is a preview, NOT a verified physical button order.
 */
final readonly class TwoNBuildingCallPlanService
{
    public function __construct(
        private LocationRepositoryInterface $locations,
        private UnitCallTargetRepositoryInterface $callTargets
    ) {
    }

    public function forBuilding(int $buildingId): TwoNBuildingCallPlan
    {
        if ($buildingId < 1) {
            throw new InvalidArgumentException('Invalid building ID.');
        }

        $building = $this->locations->findBuilding($buildingId);

        if ($building === null) {
            throw new InvalidArgumentException('Unknown building.');
        }

        $blockers = [];

        if (!$building->isActive) {
            $blockers[] = 'Haus ist deaktiviert.';
        }

        $site = $this->locations->findSite($building->siteId);

        if ($site === null || !$site->isActive) {
            $blockers[] = 'Standort ist nicht aktiv.';
        }

        $units = array_values(array_filter(
            $this->locations->unitsForBuilding($buildingId),
            static fn ($unit): bool => $unit->isActive
        ));

        usort($units, static fn ($a, $b): int => strnatcasecmp(
            $a->code ?? $a->name,
            $b->code ?? $b->name
        ));

        if (count($units) !== 6) {
            $blockers[] = 'Für den geplanten Türstationstest sind genau sechs aktive Wohnungen nötig.';
        }

        $seen = [];
        $entries = [];

        foreach ($units as $unit) {
            $code = $unit->code ?? '';

            if ($code === '' || isset($seen[$code])) {
                $blockers[] = 'Wohnungscode fehlt oder ist doppelt.';
            }

            $seen[$code] = true;
            $plan = $this->callTargets->findForUnit($unit->id);
            $destinations = [];

            if ($plan !== null) {
                foreach ($plan->destinations as $destination) {
                    $destinations[] = $destination->uri;
                }
            }

            if ($destinations === []) {
                $blockers[] = 'Kein Direkt-SIP-Rufziel für ' . ($code !== '' ? $code : $unit->name) . '.';
            }

            $entries[] = [
                'unit_id' => $unit->id,
                'code' => $code,
                'destinations' => $destinations,
            ];
        }

        return new TwoNBuildingCallPlan($buildingId, $entries, array_values(array_unique($blockers)));
    }
}
