<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/**
 * Displays the laboratory readiness of known Fanvil i506W devices.
 * An approved inventory record is never presented as a deployable vendor CFG.
 */
final class FanvilI506wAdminView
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
        $html = '<section><h2>Fanvil i506W – Vorbereitung und Firmwareprüfung</h2>'
            . '<p>Die Geräteübersicht dokumentiert Zuordnung, SIP-Rufplan, Firmwareprofil '
            . 'und Gerätezugänge. Dies ist <strong>keine getestete Fanvil-Konfiguration</strong>. '
            . 'Ein Herstelleradapter bleibt bis zum Firmwareexport und realen Gerätetest '
            . 'gesperrt. Keine SIP-, Video- oder Türöffnungsparameter werden erfunden.</p>'
            . '<p>Konfigurationsdatei je Gerät: MAC.cfg (ohne Doppelpunkte). '
            . 'Die Gerätezugänge werden über die gemeinsame Geräteverwaltung erzeugt.</p>';

        if ($devices === []) {
            return $html . '<p>Noch kein Fanvil i506W registriert.</p></section>';
        }

        $html .= '<table><thead><tr><th>Gerät</th><th>MAC</th><th>Wohnung</th>'
            . '<th>Firmware</th><th>Rufplan</th><th>WEG-Freigabe</th>'
            . '<th>Zugang</th></tr></thead><tbody>';

        foreach ($devices as $device) {
            $html .= '<tr><td>' . $esc($device['name']) . '</td><td>'
                . $esc($device['mac']) . '</td><td>' . $esc($device['unit'])
                . '</td><td>' . $esc($device['firmware']) . '</td><td>'
                . $esc($device['call_plan']) . ' (' . $device['destinations'] . ' Ziele)'
                . '</td><td>' . ($device['approved'] ? 'Freigegeben' : 'Gesperrt')
                . '</td><td>' . ($device['credentials'] ? 'Vorhanden' : 'Fehlt')
                . '</td></tr>';
        }

        return $html . '</tbody></table><p>Auch bei vollständigem Rufplan '
            . 'und freigegebenem Profil bleibt der i506W-Herstelleradapter '
            . 'bis zum erfolgreichen Hardwaretest deaktiviert.</p></section>';
    }

    private function __construct()
    {
    }
}
