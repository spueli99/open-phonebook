<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** Renders inventory and batch enrollment without changing backend actions. */
final class LocalAdminDevicesView
{
    public static function render(AdminOverview $overview, string $csrf): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '';

        $html .= '<section id="devices" class="panel"><h2>Geräte erfassen</h2>'
            . '<p>Bekannte MAC-Adressen aus einer Tabelle einfügen, maximal 100. '
            . 'Für Außensprechstellen ohne Wohnung ist der Code „-“ vorgesehen.</p>'
            . LocalAdminFormView::start($csrf, 'batch')
            . '<label>Gebäude <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $html .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        $html .= '</select></label><label>Modell <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $html .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $html .= '</select></label>'
            . '<label>Wohnungscode;MAC;Gerätename'
            . '<textarea name="entries" maxlength="24576" rows="6" required '
            . 'placeholder="WE08;02:00:00:00:00:08;Innenstation WE08"></textarea></label>'
            . '<button>Geräte gesammelt erfassen</button></form>'
            . '<h3>Inventar</h3><table><thead><tr>'
            . '<th>Gerät</th><th>Modell</th><th>Zuordnung</th><th>Status</th>'
            . '</tr></thead><tbody>';

        foreach ($overview->devices as $device) {
            $assignment = 'Türstation / Gebäude';

            foreach ($overview->units as $unit) {
                if ($unit->id === $device->unitId) {
                    $assignment = $unit->code ?? $unit->name;
                    break;
                }
            }

            $html .= '<tr><td>' . $esc($device->displayName) . '</td>'
                . '<td>' . $esc($device->identity->manufacturer . ' / '
                    . $device->identity->model) . '</td>'
                . '<td>' . $esc($assignment) . '</td><td>'
                . $esc($device->status->value) . '</td></tr>';
        }

        $html .= '</tbody></table>'
            . '<h3>Neue Gerätezugänge bereitstellen</h3>'
            . '<p>Einmalig für alle neu freigegebenen Geräte. Jeder Gerätezugang '
            . 'erhält ein eigenes zufälliges Passwort. Bestehende Passwörter '
            . 'werden nicht verändert. Das ist noch keine automatische '
            . 'Herstellerkonfiguration.</p>'
            . LocalAdminFormView::start($csrf, 'issue_new_credentials')
            . '<button>Alle neuen Gerätezugänge erzeugen</button></form></section>';

        return $html;
    }

    private function __construct()
    {
    }
}
