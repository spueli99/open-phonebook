<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

final class DeviceEnrollmentPolicyAdminView
{
    public static function render(
        AdminOverview $overview,
        string $csrf,
        int $buildingId,
        string $modelId,
        bool $enabled,
        string $message
    ): string {
        $escape = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $body = '<h1>Zentrale Gerätefreigabe</h1>'
            . '<p><a href="/v2/admin/enrollment/batch/">Geräte gemeinsam erfassen</a></p>'
            . '<p>Eine Richtlinie pro Gebäude und Gerätemodell. '
            . 'Nach vertrauenswürdiger Registrierung durch einen Administrator '
            . 'werden passende Geräte ohne zusätzlichen Freigabeklick aktiviert, '
            . 'sofern die Provisionierung des konkreten Firmwareprofils am Gerät getestet wurde.</p>'
            . '<p>Neue, selbstständig meldende oder unbekannte MAC-Adressen werden '
            . 'hierdurch nicht automatisch registriert.</p>';

        if ($message !== '') {
            $body .= '<p role="status">' . $escape($message) . '</p>';
        }

        $body .= '<form method="get" action="/v2/admin/enrollment/">'
            . '<label>Gebäude<select name="building_id" required>'
            . '<option value="">Bitte wählen</option>';

        foreach ($overview->buildings as $building) {
            if (!$building->isActive) {
                continue;
            }

            $selected = $buildingId === $building->id ? ' selected' : '';
            $body .= '<option value="' . $building->id . '"' . $selected . '>'
                . $escape($building->name) . '</option>';
        }

        $body .= '</select></label><label>Gerätemodell<select name="model_id" required>'
            . '<option value="">Bitte wählen</option>';

        foreach ($overview->models as $model) {
            $selected = $modelId === $model->id ? ' selected' : '';
            $label = $model->manufacturer . ' / ' . $model->model
                . ' / ' . ($model->firmwareProfile !== '' ? $model->firmwareProfile : 'Firmware offen');
            $body .= '<option value="' . $escape($model->id) . '"' . $selected . '>'
                . $escape($label) . '</option>';
        }

        $body .= '</select></label><button type="submit">Richtlinie anzeigen</button></form>';

        if ($buildingId > 0 && $modelId !== '') {
            $body .= '<section><h2>Richtlinie bearbeiten</h2>'
                . '<p>Aktuell: <strong>'
                . ($enabled ? 'Automatische Freigabe bei vertrauenswürdiger Registrierung' : 'Manuelle Freigabe')
                . '</strong></p>'
                . '<form method="post" action="/v2/admin/enrollment/">'
                . '<input type="hidden" name="csrf" value="' . $escape($csrf) . '">'
                . '<input type="hidden" name="building_id" value="' . $buildingId . '">'
                . '<input type="hidden" name="model_id" value="' . $escape($modelId) . '">'
                . '<label>Freigabeverfahren<select name="mode">'
                . '<option value="manual"' . ($enabled ? '' : ' selected') . '>Manuell (Standard)</option>'
                . '<option value="trusted"' . ($enabled ? ' selected' : '') . '>'
                . 'Automatisch für administrativ erfasste, geprüfte Geräte</option>'
                . '</select></label><button type="submit">Richtlinie speichern</button></form>'
                . '<p>Die Einstellung wirkt nur auf später registrierte Geräte. '
                . 'Bestehende Sperren oder zurückgezogene Freigaben bleiben unverändert.</p></section>';
        }

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Gerätefreigabe – Open Phonebook</title>'
            . '<link rel="stylesheet" href="/v2/assets/admin.css">'
            . '<style>main{max-width:48rem;margin:auto;padding:2rem 1rem}'
            . 'label{display:block;margin:1rem 0}select{display:block;width:100%;'
            . 'padding:.65rem;box-sizing:border-box}'
            . 'section{padding:1rem;border:1px solid #999;border-radius:.5rem}'
            . 'button{padding:.65rem 1rem}</style></head><body>'
            . '<main><p><a href="/v2/admin/">← Zur Administration</a></p>'
            . $body . '</main></body></html>';
    }

    private function __construct()
    {
    }
}
