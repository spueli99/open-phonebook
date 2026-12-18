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
            . '<p>Eine Wohnung einmal einrichten: lokale Innenstation und weitere SIP-Geräte. '
            . 'Diese Rufziele können anschließend von der Türstation des Hauses übernommen werden. '
            . 'Speichern ändert noch keine Geräte.</p>'
            . '<form method="get" action="/intercom-manager/call-targets/">'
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
                . 'Weitere Stationen erhalten zusätzliche Ziele. Hier nur lokale SIP-Geräte eintragen. '
                . 'Festnetz und Mobilnummern befinden sich im eigenen Bereich darunter. Keine Passwörter.</p>'
                . '<form method="post" action="/intercom-manager/call-targets/">'
                . '<input type="hidden" name="csrf" value="' . $escape($csrf) . '">'
                . '<input type="hidden" name="unit_id" value="' . $selectedUnitId . '">';

            $suggestedIp = '';
            $suggestedUser = '';
            foreach ($overview->units as $unit) {
                if ($unit->id === $selectedUnitId && preg_match('/^WE([0-9]{2})$/D', $unit->code ?? '', $match) === 1) {
                    $unitNumber = (int) $match[1];
                    if ($unitNumber >= 1 && $unitNumber <= 24) {
                        $suggestedIp = '10.30.' . $unitNumber . '.10';
                        $suggestedUser = strtolower($unit->code);
                    }
                    break;
                }
            }

            for ($index = 0; $index < 4; $index++) {
                $uri = $targets?->destinations[$index]->uri ?? '';
                $parts = $uri !== '' ? explode('@', substr($uri, 4), 2) : ['', ''];
                $userPart = $parts[0];
                $hostPart = $parts[1] ?? '';
                $caption = match ($index) {
                    0 => 'Innenstation (lokales SIP)',
                    1 => 'Weiteres SIP-Gerät',
                    2 => 'Zusätzliches SIP-Rufziel',
                    default => 'Viertes SIP-Rufziel',
                };
                $body .= '<fieldset><legend>' . $caption . '</legend>'
                    . '<label>SIP-Kennung<input name="sip_users[]" maxlength="64" value="'
                    . $escape($userPart) . '" placeholder="'
                    . $escape($index === 0 ? $suggestedUser : 'we08') . '"></label>'
                    . '<label>IP-Adresse / Hostname (optional mit Port)'
                    . '<input name="sip_hosts[]" maxlength="259" value="'
                    . $escape($hostPart) . '" placeholder="'
                    . $escape($index === 0 ? $suggestedIp : '10.30.8.11') . '"></label>'
                    . '</fieldset>';
            }

            $body .= '<h3>Externe Telefonnummern (optional)</h3>'
                . '<p>Festnetz und Mobilfunk werden über ein eingerichtetes ausgehendes SIP-Konto'
                . ' der Türstation angerufen. Die Auswahl des Kontos wird nicht automatisch eingerichtet.</p>';

            for ($index = 0; $index < 2; $index++) {
                $number = '';
                $account = 2;
                if ($targets !== null && isset($targets->phoneDestinations[$index])) {
                    $number = $targets->phoneDestinations[$index]->number;
                    $account = $targets->phoneDestinations[$index]->sipAccount;
                }
                $body .= '<fieldset><legend>Externe Nummer ' . ($index + 1) . '</legend>'
                    . '<label>Telefonnummer (nur Ziffern, optional +)'
                    . '<input name="phone_numbers[]" type="tel" maxlength="21" value="'
                    . $escape($number) . '" placeholder="+4915…"></label>'
                    . '<label>Ausgehendes SIP-Konto der 2N<select name="phone_accounts[]">';

                for ($line = 2; $line <= 4; $line++) {
                    $selected = $account === $line ? ' selected' : '';
                    $body .= '<option value="' . $line . '"' . $selected . '>SIP-Konto '
                        . $line . '</option>';
                }

                $body .= '</select></label></fieldset>';
            }

            $body .= '<p>Maximal vier Rufziele insgesamt. Zuerst lokale SIP-Stationen,'
                . ' danach externe Nummern. Die tatsächliche Rufabfolge muss am 2N-Gerät'
                . ' getestet werden.</p>'
                . '<button name="action" value="save" type="submit">Speichern</button>'
                . '<button name="action" value="clear" type="submit" class="danger"'
                . '>'
                . 'Alle Rufziele löschen</button></form></section>';
        }

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Rufziele – Intercom Manager</title>'
            . '<link rel="stylesheet" href="/intercom-manager/assets/admin.css">'
            . '<style>main{max-width:48rem;margin:auto;padding:2rem 1rem}'
            . 'label{display:block;margin:1rem 0}input,select{display:block;max-width:100%;'
            . 'width:100%;padding:.65rem;box-sizing:border-box}'
            . 'button{margin:.5rem .5rem .5rem 0;padding:.6rem 1rem}'
            . 'section{padding:1rem;border:1px solid #999;border-radius:.5rem}'
            . '.danger{border-color:#a44}fieldset{margin:1rem 0;border:1px solid #9995;'
            . 'border-radius:.5rem;padding:0 1rem}legend{font-weight:600}'
            . '</style></head><body>'
            . '<main><p><a href="/intercom-manager/">← Zur Administration</a></p>'
            . $body . '</main></body></html>';
    }

    private function __construct()
    {
    }
}
