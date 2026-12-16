<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Web;

use OpenPhonebook\Web\AppChrome;
use PHPUnit\Framework\TestCase;

final class AppChromeTest extends TestCase
{
    public function testHeaderProvidesStableAppShellControls(): void
    {
        $html = AppChrome::header();

        self::assertStringContainsString('class="app-header"', $html);
        self::assertStringContainsString('class="app-brand"', $html);
        self::assertStringContainsString('Open Phonebook', $html);
        self::assertStringContainsString('href="/"', $html);
        self::assertStringContainsString(
            'class="app-utility-button app-theme-toggle"',
            $html
        );
        self::assertStringContainsString(
            '<script src="/assets/theme.js" defer></script>',
            $html
        );
    }

    public function testFooterKeepsProductIdentity(): void
    {
        $html = AppChrome::footer();

        self::assertStringContainsString('Open Phonebook', $html);
        self::assertStringContainsString('Self-hosted contact hub', $html);
    }
}
