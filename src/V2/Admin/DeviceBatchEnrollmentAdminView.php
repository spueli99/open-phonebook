<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

final class DeviceBatchEnrollmentAdminView
{
    public static function render(
        AdminOverview $overview,
        string $csrf,
        string $message
    ): string {
        $escape = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $body = '<h1>Geräte gesammelt erfassen</h1>'
            . '<p>Gebäude und Modell einmal wählen, dann die bekannten MAC-Adressen '
            . 'mehrerer Geräte aus einer Tabelle einfügen. '
            . 'Die zentrale Richtlinie bestimmt, welche Geräte automatisch freigegeben werden.</p>';

        if ($message !== '') {
            $body .= '<p role="status">' . $escape($message) . '</p>';
        }

        $body .= '<form method="post" action="/v2/admin/enrollment/batch/">'
            . '<input type="hidden" name="csrf" value="' . $escape($csrf) . '">'
            . '<label>Gebäude<select name="building_id" required>'
            . '<option value="">Bitte wählen</option>';

        foreach ($overview->buildings as $building) {
            if ($building->isActive) {
                $body .= '<option value="' . $building->id . '">'
                    . $escape($building->name) . '</option>';
            }
        }

        $body .= '</select></label><label>Modell / Firmwareprofil'
            . '<select name="model_id" required><option value="">Bitte wählen</option>';

        foreach ($overview->models as $model) {
            $name = $model->manufacturer . ' / ' . $model->model
                . ' / ' . ($model->firmwareProfile !== '' ? $model->firmwareProfile : 'Firmware offen');
            $body .= '<option value="' . $escape($model->id) . '">'
                . $escape($name) . '</option>';
        }

        $body .= '</select></label><label>Inventarliste (Excel-Tabelle mit Tabulatoren oder Semikolon-getrennt)'
            . '<textarea name="entries" rows="10" maxlength="24576" required'
            . ' placeholder="WE08;AA:BB:CC:DD:EE:01;Innenstation WE08&#10;'
            . 'WE09;AA:BB:CC:DD:EE:02;Innenstation WE09"></textarea></label>'
            . '<p>Format: <code>Wohnungscode;MAC-Adresse;Gerätename</code>. '
            . 'Für eine Haustürstation ohne Wohnungszuordnung: <code>-</code> statt Wohnungscode. '
            . 'Maximal 100 Zeilen. Alle Zeilen werden gemeinsam übernommen – '
            . 'bei einem Fehler keine.</p>'
            . '<button type="submit">Geräte gesammelt erfassen</button></form>';

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Sammelerfassung – Open Phonebook</title>'
            . '<link rel="stylesheet" href="/v2/assets/admin.css">'
            . '<style>main{max-width:48rem;margin:auto;padding:2rem 1rem}'
            . 'label{display:block;margin:1rem 0}textarea,select{display:block;width:100%;'
            . 'padding:.65rem;box-sizing:border-box}'
            . 'button{padding:.65rem 1rem}</style></head><body>'
            . '<main><p><a href="/v2/admin/">← Zur Administration</a></p>'
            . $body . '</main></body></html>';
    }

    private function __construct()
    {
    }
}
