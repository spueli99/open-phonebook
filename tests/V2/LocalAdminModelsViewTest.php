<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminModelsView;
use OpenPhonebook\V2\Devices\DeviceModel;
use PHPUnit\Framework\TestCase;

final class LocalAdminModelsViewTest extends TestCase
{
    public function testRendersGlobalPolicyAndAllOriginalHardwareEvidenceFields(): void
    {
        $model = new DeviceModel('fanvil-i506w', 'Fanvil', 'i506W', '1.0');
        $html = LocalAdminModelsView::render(
            new AdminOverview([], [], [], [$model], []),
            'csrf-test',
            ['fanvil-i506w' => ['approved' => true, 'tested' => ['direct_sip']]]
        );

        self::assertStringContainsString('Fanvil', $html);
        self::assertStringContainsString('i506W', $html);
        self::assertStringContainsString('direct_sip', $html);
        self::assertStringContainsString('Freigegeben', $html);
        self::assertSame(3, substr_count($html, '<form method="post"'));
        self::assertSame(3, substr_count($html, 'name="csrf" value="csrf-test"'));
        self::assertStringContainsString('value="create_model"', $html);
        self::assertStringContainsString('value="verify_capability"', $html);
        self::assertStringContainsString('value="set_policy"', $html);
        self::assertStringContainsString('name="evidence"', $html);
        self::assertStringContainsString('name="confirmed"', $html);
        self::assertStringContainsString('value="trusted"', $html);
        self::assertStringContainsString('value="disabled"', $html);
    }

    public function testEscapesUntrustedCatalogAndTestLabels(): void
    {
        $model = new DeviceModel('id', '<script>alert(1)</script>', 'i506W', '1.0');
        $html = LocalAdminModelsView::render(
            new AdminOverview([], [], [], [$model], []),
            'csrf"<',
            ['id' => ['approved' => false, 'tested' => ['<img src=x onerror=alert(1)>']]]
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        self::assertStringContainsString('csrf&quot;&lt;', $html);
        self::assertStringContainsString('Gesperrt', $html);
    }

    public function testEmptyModelsHaveNoVerifiedFirmwareOptions(): void
    {
        $html = LocalAdminModelsView::render(new AdminOverview([], [], [], [], []), 'csrf', []);

        self::assertStringContainsString('Alle Gerätetypen', $html);
        self::assertSame(0, substr_count($html, 'name="model_id" required><option'));
        self::assertSame(3, substr_count($html, '<form method="post"'));
    }
}
