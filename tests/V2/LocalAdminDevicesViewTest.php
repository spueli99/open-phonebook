<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminDevicesView;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use PHPUnit\Framework\TestCase;

final class LocalAdminDevicesViewTest extends TestCase
{
    public function testRendersInventoryWithoutBatchEnrollment(): void
    {
        $building = new Building(5, 1, 'building-id', 'Haus 5', 'H05', true);
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $model = new DeviceModel('yealink-t54w', 'Yealink', 'SIP-T54W', '96.87.0.20');
        $device = new ManagedDevice(
            new DeviceIdentity('device-id', 'Yealink', 'SIP-T54W', '00:01:02:03:04:05'),
            $model->id,
            8,
            'Innenstation WE08',
            true,
            5,
            DeviceLifecycleStatus::Approved
        );

        $html = LocalAdminDevicesView::render(
            new AdminOverview([], [$building], [$unit], [$model], [$device]),
            'csrf-test'
        );

        self::assertStringContainsString('Yealink / SIP-T54W', $html);
        self::assertStringContainsString('Innenstation WE08', $html);
        self::assertStringContainsString('WE08', $html);
        self::assertStringContainsString('approved', $html);
        self::assertSame(1, substr_count($html, '<form method="post"'));
        self::assertStringNotContainsString('value="batch"', $html);
        self::assertSame(1, substr_count($html, 'name="csrf" value="csrf-test"'));
        self::assertStringContainsString('value="issue_device_credentials"', $html);
        self::assertStringContainsString('jeweiligen Haus', $html);
        self::assertStringContainsString('name="device_id" value="device-id"', $html);
    }

    public function testEscapesUntrustedDeviceNamesAndModelNames(): void
    {
        $building = new Building(1, 1, 'building-id', '<script>alert(1)</script>', 'H01', true);
        $model = new DeviceModel('id', '<img src=x>', 'i506W', '1.0');
        $device = new ManagedDevice(
            new DeviceIdentity('device', 'Fanvil', 'i506W', '00:01:02:03:04:06'),
            'id',
            null,
            '<svg onload=alert(1)>',
            true,
            1
        );

        $html = LocalAdminDevicesView::render(
            new AdminOverview([], [$building], [], [$model], [$device]),
            'csrf"<'
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img src=x>', $html);
        self::assertStringNotContainsString('<svg onload', $html);
        self::assertStringContainsString('&lt;svg onload=alert(1)&gt;', $html);
        self::assertStringContainsString('csrf&quot;&lt;', $html);
    }

    public function testAlreadyIssuedDeviceDoesNotOfferNewPassword(): void
    {
        $device = new ManagedDevice(
            new DeviceIdentity('device-id', 'Yealink', 'SIP-T54W', '00:01:02:03:04:05'),
            'model-id',
            8,
            'WE08 T54W',
            true,
            5,
            DeviceLifecycleStatus::Approved
        );

        $html = LocalAdminDevicesView::render(
            new AdminOverview([], [], [], [], [$device]),
            'csrf-test',
            ['device-id' => true]
        );

        self::assertSame(0, substr_count($html, '<form method="post"'));
        self::assertStringContainsString('Gerätezugang vorhanden', $html);
    }

    public function testEmptyInventoryStillDisplaysEntryForms(): void
    {
        $html = LocalAdminDevicesView::render(new AdminOverview([], [], [], [], []), 'csrf');

        self::assertSame(0, substr_count($html, '<form method="post"'));
        self::assertStringContainsString('Geräteübersicht', $html);
        self::assertStringContainsString('Noch keine Geräte erfasst.', $html);
    }
}
