<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/**
 * Site, building and apartment inventory management; no device configuration.
 */
final class LocalAdminLocationsView
{
    /** @param array<int, bool> $configuredDoors */
    public static function render(
        AdminOverview $overview,
        string $csrf,
        array $configuredDoors = []
    ): string
    {
        $esc = static fn (string $value): string => htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $html = '<section id="buildings" class="panel"><h2>Gebäude &amp; Wohnungen</h2>';

        if ($overview->sites === []) {
            $html .= '<p class="muted">Noch keine Standorte erfasst.</p>';
        }

        foreach ($overview->sites as $site) {
            $html .= '<h3>' . $esc($site->name) . '</h3>';

            foreach ($overview->buildings as $building) {
                if ($building->siteId !== $site->id) {
                    continue;
                }

                $html .= '<div class="location-building"><h4>' . $esc($building->name)
                    . '</h4>' . LocalAdminDeviceRegistrationView::render(
                        $overview,
                        $csrf,
                        $building->id,
                        null
                    );

                foreach ($overview->devices as $device) {
                    if ($device->buildingId === $building->id && $device->unitId === null) {
                        $html .= self::device($device->displayName, $device->status->value, $esc);
                    }
                }

                $hasDoor = false;

                foreach ($overview->devices as $device) {
                    if (
                        $device->buildingId === $building->id
                        && $device->unitId === null
                        && $device->isActive
                        && $device->identity->manufacturer === '2N'
                        && $device->identity->model === 'IP Verso 2.0'
                    ) {
                        $hasDoor = true;
                        break;
                    }
                }

                if ($hasDoor) {
                    $html .= '<details class="device-add"><summary>Türstation konfigurieren'
                        . (($configuredDoors[$building->id] ?? false) ? ' (vorhanden)' : '')
                        . '</summary><p>Tür-SIP-Adresse und DTMF-Code gelten nur'
                        . ' für dieses Haus. Der Code wird verschlüsselt gespeichert.</p>'
                        . LocalAdminFormView::start($csrf, 'configure_house_door')
                        . '<input type="hidden" name="building_id" value="'
                        . $building->id . '">'
                        . '<label>SIP-Adresse der Haustür <input type="text"'
                        . ' name="door_sip_uri" maxlength="330" required'
                        . ' placeholder="sip:door@10.30.30.13"></label>'
                        . '<label>DTMF-Türöffnercode <input type="password"'
                        . ' name="dtmf_code" minlength="4" maxlength="12"'
                        . ' pattern="[0-9]{4,12}" autocomplete="off" required></label>'
                        . '<button>Haus-Türprofil speichern</button></form></details>';
                }

                $html .= '<div class="location-apartments">';

                $foundUnit = false;

                foreach ($overview->units as $unit) {
                    if ($unit->buildingId === $building->id) {
                        $foundUnit = true;
                        $html .= '<div class="location-apartment"><strong>'
                            . $esc($unit->code ?? $unit->name) . '</strong>'
                            . LocalAdminDeviceRegistrationView::render(
                                $overview,
                                $csrf,
                                $building->id,
                                $unit->id
                            );

                        foreach ($overview->devices as $device) {
                            if ($device->buildingId === $building->id && $device->unitId === $unit->id) {
                                $html .= self::device(
                                    $device->displayName,
                                    $device->status->value,
                                    $esc
                                );
                            }
                        }

                        $html .= '</div>';
                    }
                }

                if (!$foundUnit) {
                    $html .= '<span class="muted">Keine Wohnungen erfasst</span>';
                }

                $html .= '</div></div>';
            }
        }

        $html .= '</section><section id="locations" class="panel">'
            . '<h2>Standort, Haus oder Wohnung ergänzen</h2>'
            . LocalAdminFormView::start($csrf, 'create_site')
            . '<label>Neuer Standort <input name="name" maxlength="160" required></label>'
            . '<button>Standort anlegen</button></form>'
            . LocalAdminFormView::start($csrf, 'create_building')
            . '<label>Standort <select name="site_id" required>';

        foreach ($overview->sites as $site) {
            $html .= '<option value="' . $site->id . '">'
                . $esc($site->name) . '</option>';
        }

        $html .= '</select></label>'
            . '<label>Hausname <input name="name" maxlength="160" required></label>'
            . '<label>Hauscode <input name="code" maxlength="64"></label>'
            . '<button>Haus anlegen</button></form>'
            . LocalAdminFormView::start($csrf, 'create_unit')
            . '<label>Haus <select name="building_id" required>';

        foreach ($overview->buildings as $building) {
            $html .= '<option value="' . $building->id . '">'
                . $esc($building->name) . '</option>';
        }

        return $html . '</select></label>'
            . '<label>Wohnungsname <input name="name" maxlength="160" required></label>'
            . '<label>Wohnungscode <input name="code" maxlength="64"></label>'
            . '<button>Wohnung anlegen</button></form></section>';
    }

    /** @param callable(string): string $escape */
    private static function device(string $name, string $status, callable $escape): string
    {
        return '<div class="location-device"><strong>' . $escape($name)
            . '</strong><span>' . $escape($status) . '</span></div>';
    }

    private function __construct()
    {
    }
}
