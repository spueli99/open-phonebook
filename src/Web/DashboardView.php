<?php

declare(strict_types=1);

namespace OpenPhonebook\Web;

use OpenPhonebook\Auth\AuthenticatedUser;
use OpenPhonebook\I18n\Translator;

final class DashboardView
{
    public static function render(
        Translator $translator,
        AuthenticatedUser $user,
        string $csrfToken,
        bool $canManageUsers,
        bool $canViewOperations,
        bool $canViewAudit
    ): string {
        $name = Html::escape($user->displayName);
        $primaryCards = [
            self::card(
                '/address-books/',
                $translator->get('nav.contacts'),
                $translator->get('dashboard.contacts_help'),
                'contacts'
            ),
            self::card(
                '/devices/',
                $translator->get('nav.devices'),
                $translator->get('dashboard.devices_help'),
                'devices'
            ),
            self::card(
                '/calls/',
                $translator->get('nav.calls'),
                $translator->get('dashboard.calls_help'),
                'calls'
            ),
            self::card(
                '/notifications/',
                $translator->get('nav.notifications'),
                $translator->get('dashboard.notifications_help'),
                'notifications'
            ),
        ];

        $administrationCards = [];

        if ($canViewOperations) {
            $administrationCards[] = self::card(
                '/admin/operations/',
                $translator->get('nav.operations'),
                $translator->get('dashboard.operations_help'),
                'operations'
            );
        }

        if ($canViewAudit) {
            $administrationCards[] = self::card(
                '/admin/audit/',
                $translator->get('nav.audit'),
                $translator->get('dashboard.audit_help'),
                'audit'
            );
        }

        if ($canManageUsers) {
            $administrationCards[] = self::card(
                '/admin/users/',
                $translator->get('nav.users'),
                $translator->get('dashboard.users_help'),
                'users'
            );
        }

        $administration = '';

        if ($administrationCards !== []) {
            $administration = self::section(
                'dashboard-administration',
                $translator->get('dashboard.section.administration'),
                $translator->get('dashboard.section.administration_help'),
                $administrationCards
            );
        }

        return '<!doctype html>'
            . '<html lang="' . Html::escape($translator->locale) . '">'
            . '<head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<link rel="manifest" href="/manifest.webmanifest">'
            . '<meta name="theme-color" content="#0b1b2e">'
            . '<script src="/assets/pwa.js" defer></script>'
            . '<title>' . Html::escape($translator->get('dashboard.title'))
            . ' · Open Phonebook</title>'
            . '<link rel="stylesheet" href="/assets/app.css">'
            . '</head><body>'
            . AppChrome::header($translator, $csrfToken)
            . '<main class="app-main dashboard-shell">'
            . '<header class="dashboard-header">'
            . '<h1>' . Html::escape($translator->get('dashboard.title')) . '</h1>'
            . '<p>' . Html::escape($translator->get('dashboard.welcome'))
            . ' ' . $name . '</p>'
            . '</header>'
            . self::section(
                'dashboard-phonebook',
                $translator->get('dashboard.section.phonebook'),
                $translator->get('dashboard.section.phonebook_help'),
                $primaryCards
            )
            . $administration
            . '</main>'
            . AppChrome::footer()
            . '</body></html>';
    }

    /**
     * @param list<string> $cards
     */
    private static function section(
        string $id,
        string $title,
        string $description,
        array $cards
    ): string {
        return '<section class="dashboard-section" aria-labelledby="'
            . Html::escape($id) . '">'
            . '<div class="dashboard-section-header">'
            . '<div><h2 id="' . Html::escape($id) . '">'
            . Html::escape($title) . '</h2>'
            . '<p>' . Html::escape($description) . '</p></div>'
            . '</div>'
            . '<div class="dashboard-grid">'
            . implode('', $cards)
            . '</div></section>';
    }

    private static function card(
        string $href,
        string $label,
        string $description,
        string $icon
    ): string {
        return '<a class="dashboard-card" href="'
            . Html::escape($href) . '">'
            . '<span class="dashboard-card-icon" aria-hidden="true">'
            . self::icon($icon)
            . '</span>'
            . '<span class="dashboard-card-body">'
            . '<span class="dashboard-card-title">'
            . Html::escape($label) . '</span>'
            . '<span class="dashboard-card-copy">'
            . Html::escape($description) . '</span>'
            . '</span>'
            . '<span class="dashboard-card-arrow" aria-hidden="true">›</span>'
            . '</a>';
    }

    private static function icon(string $name): string
    {
        return match ($name) {
            'contacts' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M5 4.5h11.5A2.5 2.5 0 0 1 19 7v12.5H7.5A2.5 2.5 0 0 1 5 17V4.5Z"/>'
                . '<path d="M5 7H3m2 4H3m2 4H3m6-4.5a2 2 0 1 0 4 0 2 2 0 0 0-4 0Zm-1.5 5c.8-1.4 2-2 3.5-2s2.7.6 3.5 2"/>'
                . '</svg>',
            'devices' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<rect x="4" y="3.5" width="16" height="17" rx="2.5"/>'
                . '<path d="M8 7h8M9 17h6M10 10.5h4v3h-4z"/>'
                . '</svg>',
            'calls' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M7.2 4 9 7.8c.3.6.2 1.3-.3 1.8l-1.2 1.2a14 14 0 0 0 5.7 5.7l1.2-1.2c.5-.5 1.2-.6 1.8-.3L20 16.8c.7.3 1 1 .8 1.7l-.5 2c-.2.7-.8 1.1-1.5 1.1C9.7 21.6 2.4 14.3 2.4 5.2c0-.7.4-1.3 1.1-1.5l2-.5C6.2 3 6.9 3.3 7.2 4Z"/>'
                . '<path d="M14 4h6m-3-3 3 3-3 3"/>'
                . '</svg>',
            'notifications' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M6.5 9a5.5 5.5 0 0 1 11 0c0 6 2.5 6 2.5 7.5H4C4 15 6.5 15 6.5 9Z"/>'
                . '<path d="M9.5 19a2.5 2.5 0 0 0 5 0"/>'
                . '</svg>',
            'operations' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M3 12h4l2-5 4 10 2-5h6"/>'
                . '</svg>',
            'audit' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M12 3 20 6v5c0 5-3.4 8.3-8 10-4.6-1.7-8-5-8-10V6l8-3Z"/>'
                . '<path d="m8.5 12 2.2 2.2 4.8-5"/>'
                . '</svg>',
            'users' => '<svg viewBox="0 0 24 24" focusable="false">'
                . '<path d="M8.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.5-1a3 3 0 1 0 0-6"/>'
                . '<path d="M2.5 20c0-4 2.4-6.5 6-6.5s6 2.5 6 6.5m1.5-7c3.3 0 5.5 2.2 5.5 5.5"/>'
                . '</svg>',
            default => '',
        };
    }

    private function __construct()
    {
    }
}
