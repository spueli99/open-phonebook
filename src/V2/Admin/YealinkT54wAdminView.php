<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/**
 * Read-only T54W laboratory readiness. Never represents tested SIP delivery.
 */
final class YealinkT54wAdminView
{
    /**
     * @param list<array{
     *   name: string, mac: string, unit: string, firmware: string,
     *   call_plan: string, destinations: int, approved: bool, credentials: bool
     * }> $devices
     */
    public static function render(array $devices): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '<section><h2>Yealink SIP-T54W – vorhandenes Testtelefon</h2>'
            . '<p>Geräte-, Firmware- und Direkt-SIP-Rufplanprüfung. '
            . 'Der vorhandene Yealink-Provisioning-Adapter liefert bisher nur '
            . 'ungefährliche Anzeigenamen, keine geprüften SIP-Konten, '
            . 'Direktanrufe oder Türöffnungsfunktionen. '
            . 'Der vollständige Direkt-SIP-Entwurf bleibt offline.</p>'
            . '<p>Das Telefon benötigt eine eigene MAC-Konfiguration '
            . '&lt;MAC&gt;.cfg. Die optionale gemeinsame T54W-Datei lautet '
            . '<code>y000000000096.cfg</code>; sie ist am '
            . 'geschützten Geräteendpunkt noch nicht freigegeben.</p>';

        if ($devices === []) {
            return $html . '<p>Noch kein Yealink SIP-T54W registriert.</p></section>';
        }

        $html .= '<table><thead><tr><th>Gerät</th><th>MAC</th><th>Wohnung</th>'
            . '<th>Firmware</th><th>Rufplan</th><th>Zentrale Freigabe</th>'
            . '<th>Gerätezugang</th></tr></thead><tbody>';

        foreach ($devices as $device) {
            $html .= '<tr><td>' . $esc($device['name']) . '</td><td>'
                . $esc($device['mac']) . '</td><td>' . $esc($device['unit'])
                . '</td><td>' . $esc($device['firmware']) . '</td><td>'
                . $esc($device['call_plan']) . ' (' . $device['destinations'] . ' Ziele)'
                . '</td><td>' . ($device['approved'] ? 'Freigegeben' : 'Gesperrt')
                . '</td><td>' . ($device['credentials'] ? 'Vorhanden' : 'Fehlt')
                . '</td></tr>';
        }

        return $html . '</tbody></table><p>Die echte Telefon-/Firmwareprüfung ist '
            . 'notwendig, bevor ein Direkt-SIP-Adapter für automatisches '
            . 'Provisioning freigeschaltet wird.</p></section>';
    }

    private function __construct()
    {
    }
}
