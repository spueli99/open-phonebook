<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;

/**
 * Read-only desired-state preview; no 2N XML or physical button mapping.
 */
final class TwoNBuildingPlanView
{
    /** @param list<TwoNBuildingCallPlan> $plans */
    public static function render(array $plans): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '<section><h2>2N IP Verso 2.0 – Rufplan-Vorbereitung</h2>'
            . '<p>Nur geplante SIP-Ziele. Keine fertige 2N-XML und keine '
            . 'geprüfte Reihenfolge der physischen Klingeltasten. '
            . 'Bis zum Originalexport bleibt die Gerätekonfiguration gesperrt.</p>';

        foreach ($plans as $plan) {
            $html .= '<h3>Haus-ID ' . $plan->buildingId . ' – '
                . ($plan->isReadyForExportMapping() ? 'Rufziele vollständig' : 'Unvollständig')
                . '</h3>';

            foreach ($plan->blockers as $reason) {
                $html .= '<p role="status">' . $esc($reason) . '</p>';
            }

            $html .= '<table><thead><tr><th>Wohnung</th><th>SIP-Ziele</th>'
                . '</tr></thead><tbody>';

            foreach ($plan->entries as $entry) {
                $html .= '<tr><td>' . $esc($entry['code']) . '</td><td>'
                    . $esc(implode(', ', $entry['destinations'])) . '</td></tr>';
            }

            $html .= '</tbody></table><p>Rufplan-Prüfsumme: <code>'
                . $esc($plan->fingerprint()) . '</code></p>';
        }

        return $html . '</section>';
    }

    private function __construct()
    {
    }
}
