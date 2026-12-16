<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;

final class AdminDashboardView
{
    public static function render(AdminOverview $overview, string $csrf, string $message = ''): string
    {
        $siteCount = count($overview->sites);
        $buildingCount = count($overview->buildings);
        $unitCount = count($overview->units);
        $deviceCount = count($overview->devices);
        $body = '<header class="topbar"><a class="brand" href="/v2/admin/">'
            . '<span class="brand-icon" aria-hidden="true">OP</span>'
            . '<span>Open Phonebook <small>v0.2</small></span></a>'
            . '<span class="topbar-note">Administration · Pilot</span></header>'
            . '<div class="workspace"><aside class="sidebar">'
            . '<div class="sidebar-label">Verwaltung</div>'
            . '<nav aria-label="Hauptnavigation">'
            . '<a href="#overview">Übersicht</a>'
            . '<a href="#locations">Standorte und Wohnungen</a>'
            . '<a href="#inventory">Geräte</a>'
            . '<a href="/v2/admin/enrollment/">Automatische Freigabe</a>'
            . '<a href="/v2/admin/enrollment/batch/">Geräte-Sammelerfassung</a>'
            . '<a href="#models">Gerätemodelle</a>'
            . '<a href="#provisioning">Provisionierung</a>'
            . '<a href="/v2/admin/call-targets/">SIP-Rufziele</a>'
            . '<a href="#telephony">Telefonie</a>'
            . '</nav><div class="sidebar-foot">Eigenständige v0.2-Oberfläche</div>'
            . '</aside><main id="content">'
            . '<div class="eyebrow">Verwaltungsübersicht</div>'
            . '<h1 id="overview">Geräte und Standorte</h1>'
            . '<p class="lead">Standorte, Einheiten und SIP-Endgeräte zentral verwalten.'
            . ' Änderungen sind gerätebezogen; keine automatische Netzwerkkonfiguration.</p>';

        if ($message !== '') {
            $body .= '<div class="notice" role="status">' . self::escape($message) . '</div>';
        }

        $body .= '<div class="stat-grid" aria-label="Inventar-Kennzahlen">'
            . self::stat('Standorte', $siteCount)
            . self::stat('Gebäude', $buildingCount)
            . self::stat('Wohnungen', $unitCount)
            . self::stat('Geräte', $deviceCount)
            . '</div><section id="locations" class="panel">'
            . '<div class="panel-head"><div><div class="eyebrow">Struktur</div>'
            . '<h2>Standorte und Wohnungen</h2></div></div>';

        if ($overview->sites === []) {
            $body .= '<p class="empty">Noch keine Standorte hinterlegt.</p>';
        }

        foreach ($overview->sites as $site) {
            $body .= '<div class="site"><h3>' . self::escape($site->name) . '</h3>';
            $foundBuilding = false;

            foreach ($overview->buildings as $building) {
                if ($building->siteId !== $site->id) {
                    continue;
                }

                $foundBuilding = true;
                $body .= '<div class="building"><div class="building-title">'
                    . self::escape($building->name)
                    . self::state($building->isActive) . '</div><div class="unit-list">';
                $foundUnit = false;

                foreach ($overview->units as $unit) {
                    if ($unit->buildingId !== $building->id) {
                        continue;
                    }

                    $foundUnit = true;
                    $body .= '<span class="unit" title="' . self::escape($unit->name) . '">'
                        . self::escape($unit->code ?? $unit->name) . '</span>';
                }

                $body .= $foundUnit ? '' : '<span class="muted">Keine Wohnungen</span>';
                $body .= '</div></div>';
            }

            $body .= $foundBuilding ? '' : '<p class="empty">Noch keine Gebäude.</p>';
            $body .= '</div>';
        }

        $body .= '</section><section id="inventory" class="panel">'
            . '<div class="panel-head"><div><div class="eyebrow">Inventar</div>'
            . '<h2>Endgeräte</h2></div></div>'
            . '<div class="table-wrap"><table><thead><tr>'
            . '<th>Gerät</th><th>Hersteller / Modell</th><th>Zuordnung</th>'
            . '<th>Status</th><th>Aktion</th></tr></thead><tbody>';

        if ($overview->devices === []) {
            $body .= '<tr><td colspan="5" class="empty">Noch keine Geräte registriert.</td></tr>';
        }

        foreach ($overview->devices as $device) {
            $location = self::assignedTo($overview, $device->buildingId, $device->unitId);
            $body .= '<tr><td><strong>' . self::escape($device->displayName) . '</strong>'
                . '<small class="mono">' . self::escape($device->identity->macAddress) . '</small></td>'
                . '<td>' . self::escape($device->identity->manufacturer) . ' / '
                . self::escape($device->identity->model) . '</td>'
                . '<td>' . self::escape($location) . '</td>'
                . '<td><span class="status">' . self::escape($device->status->value)
                . '</span></td><td>' . self::actions(
                    $device->identity->deviceId,
                    $device->status,
                    $csrf
                ) . '</td></tr>';
        }

        $body .= '</tbody></table></div>'
            . '<div class="panel-footer"><h3>Neues Gerät erfassen</h3>'
            . '<p class="hint">Automatische Freigabe für geprüfte Geräteprofile einmalig '
            . '<a href="/v2/admin/enrollment/">einmal pro geprüftem Modell/Firmwareprofil festlegen</a>.</p>'
            . '<p class="hint">Gebäude ist Pflicht; Wohnung optional. Ein vorhandenes Modell auswählen.</p>'
            . '<form class="fields" method="post" action="/v2/admin/">'
            . '<input type="hidden" name="csrf" value="' . self::escape($csrf) . '">'
            . '<input type="hidden" name="action" value="register">'
            . '<label>Gerätename<input name="display_name" maxlength="160" required></label>'
            . '<label>MAC-Adresse<input name="mac_address" placeholder="aa:bb:cc:dd:ee:ff" required></label>'
            . '<label>Gerätemodell<select name="model_id" required><option value="">Bitte wählen</option>';

        foreach ($overview->models as $model) {
            $body .= '<option value="' . self::escape($model->id) . '">'
                . self::escape($model->manufacturer . ' / ' . $model->model)
                . '</option>';
        }

        $body .= '</select></label><label>Gebäude<select name="building_id" required>'
            . '<option value="">Bitte wählen</option>';

        foreach ($overview->buildings as $building) {
            if (!$building->isActive) {
                continue;
            }

            $body .= '<option value="' . $building->id . '">'
                . self::escape($building->name) . '</option>';
        }

        $body .= '</select></label><label>Wohnung (optional)<select name="unit_id">'
            . '<option value="">Keine Wohnung / Türstation</option>';

        foreach ($overview->units as $unit) {
            if (!$unit->isActive) {
                continue;
            }

            $body .= '<option value="' . $unit->id . '">'
                . self::escape($unit->code ?? $unit->name) . '</option>';
        }

        $body .= '</select></label><button type="submit">Gerät erfassen</button></form></div></section>'
            . '<section id="models" class="panel"><div class="panel-head">'
            . '<div><div class="eyebrow">Erweiterbar</div><h2>Hersteller und Modelle</h2></div>'
            . '</div><div class="model-list">';

        if ($overview->models === []) {
            $body .= '<p class="empty">Noch keine Modelle hinterlegt.</p>';
        }

        foreach ($overview->models as $model) {
            $body .= '<span class="model">' . self::escape($model->manufacturer)
                . ' · ' . self::escape($model->model) . '</span>';
        }

        $body .= '</div><div class="panel-footer"><h3>Modell hinzufügen</h3>'
            . '<form class="fields" method="post" action="/v2/admin/">'
            . '<input type="hidden" name="csrf" value="' . self::escape($csrf) . '">'
            . '<input type="hidden" name="action" value="add_model">'
            . '<label>Hersteller<input name="manufacturer" maxlength="80" required></label>'
            . '<label>Modell<input name="model" maxlength="100" required></label>'
            . '<label>Firmwareprofil (optional)<input name="firmware_profile" maxlength="80"></label>'
            . '<button type="submit">Modell hinzufügen</button></form></div></section>'
            . '<div class="lower-grid"><section id="provisioning" class="panel">'
            . '<h2>Provisionierung</h2><p>Gerätezugänge und Profilrevisionen werden getrennt verwaltet.</p>'
            . '<a href="/v2/admin/provisioning/">Pilotverwaltung öffnen</a>'
            . '<p class="hint">Nur für Systemadministratoren über HTTPS.</p></section>'
            . '<section id="telephony" class="panel"><h2>Telefonie</h2>'
            . '<p>Direkt-SIP ist die erste Betriebsart. Rufziele und PBX-Adapter'
            . ' erhalten eigene Module.</p><span class="status">In Entwicklung</span>'
            . '</section></div></main></div>';

        return '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Open Phonebook v0.2 – Administration</title>'
            . '<link rel="stylesheet" href="/v2/assets/admin.css"></head><body>'
            . '<a class="skip" href="#content">Zum Inhalt springen</a>'
            . $body . '</body></html>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function stat(string $label, int $count): string
    {
        return '<div class="stat"><strong>' . $count . '</strong><span>'
            . self::escape($label) . '</span></div>';
    }

    private static function state(bool $active): string
    {
        return $active ? '' : ' <span class="status">Inaktiv</span>';
    }

    private static function assignedTo(AdminOverview $overview, ?int $buildingId, ?int $unitId): string
    {
        $buildingName = 'Unzugeordnet';

        foreach ($overview->buildings as $building) {
            if ($building->id === $buildingId) {
                $buildingName = $building->name;
                break;
            }
        }

        foreach ($overview->units as $unit) {
            if ($unit->id === $unitId && $unit->buildingId === $buildingId) {
                return $buildingName . ' · ' . ($unit->code ?? $unit->name);
            }
        }

        return $buildingName;
    }

    private static function actions(
        string $deviceId,
        DeviceLifecycleStatus $status,
        string $csrf
    ): string {
        $next = match ($status) {
            DeviceLifecycleStatus::Registered,
            DeviceLifecycleStatus::Suspended => 'approved',
            DeviceLifecycleStatus::Approved => 'suspended',
            DeviceLifecycleStatus::Retired => null,
        };

        if ($next === null) {
            return '<span class="muted">Abgeschlossen</span>';
        }

        $caption = $next === 'approved' ? 'Freigeben' : 'Sperren';

        return '<form method="post" action="/v2/admin/">'
            . '<input type="hidden" name="csrf" value="' . self::escape($csrf) . '">'
            . '<input type="hidden" name="action" value="transition">'
            . '<input type="hidden" name="device_id" value="' . self::escape($deviceId) . '">'
            . '<input type="hidden" name="status" value="' . $next . '">'
            . '<button type="submit" class="quiet">' . $caption . '</button></form>';
    }

    private function __construct()
    {
    }
}
