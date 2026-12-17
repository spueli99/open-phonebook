<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

/**
 * Shared CSRF-protected form opening tag for the standalone admin pages.
 */
final class LocalAdminFormView
{
    public static function start(string $csrf, string $action): string
    {
        return '<form method="post" action="/admin/">'
            . '<input type="hidden" name="csrf" value="'
            . htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
            . '<input type="hidden" name="action" value="'
            . htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
    }

    private function __construct()
    {
    }
}
