<?php

declare(strict_types=1);

namespace OpenPhonebook\Web;

use OpenPhonebook\I18n\Translator;

final class AppChrome
{
    public static function header(Translator $translator): string
    {
        return '<header class="app-header">'
            . '<div class="app-header-inner">'
            . '<a class="app-brand" href="/" aria-label="Open Phonebook">'
            . '<span class="app-brand-mark" aria-hidden="true">'
            . self::phoneIcon()
            . '</span><span class="app-brand-text">Open Phonebook</span>'
            . '</a>'
            . self::primaryNavigation($translator)
            . '<div class="app-header-actions">'
            . '<button class="app-utility-button app-theme-toggle" '
            . 'type="button" aria-label="Change appearance" '
            . 'title="Change appearance">'
            . '<span class="theme-icon theme-icon-sun" aria-hidden="true">'
            . self::sunIcon()
            . '</span>'
            . '<span class="theme-icon theme-icon-moon" aria-hidden="true">'
            . self::moonIcon()
            . '</span>'
            . '</button>'
            . '</div></div></header>'
            . '<script src="/assets/theme.js" defer></script>';
    }

    public static function footer(): string
    {
        return '<footer class="app-footer">'
            . '<div class="app-footer-inner">'
            . '<span>&copy; ' . date('Y') . ' Open Phonebook</span>'
            . '<span aria-hidden="true">·</span>'
            . '<span>Self-hosted contact hub</span>'
            . '</div></footer>';
    }

    private static function primaryNavigation(Translator $translator): string
    {
        $items = [
            ['/', $translator->get('nav.dashboard')],
            ['/address-books/', $translator->get('nav.contacts')],
            ['/devices/', $translator->get('nav.devices')],
            ['/calls/', $translator->get('nav.calls')],
            ['/notifications/', $translator->get('nav.notifications')],
        ];

        $links = '';

        foreach ($items as [$href, $label]) {
            $links .= '<a href="' . Html::escape($href) . '">'
                . Html::escape($label) . '</a>';
        }

        return '<nav class="app-primary-nav" aria-label="'
            . Html::escape($translator->get('nav.dashboard'))
            . '">' . $links . '</nav>';
    }

    private static function phoneIcon(): string
    {
        return '<svg viewBox="0 0 24 24" focusable="false">'
            . '<path d="M7.4 3.5 9.8 7.7c.3.6.2 1.3-.3 1.8l-1.6 1.6'
            . 'a15.2 15.2 0 0 0 5 5l1.6-1.6c.5-.5 1.2-.6 1.8-.3'
            . 'l4.2 2.4c.6.3.9 1 .7 1.7l-.7 2.6c-.2.7-.8 1.1-1.5 1.1'
            . 'C9.6 22 2 14.4 2 5c0-.7.4-1.3 1.1-1.5l2.6-.7'
            . 'c.7-.2 1.4.1 1.7.7Z"></path></svg>';
    }

    private static function sunIcon(): string
    {
        return '<svg viewBox="0 0 24 24" focusable="false">'
            . '<circle cx="12" cy="12" r="3.5"></circle>'
            . '<path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42'
            . 'M17.65 17.65l1.42 1.42M2 12h2M20 12h2'
            . 'M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"></path>'
            . '</svg>';
    }

    private static function moonIcon(): string
    {
        return '<svg viewBox="0 0 24 24" focusable="false">'
            . '<path d="M20 15.4A8.5 8.5 0 0 1 8.6 4'
            . ' 8.5 8.5 0 1 0 20 15.4Z"></path></svg>';
    }

    private function __construct()
    {
    }
}
