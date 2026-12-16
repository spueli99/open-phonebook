<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;

final class SqliteLocalAdminView
{
    /**
     * @param array<string, array{approved: bool, tested: list<string>}> $releaseStates
     * @param list<TwoNBuildingCallPlan> $twoNPlans
     * @param list<array{name: string, mac: string, unit: string, firmware: string, call_plan: string, destinations: int, approved: bool, credentials: bool}> $fanvilI506w
     * @param list<array{name: string, mac: string, unit: string, firmware: string, call_plan: string, destinations: int, approved: bool, credentials: bool}> $yealinkT54w
     */
    public static function render(
        AdminOverview $overview,
        string $csrf,
        string $notice,
        array $releaseStates = [],
        array $twoNPlans = [],
        array $fanvilI506w = [],
        array $yealinkT54w = []
    ): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $url = '/admin/';
        $body = '<h1>Open Phonebook – WEG-Verwaltung</h1>'
            . '<p>Einmalige Modellfreigabe für alle Häuser. Häuser und Wohnungen '
            . 'bestimmen nur die Geräte- und SIP-Zuordnung.</p>'
            . '<form method="post" action="' . $url . '">'
            . '<input type="hidden" name="csrf" value="' . $esc($csrf) . '">'
            . '<input type="hidden" name="action" value="logout">'
            . '<button>Abmelden</button></form>';

        if ($notice !== '') {
            $body .= str_starts_with($notice, 'MAC;GERAETE_ID;')
                ? '<section role="status"><h2>Neue Gerätezugänge – nur einmal sichtbar</h2>'
                    . '<p>Passwörter jetzt geschützt kopieren. Die Anzeige verschwindet '
                    . 'beim nächsten Seitenaufruf.</p><pre style="overflow:auto">'
                    . $esc($notice) . '</pre></section>'
                : '<p role="status">' . $esc($notice) . '</p>';
        }

        $body .= '<section><h2>Standorte</h2>';

        foreach ($overview->sites as $site) {
            $body .= '<h3>' . $esc($site->name) . '</h3>';

            foreach ($overview->buildings as $building) {
                if ($building->siteId !== $site->id) {
                    continue;
                }

                $body .= '<p><strong>' . $esc($building->name) . '</strong>: ';

                foreach ($overview->units as $unit) {
                    if ($unit->buildingId === $building->id) {
                        $body .= $esc($unit->code ?? $unit->name) . ' ';
                    }
                }

                $body .= '</p>';
            }
        }

        $body .= '</section><section><h2>Standort, Haus oder Wohnung ergänzen</h2>'
            . self::formStart($csrf, 'create_site')
            . '<label>Neuer Standort <input name="name" maxlength="160" required></label>'
            . '<button>Standort anlegen</button></form>'
            . self::formStart($csrf, 'create_building')
            . '<label>Standort <select name="site_id" required>';

