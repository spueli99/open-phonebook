<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** WEG-wide model testing and auto-enrollment policy controls. */
final class LocalAdminModelsView
{
    /** @param array<string, array{approved: bool, tested: list<string>}> $releaseStates */
    public static function render(AdminOverview $overview, string $csrf, array $releaseStates): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '';

        $html .= '<section id="models" class="panel"><h2>Modelle, Firmware &amp; Freigaben</h2>'
            . '<p>Die automatische Freigabe erfordert einen tatsächlichen Hardwaretest '
            . 'der Provisionierung und ein passendes Firmwareprofil.</p>'
            . LocalAdminFormView::start($csrf, 'create_model')
            . '<label>Hersteller <input name="manufacturer" maxlength="80" required></label>'
            . '<label>Modell <input name="model" maxlength="100" required></label>'
            . '<label>Firmwareprofil <input name="firmware" maxlength="80" required></label>'
            . '<button>Modell erfassen</button></form>'
            . '<h3>Alle Gerätetypen – Freigabestatus</h3>';

        $html .= '<p>Eine Freigabe gilt für alle Häuser. Geräte sind erst nach tatsächlichem '
            . 'Firmware-/Hardwaretest für automatische Erfassung freigabefähig. '
            . 'Konfigurationsauslieferung bleibt bis zur Herstellerprüfung gesperrt.</p>'
            . '<table><thead><tr><th>Hersteller</th><th>Modell</th>'
            . '<th>Firmware</th><th>Prüfung</th><th>WEG-Freigabe</th>'
            . '</tr></thead><tbody>';

        foreach ($overview->models as $model) {
            $state = $releaseStates[$model->id] ?? ['approved' => false, 'tested' => []];
            $tested = $state['tested'];
            $html .= '<tr><td>' . $esc($model->manufacturer) . '</td><td>'
                . $esc($model->model) . '</td><td>'
                . $esc($model->firmwareProfile === '' ? 'Noch ohne Firmware' : $model->firmwareProfile)
                . '</td><td>' . $esc($tested === []
                    ? 'Nicht getestet'
                    : implode(', ', $tested)) . '</td><td>'
                . ($state['approved'] ? 'Freigegeben' : 'Gesperrt') . '</td></tr>';
        }

        $html .= '</tbody></table><h3>Hardwareprüfung dokumentieren</h3>'
            . LocalAdminFormView::start($csrf, 'verify_capability')
            . '<label>Firmwareprofil <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $html .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $html .= '</select></label><label>Geprüfte Funktion'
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
            . LocalAdminFormView::start($csrf, 'set_policy')
            . '<label>Firmwareprofil für WEG-weite Freigabe <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $html .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $html .= '</select></label><label>Richtlinie <select name="mode">'
            . '<option value="disabled">Nicht automatisch freigeben</option>'
            . '<option value="trusted">Automatisch für geprüfte Geräte</option>'
            . '</select></label><button>Globale Richtlinie speichern</button></form></section>';

        return $html;
    }

    private function __construct()
    {
    }
}
