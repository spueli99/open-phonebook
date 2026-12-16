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
     * @param array<string, bool> $credentialStatus
     * @param array<int, bool> $configuredDoors
     */
    public static function render(
        AdminOverview $overview,
        string $csrf,
        string $notice,
        array $releaseStates = [],
        array $twoNPlans = [],
        array $fanvilI506w = [],
        array $yealinkT54w = [],
        array $credentialStatus = [],
        array $configuredDoors = []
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
            $body .= str_starts_with($notice, 'Neuer Gerätezugang für ')
                ? '<section role="status"><h2>Gerätezugang – nur einmal sichtbar</h2>'
                    . '<p>Passwörter jetzt geschützt kopieren. Die Anzeige verschwindet '
                    . 'beim nächsten Seitenaufruf.</p><pre style="overflow:auto">'
                    . $esc($notice) . '</pre></section>'
                : '<p role="status">' . $esc($notice) . '</p>';
        }

        $body .= LocalAdminLocationsView::render($overview, $csrf, $configuredDoors);

        $body .= LocalAdminModelsView::render($overview, $csrf, $releaseStates);

        $body .= LocalAdminDevicesView::render($overview, $csrf, $credentialStatus);

        $body .= LocalAdminCallTargetsView::render($overview, $csrf);

        $body .= TwoNBuildingPlanView::render($twoNPlans);
        $body .= FanvilI506wAdminView::render($fanvilI506w);
        $body .= YealinkT54wAdminView::render($yealinkT54w);

        return LocalAdminShellView::render($overview, $twoNPlans, $body);
    }

    private function __construct()
    {
    }
}
