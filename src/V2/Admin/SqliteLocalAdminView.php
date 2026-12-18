<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;

final class SqliteLocalAdminView
{
    public static function render(AdminOverview $overview, string $csrf, string $notice): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $url = '/intercom-manager/';
        $body = '<h1>Intercom Manager – Lokale Verwaltung</h1>'
            . '<p>Einmalige Modellfreigabe für alle Häuser. Häuser und Wohnungen '
            . 'bestimmen nur die Geräte- und SIP-Zuordnung.</p>'
            . '<form method="post" action="' . $url . '">'
            . '<input type="hidden" name="csrf" value="' . $esc($csrf) . '">'
            . '<input type="hidden" name="action" value="logout">'
            . '<button>Abmelden</button></form>';

        if ($notice !== '') {
            $body .= '<p role="status">' . $esc($notice) . '</p>';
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
            . self::formStart($csrf, 'set_policy')
            . '<label>Geräteprofil <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $label = $model->manufacturer . ' / ' . $model->model . ' / ' . $model->firmwareProfile;
            $body .= '<option value="' . $esc($model->id) . '">' . $esc($label) . '</option>';
        }

        $body .= '</select></label><label>Richtlinie <select name="mode">'
            . '<option value="disabled">Nicht automatisch freigeben</option>'
            . '<option value="trusted">Automatisch für geprüfte Geräte</option>'
            . '</select></label><button>Globale Richtlinie speichern</button></form></section>'
            . '<section><h2>Gerät hinzufügen</h2>'
            . '<p>Geräte einzeln mit bekannter MAC-Adresse erfassen. '
            . 'Türstationen gehören nur zum Haus, Innenstationen zusätzlich zu einer Wohnung.</p>'
            . self::formStart($csrf, 'register_device')
            . '<label>Gerätename <input name="display_name" maxlength="160" required></label>'
            . '<label>MAC-Adresse <input name="mac_address" placeholder="aa:bb:cc:dd:ee:ff" required></label>'
            . '<label>Gebäude <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            if ($building->isActive) {
                $body .= '<option value="' . $building->id . '">'
                    . $esc($building->name) . '</option>';
            }
        }

        $body .= '</select></label><label>Gerätemodell <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label><label>Wohnung (bei Türstation: keine)'
            . '<select name="unit_id"><option value="">Keine Wohnung – Türstation</option>';

        foreach ($overview->units as $unit) {
            if (!$unit->isActive) {
                continue;
            }

            $body .= '<option value="' . $unit->id . '">'
                . $esc($unit->code ?? $unit->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<button>Gerät anlegen</button></form>'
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

        $body .= '</tbody></table></section>'
            . '<section><h2>Wohnungen und Türstationen</h2>'
            . '<p>Rufziele werden je Wohnung genau einmal gepflegt. '
            . 'Die Türstation übernimmt die Rufziele aus ihrem Haus.</p>'
            . '<p><a href="/intercom-manager/call-targets/">Wohnungsrufziele verwalten</a></p>'
            . '<p><a href="/intercom-manager/doors/">2N-Türstationen und XML-Export</a></p>'
            . '</section>';

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Intercom Manager </title>'
            . '<link rel="stylesheet" href="/intercom-manager/assets/admin.css">'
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
        return '<form method="post" action="/intercom-manager/">'
            . '<input type="hidden" name="csrf" value="'
            . htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . '<input type="hidden" name="action" value="' . $action . '">';
    }

    private function __construct()
    {
    }
}
