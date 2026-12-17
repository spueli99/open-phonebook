<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** A single known-MAC device registered directly within its house or apartment. */
final class LocalAdminDeviceRegistrationView
{
    public static function render(
        AdminOverview $overview,
        string $csrf,
        int $buildingId,
        ?int $unitId
    ): string {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $isApartment = $unitId !== null;
        $label = $isApartment ? 'Wohnungsstation hinzufügen' : 'Türstation / Hausgerät hinzufügen';
        $html = '<details class="device-add"><summary>' . $label . '</summary>';

        if ($overview->models === []) {
            return $html . '<p>Bitte zuerst ein Gerätemodell anlegen.</p></details>';
        }

        $html .= LocalAdminFormView::start($csrf, 'register_device')
            . '<input type="hidden" name="building_id" value="' . $buildingId . '">'
            . '<input type="hidden" name="unit_id" value="' . ($unitId ?? '') . '">'
            . '<label>Gerätetyp <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $html .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model)
                . '</option>';
        }

        return $html . '</select></label>'
            . '<label>Gerätename <input name="display_name" maxlength="160" required'
            . ' placeholder="' . ($isApartment ? 'Innenstation WE08' : 'Türstation Haus 5')
            . '"></label>'
            . '<label>MAC-Adresse <input name="mac_address" required'
            . ' maxlength="17" placeholder="aa:bb:cc:dd:ee:ff"'
            . ' autocomplete="off"></label>'
            . '<button type="submit">Gerät erfassen</button></form>'
            . '<p class="muted">Nur vorab durch die Administration angelegte Geräte'
            . ' können Konfigurationsdateien abrufen. Ist das Modell einmal'
            . ' geprüft und WEG-weit freigegeben, gilt die Freigabe automatisch'
            . ' für weitere Geräte desselben Modells und Firmwareprofils.'
            . ' Unbekannte MAC-Adressen werden nicht automatisch angemeldet.'
            . '</p></details>';
    }

    private function __construct()
    {
    }
}
