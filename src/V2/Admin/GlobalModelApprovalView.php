<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/**
 * Single centralized model and firmware approval list. No per-house toggles.
 * All POST actions are subject to caller-side authenticated admin + CSRF.
 */
final class GlobalModelApprovalView
{
    /**
     * @param list<array{
     *   id: string, manufacturer: string, model: string, firmware: string,
     *   transport: string, verified: bool, enabled: bool, effective: bool
     * }> $models
     */
    public static function render(array $models, string $csrf): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $output = '<section id="modellfreigaben">'
            . '<h2>Zentrale Freigabe aller Gerätetypen</h2>'
            . '<p>Eine Freigabe pro Modell und exakt hinterlegtem Firmwareprofil '
            . 'für die gesamte WEG. Keine Bestätigung je Haus oder MAC-Adresse. '
            . 'Die Freigabe erfolgt erst nach einem tatsächlichen Gerätetest.</p>'
            . '<table><thead><tr><th>Hersteller / Modell</th><th>Firmware</th>'
            . '<th>Hardwaretest</th><th>WEG-Freigabe</th><th>Aktionen</th>'
            . '</tr></thead><tbody>';

        if ($models === []) {
            $output .= '<tr><td colspan="5">Noch keine Gerätetypen erfasst.</td></tr>';
        }

        foreach ($models as $model) {
            $output .= '<tr><td><strong>' . $esc($model['manufacturer'])
                . ' ' . $esc($model['model']) . '</strong></td>'
                . '<td>' . $esc($model['firmware'] !== '' ? $model['firmware'] : 'Fehlt') . '</td>'
                . '<td>' . $esc($model['transport']) . '</td>'
                . '<td>' . ($model['effective'] ? 'Freigegeben'
                    : ($model['enabled'] ? 'Gesperrt: Test fehlt' : 'Nicht freigegeben'))
                . '</td><td>'
                . self::formStart($csrf, 'approve_model', $model['id'])
                . '<input type="hidden" name="mode" value="'
                . ($model['enabled'] ? 'disabled' : 'trusted') . '">'
                . '<button type="submit"'
                . (!$model['verified'] && !$model['enabled'] ? ' disabled' : '')
                . '>' . ($model['enabled'] ? 'Freigabe aufheben' : 'WEG-weit freigeben')
                . '</button></form>'
                . self::formStart($csrf, 'verify_model', $model['id'])
                . '<label>Provisionierungsprotokoll'
                . '<select name="protocol" required>'
                . '<option value="http_provisioning">HTTP</option>'
                . '<option value="https_provisioning">HTTPS</option>'
                . '</select></label>'
                . '<label>Prüfergebnis<select name="verification">'
                . '<option value="documented">Nur dokumentiert / noch ungetestet</option>'
                . '<option value="device_tested">Am Gerät erfolgreich getestet</option>'
                . '</select></label>'
                . '<label><input type="checkbox" name="confirmed" value="yes" required>'
                . ' Ich bestätige das ausgewählte Prüfergebnis für genau dieses '
                . 'Modell und diese Firmware.</label>'
                . '<button type="submit">Prüfstatus speichern</button></form>'
                . '</td></tr>';
        }

        return $output . '</tbody></table></section>';
    }

    private static function formStart(string $csrf, string $action, string $modelId): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        return '<form method="post" action="/admin/">'
            . '<input type="hidden" name="csrf" value="' . $esc($csrf) . '">'
            . '<input type="hidden" name="action" value="' . $action . '">'
            . '<input type="hidden" name="model_id" value="' . $esc($modelId) . '">';
    }

    private function __construct()
    {
    }
}
