<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Web;

use OpenPhonebook\I18n\Translator;
use OpenPhonebook\Web\AppChrome;
use PHPUnit\Framework\TestCase;

final class AppChromeTest extends TestCase
{
    public function testHeaderProvidesStableAppShellControls(): void
    {
        $html = AppChrome::header(
            Translator::load(dirname(__DIR__, 2), 'en')
        );

        self::assertStringContainsString('class="app-header"', $html);
        self::assertStringContainsString('class="app-brand"', $html);
        self::assertStringContainsString('Open Phonebook', $html);
        self::assertStringContainsString('class="app-primary-nav"', $html);
        self::assertStringContainsString('/address-books/', $html);
        self::assertStringContainsString('/devices/', $html);
        self::assertStringContainsString('/calls/', $html);
        self::assertStringContainsString('/notifications/', $html);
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
