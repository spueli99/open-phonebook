<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Telephony\UnitCallTargets;

final class UnitCallPlanAdminView
{
    public static function render(
        AdminOverview $overview,
        ?UnitCallTargets $targets,
        int $selectedUnitId,
        string $csrf,
        string $message
    ): string {
        $escape = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $body = '<h1>Wohnung – Klingelrufziele</h1>'
            . '<p>Eine Wohnung einmal einrichten: lokale Innenstation, weitere SIP-Geräte und optional externe Rufziele. '
            . 'Diese Rufziele können anschließend von der Türstation des Hauses übernommen werden. ' . 'Speichern ändert noch keine Geräte.</p>'
            . '<form method="get" action="/v2/admin/call-targets/">'
            . '<label for="unit">Wohnung wählen</label>'
            . '<select id="unit" name="unit_id" required><option value="">Bitte wählen</option>';

        foreach ($overview->sites as $site) {
            foreach ($overview->buildings as $building) {
                if ($building->siteId !== $site->id) {
                    continue;
                }

                foreach ($overview->units as $unit) {
                    if ($unit->buildingId !== $building->id || !$unit->isActive) {
                        continue;
                    }

                    $selected = $selectedUnitId === $unit->id ? ' selected' : '';
                    $name = $site->name . ' / ' . $building->name . ' / '
                        . ($unit->code ?? $unit->name);
                    $body .= '<option value="' . $unit->id . '"' . $selected . '>'
                        . $escape($name) . '</option>';
                }
            }
        }

        $body .= '</select><button type="submit">Rufziele anzeigen</button></form>';

        if ($message !== '') {
            $body .= '<p role="status">' . $escape($message) . '</p>';
        }

        if ($selectedUnitId > 0) {
            $body .= '<section><h2>Rufziele dieser Wohnung</h2>'
                . '<p>Lokales Gerät: z. B. <code>sip:we08@10.30.8.10</code> (IP .10 nur Vorschlag). '
                . 'Weitere Stationen erhalten zusätzliche Ziele. Externe Telefonnummern sind erst mit ' . 'einem konfigurierten SIP-Ausgangskonto und passender Rufzielunterstützung möglich; ' . 'hier derzeit ausschließlich gültige SIP-Adressen eintragen. Keine Passwörter.</p>'
                . '<form method="post" action="/v2/admin/call-targets/">'
                . '<input type="hidden" name="csrf" value="' . $escape($csrf) . '">'
                . '<input type="hidden" name="unit_id" value="' . $selectedUnitId . '">';

            for ($index = 0; $index < 4; $index++) {
                $uri = $targets?->destinations[$index]->uri ?? '';
                $body .= '<label>' . match ($index) { 0 => 'Innenstation (lokales SIP)', 1 => 'Weiteres SIP-Gerät', 2 => 'Zusätzliches SIP-Rufziel', default => 'Viertes SIP-Rufziel' }
                    . '<input name="destinations[]" maxlength="330" value="'
                    . $escape($uri) . '" placeholder="sip:user@host[:port]"></label>';
            }

            $body .= '<button name="action" value="save" type="submit">Speichern</button>'
                . '<button name="action" value="clear" type="submit" class="danger"'
                . '>'
                . 'Alle Rufziele löschen</button></form></section>';
        }

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Rufziele – Open Phonebook</title>'
            . '<link rel="stylesheet" href="/v2/assets/admin.css">'
            . '<style>main{max-width:48rem;margin:auto;padding:2rem 1rem}'
            . 'label{display:block;margin:1rem 0}input,select{display:block;max-width:100%;'
            . 'width:100%;padding:.65rem;box-sizing:border-box}'
            . 'button{margin:.5rem .5rem .5rem 0;padding:.6rem 1rem}'
            . 'section{padding:1rem;border:1px solid #999;border-radius:.5rem}'
            . '.danger{border-color:#a44}</style></head><body>'
            . '<main><p><a href="/v2/admin/">← Zur Administration</a></p>'
            . $body . '</main></body></html>';
    }

    private function __construct()
    {
    }
}
