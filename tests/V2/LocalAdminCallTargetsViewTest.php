<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminCallTargetsView;
use PHPUnit\Framework\TestCase;

final class LocalAdminCallTargetsViewTest extends TestCase
{
    public function testRendersExistingDirectSipFormFieldsAndApartmentOptions(): void
    {
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $html = LocalAdminCallTargetsView::render(
            new AdminOverview([], [], [$unit], [], []),
            'csrf-test'
        );

        self::assertStringContainsString('WE08', $html);
        self::assertStringContainsString('name="unit_id"', $html);
        self::assertStringContainsString('name="targets"', $html);
        self::assertStringContainsString('value="call_targets"', $html);
        self::assertStringContainsString('name="csrf" value="csrf-test"', $html);
        self::assertStringContainsString('maxlength="1400"', $html);
        self::assertSame(1, substr_count($html, '<form method="post"'));
    }

    public function testEscapesApartmentLabelAndCsrfToken(): void
    {
        $unit = new Unit(1, 1, 'unit-id', '<script>alert(1)</script>', '<img src=x>', true);
        $html = LocalAdminCallTargetsView::render(
            new AdminOverview([], [], [$unit], [], []),
            'csrf"<'
        );

        self::assertStringNotContainsString('<img src=x>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;img src=x&gt;', $html);
        self::assertStringContainsString('csrf&quot;&lt;', $html);
    }
}
