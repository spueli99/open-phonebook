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

        $body .= '<section id="buildings" class="panel"><h2>Gebäude &amp; Wohnungen</h2>';

        foreach ($overview->sites as $site) {
            $body .= '<h3>' . $esc($site->name) . '</h3>';

            foreach ($overview->buildings as $building) {
                if ($building->siteId !== $site->id) {
                    continue;
                }

                $body .= '<p><strong>' . $esc($building->name) . '</strong>: ';

                foreach ($overview->units as $unit) {
                    if ($unit->buildingId === $building->id) {
                        $body .= $esc($unit->code ?? $unit->name) . ' ';
                    }
                }

                $body .= '</p>';
            }
        }

        $body .= '</section><section id="locations" class="panel"><h2>Standort, Haus oder Wohnung ergänzen</h2>'
            . self::formStart($csrf, 'create_site')
            . '<label>Neuer Standort <input name="name" maxlength="160" required></label>'
            . '<button>Standort anlegen</button></form>'
            . self::formStart($csrf, 'create_building')
            . '<label>Standort <select name="site_id" required>';

        foreach ($overview->sites as $site) {
            $body .= '<option value="' . $site->id . '">' . $esc($site->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>Hausname <input name="name" maxlength="160" required></label>'
            . '<label>Hauscode <input name="code" maxlength="64"></label>'
            . '<button>Haus anlegen</button></form>'
            . self::formStart($csrf, 'create_unit')
            . '<label>Haus <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $body .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        $body .= '</select></label>'
            . '<label>Wohnungsname <input name="name" maxlength="160" required></label>'
            . '<label>Wohnungscode <input name="code" maxlength="64"></label>'
            . '<button>Wohnung anlegen</button></form></section>'
            . '<section id="models" class="panel"><h2>Modelle, Firmware &amp; Freigaben</h2>'
            . '<p>Die automatische Freigabe erfordert einen tatsächlichen Hardwaretest '
            . 'der Provisionierung und ein passendes Firmwareprofil.</p>'
            . self::formStart($csrf, 'create_model')
            . '<label>Hersteller <input name="manufacturer" maxlength="80" required></label>'
            . '<label>Modell <input name="model" maxlength="100" required></label>'
            . '<label>Firmwareprofil <input name="firmware" maxlength="80" required></label>'
            . '<button>Modell erfassen</button></form>'
            . '<h3>Alle Gerätetypen – Freigabestatus</h3>';

        $body .= '<p>Eine Freigabe gilt für alle Häuser. Geräte sind erst nach tatsächlichem '
            . 'Firmware-/Hardwaretest für automatische Erfassung freigabefähig. '
            . 'Konfigurationsauslieferung bleibt bis zur Herstellerprüfung gesperrt.</p>'
            . '<table><thead><tr><th>Hersteller</th><th>Modell</th>'
            . '<th>Firmware</th><th>Prüfung</th><th>WEG-Freigabe</th>'
            . '</tr></thead><tbody>';

        foreach ($overview->models as $model) {
            $state = $releaseStates[$model->id] ?? ['approved' => false, 'tested' => []];
            $tested = $state['tested'];
            $body .= '<tr><td>' . $esc($model->manufacturer) . '</td><td>'
                . $esc($model->model) . '</td><td>'
                . $esc($model->firmwareProfile === '' ? 'Noch ohne Firmware' : $model->firmwareProfile)
                . '</td><td>' . $esc($tested === []
                    ? 'Nicht getestet'
                    : implode(', ', $tested)) . '</td><td>'
                . ($state['approved'] ? 'Freigegeben' : 'Gesperrt') . '</td></tr>';
        }

        $body .= '</tbody></table><h3>Hardwareprüfung dokumentieren</h3>'
            . self::formStart($csrf, 'verify_capability')
            . '<label>Firmwareprofil <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label><label>Geprüfte Funktion'
            . '<select name="capability" required>'
            . '<option value="http_provisioning">HTTP-Provisionierung</option>'
            . '<option value="https_provisioning">HTTPS-Provisionierung</option>'
            . '<option value="direct_sip">SIP-Direktruf</option>'
            . '<option value="audio">Audio</option>'
            . '<option value="video">Video</option>'
            . '<option value="video_preview">Video vor Annahme</option>'
            . '<option value="door_unlock">Türöffnung</option>'
            . '<option value="multiple_call_targets">Mehrere SIP-Ziele</option>'
            . '</select></label>'
            . '<label>Hardware-/Firmware-Testnachweis '
            . '<input name="evidence" minlength="12" maxlength="240" required '
            . 'placeholder="Firmware, Gerät, Datum und Testfall dokumentieren"></label>'
            . '<label><input type="checkbox" name="confirmed" value="yes" required>'
            . ' Ich bestätige den tatsächlich durchgeführten Hardwaretest.</label>'
            . '<button>Hardwaretest vermerken</button></form>'
            . self::formStart($csrf, 'set_policy')
            . '<label>Firmwareprofil für WEG-weite Freigabe <select name="model_id" required>';

        foreach ($overview->models as $model) {
            if ($model->firmwareProfile === '') {
                continue;
            }

            $body .= '<option value="' . $esc($model->id) . '">'
                . $esc($model->manufacturer . ' / ' . $model->model
                    . ' / ' . $model->firmwareProfile) . '</option>';
        }

        $body .= '</select></label><label>Richtlinie <select name="mode">'
            . '<option value="disabled">Nicht automatisch freigeben</option>'
            . '<option value="trusted">Automatisch für geprüfte Geräte</option>'
            . '</select></label><button>Globale Richtlinie speichern</button></form></section>'
            . '<section id="devices" class="panel"><h2>Geräte erfassen</h2>'
            . '<p>Bekannte MAC-Adressen aus einer Tabelle einfügen, maximal 100. '
            . 'Für Außensprechstellen ohne Wohnung ist der Code „-“ vorgesehen.</p>'
            . self::formStart($csrf, 'batch')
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
            . self::formStart($csrf, 'issue_new_credentials')
            . '<button>Alle neuen Gerätezugänge erzeugen</button></form></section>'
            . '<section id="call-targets" class="panel"><h2>Wohnungs-SIP-Rufziele</h2>'
            . '<p>Pro Wohnung ein bis vier direkte SIP-Zieladressen, '
            . 'jeweils eine pro Zeile. Keine Zugangsdaten eingeben.</p>'
            . self::formStart($csrf, 'call_targets')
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

        $topology = '<section id="topology" class="panel">'
            . '<div class="eyebrow">INFRASTRUKTUR · SOLLSTRUKTUR</div>'
            . '<h2>Intercom-Topologie</h2>'
            . '<p>Gebäude, Türstationen und Wohnungen. Eine Türstation wird hier'
            . ' nur dann als tatsächlich erfasst angezeigt, wenn sie im Inventar'
            . ' hinterlegt ist. Netzwerk- und SIP-Erreichbarkeit werden nicht vorgetäuscht.</p>'
            . '<div class="topology-buildings">';

        foreach ($overview->buildings as $building) {
            $count = 0;
            $unitBadges = '';

            foreach ($overview->units as $unit) {
                if ($unit->buildingId !== $building->id) {
                    continue;
                }

                ++$count;
                $unitBadges .= '<span class="topology-unit">'
                    . $esc($unit->code ?? $unit->name) . '</span>';
            }

            $doorCount = 0;

            foreach ($overview->devices as $device) {
                if ($device->buildingId === $building->id && $device->unitId === null) {
                    ++$doorCount;
                }
            }

            $topology .= '<article class="topology-building"><h3>'
                . $esc($building->name) . '</h3><div class="topology-door">'
                . 'Türstationen erfasst: ' . $doorCount . '</div>'
                . '<p class="muted">' . $count . ' Wohnungen</p>'
                . '<div class="topology-units">' . $unitBadges . '</div></article>';
        }

        $topology .= '</div><p class="muted">Vollständige SIP-/Netzwerk-Kanten'
            . ' und anklickbare Gerätedetails folgen nach gesicherter Datenmodell-Anbindung.</p>'
            . '</section>';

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


    private static function formStart(string $csrf, string $action): string
    {
        return '<form method="post" action="/admin/">'
            . '<input type="hidden" name="csrf" value="'
            . htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . '<input type="hidden" name="action" value="' . $action . '">';
    }

    private function __construct()
    {
    }
}