        foreach ($overview->sites as $site) {
            $body .= '<option value="' . $site->id . '">' . $esc($site->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>Hausname <input name="name" maxlength="160" required></label>'
            . '<label>Hauscode <input name="code" maxlength="64"></label>'
            . '<button>Haus anlegen</button></form>'
            . self::formStart($csrf, 'create_unit')
            . '<label>Haus <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $body .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>Wohnungsname <input name="name" maxlength="160" required></label>'
            . '<label>Wohnungscode <input name="code" maxlength="64"></label>'
            . '<button>Wohnung anlegen</button></form></section>'
            . '<section><h2>Modell / Firmware einmalig freigeben</h2>'
            . '<p>Die automatische Freigabe erfordert einen tatsächlichen Hardwaretest '
            . 'der Provisionierung und ein passendes Firmwareprofil.</p>'
            . self::formStart($csrf, 'create_model')
            . '<label>Hersteller <input name="manufacturer" maxlength="80" required></label>'
            . '<label>Modell <input name="model" maxlength="100" required></label>'
            . '<label>Firmwareprofil <input name="firmware" maxlength="80" required></label>'
            . '<button>Modell erfassen</button></form>'
            . '<h3>Alle Gerätetypen – Freigabestatus</h3>';

        $body .= '<p>Eine Freigabe gilt für alle Häuser. Geräte sind erst nach tatsächlichem '
            . 'Firmware-/Hardwaretest für automatische Erfassung freigabefähig. '
            . 'Konfigurationsauslieferung bleibt bis zur Herstellerprüfung gesperrt.</p>'
            . '<table><thead><tr><th>Hersteller</th><th>Modell</th>'
            . '<th>Firmware</th><th>Prüfung</th><th>WEG-Freigabe</th>'
            . '</tr></thead><tbody>';

        foreach ($overview->models as $model) {
            $state = $releaseStates[$model->id] ?? ['approved' => false, 'tested' => []];
            $tested = $state['tested'];
            $body .= '<tr><td>' . $esc($model->manufacturer) . '</td><td>'
                . $esc($model->model) . '</td><td>'
                . $esc($model->firmwareProfile === '' ? 'Noch ohne Firmware' : $model->firmwareProfile)
                . '</td><td>' . $esc($tested === []
                    ? 'Nicht getestet'
                    : implode(', ', $tested)) . '</td><td>'
                . ($state['approved'] ? 'Freigegeben' : 'Gesperrt') . '</td></tr>';
        }

        $body .= '</tbody></table><h3>Hardwareprüfung dokumentieren</h3>'
            . self::formStart($csrf, 'verify_capability')
            . '<label>Firmwareprofil <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label><label>Geprüfte Funktion'
            . '<select name="capability" required>'
            . '<option value="http_provisioning">HTTP-Provisionierung</option>'
            . '<option value="https_provisioning">HTTPS-Provisionierung</option>'
            . '<option value="direct_sip">SIP-Direktruf</option>'
            . '<option value="audio">Audio</option>'
            . '<option value="video">Video</option>'
            . '<option value="video_preview">Video vor Annahme</option>'
            . '<option value="door_unlock">Türöffnung</option>'
            . '<option value="multiple_call_targets">Mehrere SIP-Ziele</option>'
            . '</select></label>'
            . '<label>Hardware-/Firmware-Testnachweis '
            . '<input name="evidence" minlength="12" maxlength="240" required '
            . 'placeholder="Firmware, Gerät, Datum und Testfall dokumentieren"></label>'
            . '<label><input type="checkbox" name="confirmed" value="yes" required>'
            . ' Ich bestätige den tatsächlich durchgeführten Hardwaretest.</label>'
            . '<button>Hardwaretest vermerken</button></form>'
            . self::formStart($csrf, 'set_policy')
            . '<label>Firmwareprofil für WEG-weite Freigabe <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label><label>Richtlinie <select name="mode">'
            . '<option value="disabled">Nicht automatisch freigeben</option>'
            . '<option value="trusted">Automatisch für geprüfte Geräte</option>'
            . '</select></label><button>Globale Richtlinie speichern</button></form></section>'
            . '<section><h2>Geräte erfassen</h2>'
            . '<p>Bekannte MAC-Adressen aus einer Tabelle einfügen, maximal 100. '
            . 'Für Außensprechstellen ohne Wohnung ist der Code „-“ vorgesehen.</p>'
            . self::formStart($csrf, 'batch')
            . '<label>Gebäude <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $body .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        $body .= '</select></label><label>Modell <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label>'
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

            $body .= '<tr><td>' . $esc($device->displayName) . '</td>'
                . '<td>' . $esc($device->identity->manufacturer . ' / '
                    . $device->identity->model) . '</td>'
                . '<td>' . $esc($assignment) . '</td><td>'
                . $esc($device->status->value) . '</td></tr>';
        }

        $body .= '</tbody></table>'
            . '<h3>Neue Gerätezugänge bereitstellen</h3>'
            . '<p>Einmalig für alle neu freigegebenen Geräte. Jeder Gerätezugang '
            . 'erhält ein eigenes zufälliges Passwort. Bestehende Passwörter '
            . 'werden nicht verändert. Das ist noch keine automatische '
            . 'Herstellerkonfiguration.</p>'
            . self::formStart($csrf, 'issue_new_credentials')
            . '<button>Alle neuen Gerätezugänge erzeugen</button></form></section>'
            . '<section><h2>Wohnungs-SIP-Rufziele</h2>'
            . '<p>Pro Wohnung ein bis vier direkte SIP-Zieladressen, '
            . 'jeweils eine pro Zeile. Keine Zugangsdaten eingeben.</p>'
            . self::formStart($csrf, 'call_targets')
            . '<label>Wohnung <select name="unit_id" required>';

        foreach ($overview->units as $unit) {
            $body .= '<option value="' . $unit->id . '">'
                . $esc($unit->code ?? $unit->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>SIP-Ziele <textarea name="targets" rows="4" '
            . 'maxlength="1400" placeholder="sip:we08@10.30.8.20" required></textarea></label>'
            . '<button>Rufplan speichern</button></form></section>';

        $body .= TwoNBuildingPlanView::render($twoNPlans);
        $body .= FanvilI506wAdminView::render($fanvilI506w);
        $body .= YealinkT54wAdminView::render($yealinkT54w);

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Open Phonebook – WEG-Verwaltung</title>'
            . '<link rel="stylesheet" href="/assets/admin.css">'
            . '<style>main{max-width:65rem;margin:auto;padding:2rem 1rem}'
            . 'section{padding:1rem;margin:1.5rem 0;border:1px solid #999;border-radius:.5rem}'
            . 'form{margin:1rem 0;padding:1rem;border:1px solid #ddd}'
            . 'label{display:block;margin:.5rem 0}input,select,textarea{display:block;'
            . 'max-width:32rem;width:100%;padding:.5rem;box-sizing:border-box}'
            . 'table{width:100%;text-align:left}td,th{padding:.35rem}'
            . 'button{padding:.6rem 1rem}</style></head><body><main>'
            . $body . '</main></body></html>';
    }

    private static function formStart(string $csrf, string $action): string
    {
        return '<form method="post" action="/admin/">'
            . '<input type="hidden" name="csrf" value="'
            . htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . '<input type="hidden" name="action" value="' . $action . '">';
    }

    private function __construct()
    {
    }
}
