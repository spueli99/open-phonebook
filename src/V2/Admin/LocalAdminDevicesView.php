<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** Inventory is read-only here: devices are added at their house/apartment. */
final class LocalAdminDevicesView
{
    /** @param array<string, bool> $credentialStatus */
    public static function render(
        AdminOverview $overview,
        string $csrf,
        array $credentialStatus = []
    ): string {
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
            . '<th>Zuordnung</th><th>Status</th><th>Provisionierung</th></tr></thead><tbody>';

        if ($overview->devices === []) {
            $html .= '<tr><td colspan="5">Noch keine Geräte erfasst.</td></tr>';
        }

        foreach ($overview->devices as $device) {
            $assignment = 'Türstation / Gebäude';

            foreach ($overview->units as $unit) {
                if ($unit->id === $device->unitId && $unit->buildingId === $device->buildingId) {
                    $assignment = $unit->code ?? $unit->name;
                    break;
                }
            }

            $isT54wTestFirmware = false;

            foreach ($overview->models as $model) {
                if (
                    $model->id === $device->deviceModelId
                    && $model->manufacturer === 'Yealink'
                    && $model->model === 'SIP-T54W'
                    && $model->firmwareProfile === '96.87.0.20'
                ) {
                    $isT54wTestFirmware = true;
                    break;
                }
            }

            $html .= '<tr><td>' . $esc($device->displayName) . '</td>'
                . '<td>' . $esc($device->identity->manufacturer . ' / '
                    . $device->identity->model) . '</td>'
                . '<td>' . $esc($assignment) . '</td>'
                . '<td>' . $esc($device->status->value) . '</td><td>';

            if (
                $device->isActive
                && $device->status->value === 'approved'
                && $isT54wTestFirmware
                && !($credentialStatus[$device->identity->deviceId] ?? false)
            ) {
                $html .= LocalAdminFormView::start($csrf, 'issue_device_credentials')
                    . '<input type="hidden" name="device_id" value="'
                    . $esc($device->identity->deviceId) . '">'
                    . '<button type="submit">T54W-Testzugang anfordern</button></form>';
            } elseif ($credentialStatus[$device->identity->deviceId] ?? false) {
                $html .= 'Gerätezugang vorhanden';
            } else {
                $html .= 'Herstellerprofil noch nicht bereit';
            }

            $html .= '</td></tr>';
        }

        return $html . '</tbody></table>'
            . '<p>Der T54W-Testzugang wird ausschließlich für das ausgewählte Gerät'
            . ' einmalig erzeugt. Eine produktive SIP- oder Türkonfiguration'
            . ' ist damit noch nicht freigegeben.</p></section>';
    }

    private function __construct()
    {
    }
}
