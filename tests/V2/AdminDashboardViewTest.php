<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminDashboardView;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use PHPUnit\Framework\TestCase;

final class AdminDashboardViewTest extends TestCase
{
    public function testRendersHierarchicalInventoryAndSafeStatusActions(): void
    {
        $site = new Site(1, 'site-id', 'Example Estate', true);
        $building = new Building(5, 1, 'building-id', 'House Five', '5', true);
        $unit = new Unit(8, 5, 'unit-id', 'Apartment Eight', 'WE08', true);
        $model = new DeviceModel('model-01', 'Yealink', 'SIP-T54W');
        $device = new ManagedDevice(
            new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', 'AA:BB:CC:DD:EE:FF'),
            'model-01',
            8,
            'Indoor Station',
            true,
            5,
            DeviceLifecycleStatus::Registered
        );
        $html = AdminDashboardView::render(
            new AdminOverview([$site], [$building], [$unit], [$model], [$device]),
            'csrf-test'
        );

        self::assertStringContainsString('Example Estate', $html);
        self::assertStringContainsString('House Five', $html);
        self::assertStringContainsString('WE08', $html);
        self::assertStringContainsString('SIP-T54W', $html);
        self::assertStringContainsString('aa:bb:cc:dd:ee:ff', $html);
        self::assertStringContainsString('name="status" value="approved"', $html);
        self::assertStringContainsString('name="csrf" value="csrf-test"', $html);
    }

    public function testEscapesUntrustedInventoryAndFormValues(): void
    {
        $site = new Site(1, 'site-id', '<script>alert(1)</script>', true);
        $device = new ManagedDevice(
            new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', 'aabbccddeeff'),
            'model-01',
            null,
            'Door <img src=x onerror=alert(1)>',
            true,
            5
        );
        $html = AdminDashboardView::render(
            new AdminOverview([$site], [], [], [], [$device]),
            '"><svg/onload=alert(1)>',
            '<unsafe>message'
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringNotContainsString('value=""><svg', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('&lt;unsafe&gt;message', $html);
    }

    public function testRetiredDeviceHasNoLifecycleForm(): void
    {
        $device = new ManagedDevice(
            new DeviceIdentity('device-01', '2N', 'IP Verso 2.0', 'aabbccddeeff'),
            'model-01',
            null,
            'Door station',
            true,
            5,
            DeviceLifecycleStatus::Retired
        );

        $html = AdminDashboardView::render(
            new AdminOverview([], [], [], [], [$device]),
            'token'
        );

        self::assertStringContainsString('Abgeschlossen', $html);
        self::assertStringNotContainsString('name="action" value="transition"', $html);
    }

    public function testEmptyOverviewIsExplicit(): void
    {
        $html = AdminDashboardView::render(new AdminOverview([], [], [], [], []), 'csrf');

        self::assertStringContainsString('Noch keine Standorte', $html);
        self::assertStringContainsString('Noch keine Geräte registriert', $html);
    }
}
