<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/** Standalone direct-SIP target editor; write authorization remains in the controller. */
final class LocalAdminCallTargetsView
{
    public static function render(AdminOverview $overview, string $csrf): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
        $html = '<section id="call-targets" class="panel"><h2>Wohnungs-SIP-Rufziele</h2>'
            . '<p>Pro Wohnung ein bis vier direkte SIP-Zieladressen,'
            . ' jeweils eine pro Zeile. Keine Zugangsdaten eingeben.</p>'
            . LocalAdminFormView::start($csrf, 'call_targets')
            . '<label>Wohnung <select name="unit_id" required>';

        foreach ($overview->units as $unit) {
            $html .= '<option value="' . $unit->id . '">'
                . $esc($unit->code ?? $unit->name) . '</option>';
        }

        return $html . '</select></label>'
            . '<label>SIP-Ziele <textarea name="targets" rows="4" '
            . 'maxlength="1400" placeholder="sip:we08@10.30.8.20" required></textarea></label>'
            . '<button>Rufplan speichern</button></form></section>';
    }

    private function __construct()
    {
    }
}
