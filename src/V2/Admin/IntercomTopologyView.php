<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;

/**
 * Read-only desired-state intercom topology.
 *
 * Layout uses stored building/unit assignments only. A connection in the
 * schematic represents a structural association, not a live SIP or PoE link.
 */
final class IntercomTopologyView
{
    /** @param list<TwoNBuildingCallPlan> $callPlans */
    public static function render(AdminOverview $overview, array $callPlans = []): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $html = '<section id="topology" class="panel topology">'
            . '<div class="eyebrow">INFRASTRUKTUR · SOLLSTRUKTUR</div>'
            . '<h2>Intercom-Topologie</h2>'
            . '<p>Gebäude, Türstationen und Wohnungen mit ihren erfassten'
            . ' Endgeräten. Linien zeigen ausschließlich die Zuordnung,'
            . ' keine bestätigte SIP-, Netzwerk- oder PoE-Verbindung.</p>';

        if ($overview->buildings === []) {
            return $html . '<p class="muted">Noch keine Gebäude erfasst.</p></section>';
        }

        $plansByBuilding = [];

        foreach ($callPlans as $callPlan) {
            $plansByBuilding[$callPlan->buildingId] = $callPlan;
        }

        $html .= '<div class="topology-buildings">';

        foreach ($overview->buildings as $building) {
            $targetsByUnit = [];
            $buildingPlan = $plansByBuilding[$building->id] ?? null;

            if ($buildingPlan !== null) {
                foreach ($buildingPlan->entries as $entry) {
                    $targetsByUnit[$entry['unit_id']] = $entry['destinations'];
                }
            }

            $doors = [];
            $apartments = [];

            foreach ($overview->devices as $device) {
                if ($device->buildingId !== $building->id) {
                    continue;
                }

                if ($device->unitId === null) {
                    $doors[] = $device;
                    continue;
                }

                $apartments[$device->unitId][] = $device;
            }

            $html .= '<article class="topology-building"><h3>'
                . $esc($building->name) . '</h3><div class="topology-door">'
                . '<strong>Türstation / Gebäudegeräte</strong>';

            if ($doors === []) {
                $html .= '<span class="topology-pending">Kein Gerät erfasst</span>';
            } else {
                foreach ($doors as $device) {
                    $html .= self::device($device, $esc);
                }
            }

            $html .= '</div><div class="topology-trunk" aria-hidden="true"></div>'
                . '<div class="topology-units">';

            $hasUnits = false;

            foreach ($overview->units as $unit) {
                if ($unit->buildingId !== $building->id) {
                    continue;
                }

                $hasUnits = true;
                $html .= '<div class="topology-unit"><strong>'
                    . $esc($unit->code ?? $unit->name) . '</strong>';

                foreach ($apartments[$unit->id] ?? [] as $device) {
                    $html .= self::device($device, $esc);
                }

                if (!isset($apartments[$unit->id])) {
                    $html .= '<span class="topology-pending">Kein Gerät erfasst</span>';
                }

                if ($buildingPlan !== null) {
                    $html .= self::callTargets($targetsByUnit[$unit->id] ?? [], $esc);
                }

                $html .= '</div>';
            }

            if (!$hasUnits) {
                $html .= '<p class="muted">Keine Wohnungen erfasst.</p>';
            }

            $html .= '</div></article>';
        }

        return $html . '</div><p class="muted">Die Gerätezuordnung'
            . ' ist gespeichert. Geräteerreichbarkeit und Rufbereitschaft'
            . ' sind nicht Bestandteil dieser Sollansicht.</p></section>';
    }

    /**
     * @param list<string> $destinations
     * @param callable(string): string $escape
     */
    private static function callTargets(array $destinations, callable $escape): string
    {
        if ($destinations === []) {
            return '<div class="topology-callplan">'
                . '<span class="topology-pending">Kein SIP-Rufziel hinterlegt</span></div>';
        }

        $html = '<details class="topology-callplan"><summary>'
            . count($destinations) . ' gespeicherte SIP-Rufziele</summary>'
            . '<ol>';

        foreach ($destinations as $uri) {
            $html .= '<li><code>' . $escape($uri) . '</code></li>';
        }

        return $html . '</ol><p>Nur gespeicherter Soll-Rufplan,'
            . ' keine geprüfte Rufverbindung.</p></details>';
    }

    /**
     * @param callable(string): string $escape
     */
    private static function device(ManagedDevice $device, callable $escape): string
    {
        $label = $device->displayName;
        $type = $device->identity->manufacturer . ' ' . $device->identity->model;

        return '<details class="topology-device">'
            . '<summary><span class="topology-name">' . $escape($label) . '</span>'
            . '<span class="topology-model">' . $escape($type) . '</span>'
            . '<span class="topology-state">' . $escape($device->status->value) . '</span>'
            . '</summary><dl class="topology-details">'
            . '<dt>Hersteller / Modell</dt><dd>' . $escape($type) . '</dd>'
            . '<dt>MAC-Adresse</dt><dd class="topology-mac">'
            . $escape($device->identity->macAddress) . '</dd>'
            . '<dt>Gerätestatus</dt><dd>' . $escape($device->status->value) . '</dd>'
            . '<dt>Gerätekennung</dt><dd class="topology-id">'
            . $escape($device->identity->deviceId) . '</dd>'
            . '</dl><p class="topology-disclaimer">'
            . 'Nicht auf Erreichbarkeit oder SIP-Funktion geprüft.</p></details>';
    }

    private function __construct()
    {
    }
}
