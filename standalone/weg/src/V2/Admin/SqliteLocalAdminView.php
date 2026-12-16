<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;

final class SqliteLocalAdminView
{
    /**
     * @param array<string, array{approved: bool, tested: list<string>}> $releaseStates
     * @param list<TwoNBuildingCallPlan> $twoNPlans
     * @param list<array{name: string, mac: string, unit: string, firmware: string, call_plan: string, destinations: int, approved: bool, credentials: bool}> $fanvilI506w
     * @param list<array{name: string, mac: string, unit: string, firmware: string, call_plan: string, destinations: int, approved: bool, credentials: bool}> $yealinkT54w
     */
    public static function render(
        AdminOverview $overview,
        string $csrf,
        string $notice,
        array $releaseStates = [],
        array $twoNPlans = [],
        array $fanvilI506w = [],
        array $yealinkT54w = []
    ): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $url = '/admin/';
        $body = '<h1 id="overview">Übersicht</h1>'
            . '<p>Einmalige Modellfreigabe für alle Häuser. Häuser und Wohnungen '
            . 'bestimmen nur die Geräte- und SIP-Zuordnung.</p>'
            . '<form method="post" action="' . $url . '">'
            . '<input type="hidden" name="csrf" value="' . $esc($csrf) . '">'
            . '<input type="hidden" name="action" value="logout">'
            . '<button>Abmelden</button></form>';

        if ($notice !== '') {
            $body .= str_starts_with($notice, 'MAC;GERAETE_ID;')
                ? '<section role="status"><h2>Neue Gerätezugänge – nur einmal sichtbar</h2>'
                    . '<p>Passwörter jetzt geschützt kopieren. Die Anzeige verschwindet '
                    . 'beim nächsten Seitenaufruf.</p><pre style="overflow:auto">'
                    . $esc($notice) . '</pre></section>'
                : '<p role="status">' . $esc($notice) . '</p>';
        }

        $body .= LocalAdminLocationsView::render($overview, $csrf);

        $body .= LocalAdminModelsView::render($overview, $csrf, $releaseStates);

        $body .= '<section id="devices" class="panel"><h2>Geräte erfassen</h2>'
            . '<p>Bekannte MAC-Adressen aus einer Tabelle einfügen, maximal 100. '
            . 'Für Außensprechstellen ohne Wohnung ist der Code „-“ vorgesehen.</p>'
            . LocalAdminFormView::start($csrf, 'batch')
            . '<label>Gebäude <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $body .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        $body .= '</select></label><label>Modell <select name="model_id" required>';

        foreach ($overview->models as $model) {
            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>Wohnungscode;MAC;Gerätename'
            . '<textarea name="entries" maxlength="24576" rows="6" required '
            . 'placeholder="WE08;02:00:00:00:00:08;Innenstation WE08"></textarea></label>'
            . '<button>Geräte gesammelt erfassen</button></form>'
            . '<h3>Inventar</h3><table><thead><tr>'
            . '<th>Gerät</th><th>Modell</th><th>Zuordnung</th><th>Status</th>'
            . '</tr></thead><tbody>';

        foreach ($overview->devices as $device) {
            $assignment = 'Türstation / Gebäude';

            foreach ($overview->units as $unit) {
                if ($unit->id === $device->unitId) {
                    $assignment = $unit->code ?? $unit->name;
                    break;
                }
            }

            $body .= '<tr><td>' . $esc($device->displayName) . '</td>'
                . '<td>' . $esc($device->identity->manufacturer . ' / '
                    . $device->identity->model) . '</td>'
                . '<td>' . $esc($assignment) . '</td><td>'
                . $esc($device->status->value) . '</td></tr>';
        }

        $body .= '</tbody></table>'
            . '<h3>Neue Gerätezugänge bereitstellen</h3>'
            . '<p>Einmalig für alle neu freigegebenen Geräte. Jeder Gerätezugang '
            . 'erhält ein eigenes zufälliges Passwort. Bestehende Passwörter '
            . 'werden nicht verändert. Das ist noch keine automatische '
            . 'Herstellerkonfiguration.</p>'
            . LocalAdminFormView::start($csrf, 'issue_new_credentials')
            . '<button>Alle neuen Gerätezugänge erzeugen</button></form></section>'
            . '<section id="call-targets" class="panel"><h2>Wohnungs-SIP-Rufziele</h2>'
            . '<p>Pro Wohnung ein bis vier direkte SIP-Zieladressen, '
            . 'jeweils eine pro Zeile. Keine Zugangsdaten eingeben.</p>'
            . LocalAdminFormView::start($csrf, 'call_targets')
            . '<label>Wohnung <select name="unit_id" required>';

        foreach ($overview->units as $unit) {
            $body .= '<option value="' . $unit->id . '">'
                . $esc($unit->code ?? $unit->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>SIP-Ziele <textarea name="targets" rows="4" '
            . 'maxlength="1400" placeholder="sip:we08@10.30.8.20" required></textarea></label>'
            . '<button>Rufplan speichern</button></form></section>';

        $body .= TwoNBuildingPlanView::render($twoNPlans);
        $body .= FanvilI506wAdminView::render($fanvilI506w);
        $body .= YealinkT54wAdminView::render($yealinkT54w);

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
            . '<title>Open Phonebook – WEG-Verwaltung</title>'
            . '<link rel="stylesheet" href="/assets/admin.css">'
            . '<script defer src="/assets/weg-theme.js"></script>'
            . '</head><body class="weg-shell">'
            . '<a class="skip" href="#content">Zum Inhalt springen</a>'
            . '<aside class="weg-sidebar">'
            . '<div class="brand"><div class="logo" aria-hidden="true">⌘</div>'
            . '<div><b>Open Phonebook</b><small>WEG Auf der Scholle 1–13</small></div></div>'
            . '<div class="navigation">' . $navHtml . '</div>'
            . '<div class="asidefoot"><button id="theme-toggle" type="button"'
            . ' aria-label="Darstellung wechseln">◐ Darstellung wechseln</button></div>'
            . '</aside><main id="content">'
            . $summary . $topology . $body . $lower
            . '</main><footer class="weg-footer">'
            . '<span>WEG Auf der Scholle 1–13 · Open Phonebook</span>'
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
