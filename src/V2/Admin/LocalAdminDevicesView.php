<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** Inventory is read-only here: devices are added at their house/apartment. */
final class LocalAdminDevicesView
{
    public static function render(AdminOverview $overview, string $csrf): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '<section id="devices" class="panel"><h2>Geräteübersicht</h2>'
            . '<p>Neue Geräte werden direkt im jeweiligen Haus oder in der Wohnung '
            . '<a href="#buildings">hinzugefügt</a>. Die MAC-Adresse ordnet das'
            . ' Gerät bei der Provisionierung zu; ein Hardwaretest bleibt erforderlich.</p>'
            . '<table><thead><tr><th>Gerät</th><th>Modell</th>'
            . '<th>Zuordnung</th><th>Status</th></tr></thead><tbody>';

        if ($overview->devices === []) {
            $html .= '<tr><td colspan="4">Noch keine Geräte erfasst.</td></tr>';
        }

        foreach ($overview->devices as $device) {
            $assignment = 'Türstation / Gebäude';

            foreach ($overview->units as $unit) {
                if ($unit->id === $device->unitId && $unit->buildingId === $device->buildingId) {
                    $assignment = $unit->code ?? $unit->name;
                    break;
                }
            }

            $html .= '<tr><td>' . $esc($device->displayName) . '</td>'
                . '<td>' . $esc($device->identity->manufacturer . ' / '
                    . $device->identity->model) . '</td>'
                . '<td>' . $esc($assignment) . '</td>'
                . '<td>' . $esc($device->status->value) . '</td></tr>';
        }

        return $html . '</tbody></table><h3>Neue Gerätezugänge bereitstellen</h3>'
            . '<p>Nur für bereits geprüfte und freigegebene Geräte. '
            . 'Bestehende Passwörter werden nicht verändert. '
            . 'Das Erzeugen eines Zugangs bestätigt noch keine funktionierende'
            . ' automatische Herstellerkonfiguration.</p>'
            . LocalAdminFormView::start($csrf, 'issue_new_credentials')
            . '<button>Fehlende Gerätezugänge erzeugen</button></form></section>';
    }

    private function __construct()
    {
    }
}
