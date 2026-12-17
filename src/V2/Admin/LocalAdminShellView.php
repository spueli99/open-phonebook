<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;

/** Unified WEG Network Monitor-style shell for the standalone admin. */
final class LocalAdminShellView
{
    /** @param list<TwoNBuildingCallPlan> $twoNPlans */
    public static function render(
        AdminOverview $overview,
        array $twoNPlans,
        string $body
    ): string {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $countBuildings = count($overview->buildings);
        $countUnits = count($overview->units);
        $countDevices = count($overview->devices);
        $countModels = count($overview->models);
        $navigation = [
            'WEG-VERWALTUNG' => [
                ['#overview', '▦', 'Übersicht'],
                ['#buildings', '⌂', 'Gebäude & Wohnungen'],
                ['#topology', '◇', 'Topologie'],
                ['#devices', '▤', 'Geräte'],
                ['#models', '▣', 'Modelle & Freigaben'],
            ],
            'KONFIGURATION' => [
                ['#call-targets', '◈', 'SIP / Rufziele'],
                ['#provisioning', '⚙', 'Provisionierung'],
            ],
            'BETRIEB' => [
                ['#readiness', '✓', 'Test & Readiness'],
                ['#system', '◉', 'System'],
            ],
        ];
        $navHtml = '';

        foreach ($navigation as $group => $links) {
            $navHtml .= '<div class="navlabel">' . $esc($group) . '</div><nav aria-label="'
                . $esc($group) . '">';

            foreach ($links as $link) {
                $active = $link[0] === '#overview' ? ' active' : '';
                $navHtml .= '<a class="navlink' . $active . '" href="' . $esc($link[0])
                    . '"><span class="navicon" aria-hidden="true">'
                    . $esc($link[1]) . '</span>' . $esc($link[2]) . '</a>';
            }

            $navHtml .= '</nav>';
        }

        $summary = '<section class="summary panel" aria-label="WEG-Systemübersicht">'
            . '<div class="eyebrow">INTERCOM · VERWALTUNGSÜBERSICHT</div>'
            . '<h2>Türsprechanlagen und Wohnungsstationen</h2>'
            . '<p>Geplanter und gespeicherter Gerätebestand; keine erfundene Live-Telemetrie.</p>'
            . '</section><div class="cards" aria-label="Inventar-Kennzahlen">'
            . self::tile('Gebäude', $countBuildings)
            . self::tile('Wohnungen', $countUnits)
            . self::tile('Geräte erfasst', $countDevices)
            . self::tile('Gerätemodelle', $countModels)
            . '</div>';

        $topology = IntercomTopologyView::render($overview, $twoNPlans);

        $lower = '<section id="provisioning" class="panel"><h2>Provisionierung</h2>'
            . '<p>Laborbetrieb. Automatische Herstellerkonfiguration nur nach'
            . ' nachgewiesenen Hardware- und Firmwaretests.</p></section>'
            . '<section id="readiness" class="panel"><h2>Test &amp; Readiness</h2>'
            . '<p>Modellfreigaben und Gerätetests bleiben getrennte Voraussetzungen.</p>'
            . '</section><section id="system" class="panel"><h2>System</h2>'
            . '<p>Eigenständige WEG-Anwendung · SQLite oder MariaDB bei Erstinstallation.</p>'
            . '</section>';

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>WEG Intercom Manager</title>'
            . '<link rel="stylesheet" href="/assets/admin.css">'
            . '<script defer src="/assets/weg-theme.js"></script>'
            . '</head><body class="weg-shell">'
            . '<a class="skip" href="#content">Zum Inhalt springen</a>'
            . '<aside class="weg-sidebar">'
            . '<div class="brand"><div class="logo" aria-hidden="true">⌘</div>'
            . '<div><b>WEG Intercom Manager</b><small>WEG Auf der Scholle 1–13</small></div></div>'
            . '<div class="navigation">' . $navHtml . '</div>'
            . '<div class="asidefoot"><button id="theme-toggle" type="button"'
            . ' aria-label="Darstellung wechseln">◐ Darstellung wechseln</button></div>'
            . '</aside><main id="content">'
            . $summary . $topology . $body . $lower
            . '</main><footer class="weg-footer">'
            . '<span>WEG Auf der Scholle 1–13 · WEG Intercom Manager</span>'
            . '<span>Lokale Administration</span>'
            . '<span>Version: Labor</span></footer></body></html>';
    }

    private static function tile(string $label, int $number): string
    {
        return '<div class="tile"><small>'
            . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</small><strong class="accent">' . $number . '</strong></div>';
    }

    private function __construct()
    {
    }
}
