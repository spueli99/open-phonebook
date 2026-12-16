<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminDeviceRegistrationView;
use OpenPhonebook\V2\Devices\DeviceModel;
use PHPUnit\Framework\TestCase;

final class LocalAdminDeviceRegistrationViewTest extends TestCase
{
    public function testRendersHouseStationForm(): void
    {
        $model = new DeviceModel('2n-id', '2N', 'IP Verso 2.0');
        $html = LocalAdminDeviceRegistrationView::render(
            new AdminOverview([], [], [], [$model], []),
            'csrf-test',
            5,
            null
        );

        self::assertStringContainsString('Türstation / Hausgerät hinzufügen', $html);
        self::assertStringContainsString('name="building_id" value="5"', $html);
        self::assertStringContainsString('name="unit_id" value=""', $html);
        self::assertStringContainsString('value="register_device"', $html);
        self::assertStringContainsString('name="mac_address"', $html);
        self::assertStringContainsString('2N / IP Verso 2.0', $html);
    }

    public function testApartmentFormAndEscaping(): void
    {
        $model = new DeviceModel('id"<', '<script>alert(1)</script>', 'i506W');
        $html = LocalAdminDeviceRegistrationView::render(
            new AdminOverview([], [], [], [$model], []),
            'csrf"<',
            5,
            8
        );

        self::assertStringContainsString('Wohnungsstation hinzufügen', $html);
        self::assertStringContainsString('name="unit_id" value="8"', $html);
        self::assertStringContainsString('csrf&quot;&lt;', $html);
        self::assertStringContainsString('id&quot;&lt;', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testMissingModelsDoNotShowRegistrationForm(): void
    {
        $html = LocalAdminDeviceRegistrationView::render(
            new AdminOverview([], [], [], [], []),
            'csrf',
            5,
            null
        );

        self::assertStringContainsString('Bitte zuerst ein Gerätemodell anlegen', $html);
        self::assertStringNotContainsString('<form', $html);
    }
}
