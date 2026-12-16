<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\IntercomTopologyView;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use PHPUnit\Framework\TestCase;

final class IntercomTopologyViewTest extends TestCase
{
    public function testRendersMultipleApartmentDevicesAndDoorWithoutClaimingLiveLink(): void
    {
        $building = new Building(5, 1, 'building-id', 'Haus 5', 'H05', true);
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $door = new ManagedDevice(
            new DeviceIdentity('door-id', '2N', 'IP Verso 2.0', '00:01:02:03:04:05'),
            'model-door',
            null,
            'Tür Haus 5',
            true,
            5
        );
        $fanvil = new ManagedDevice(
            new DeviceIdentity('fanvil-id', 'Fanvil', 'i506W', '00:01:02:03:04:06'),
            'model-fanvil',
            8,
            'Innenstation WE08',
            true,
            5
        );
        $yealink = new ManagedDevice(
            new DeviceIdentity('yealink-id', 'Yealink', 'SIP-T54W', '00:01:02:03:04:07'),
            'model-yealink',
            8,
            'Telefon WE08',
            true,
            5,
            DeviceLifecycleStatus::Approved
        );

        $html = IntercomTopologyView::render(
            new AdminOverview([], [$building], [$unit], [], [$door, $fanvil, $yealink])
        );

        self::assertStringContainsString('Haus 5', $html);
        self::assertStringContainsString('WE08', $html);
        self::assertStringContainsString('Tür Haus 5', $html);
        self::assertStringContainsString('Innenstation WE08', $html);
        self::assertStringContainsString('Telefon WE08', $html);
        self::assertStringContainsString('approved', $html);
        self::assertStringContainsString('keine bestätigte SIP-', $html);
        self::assertSame(3, substr_count($html, 'class="topology-device"'));
        self::assertSame(3, substr_count($html, '<details class="topology-device">'));
        self::assertSame(3, substr_count($html, '<summary>'));
        self::assertStringContainsString('00:01:02:03:04:07', $html);
        self::assertStringContainsString('Gerätekennung', $html);
        self::assertStringContainsString('Nicht auf Erreichbarkeit', $html);
    }

    public function testEscapesUntrustedDeviceAndBuildingNames(): void
    {
        $building = new Building(1, 1, 'building', '<script>alert(1)</script>', 'H01', true);
        $unit = new Unit(1, 1, 'unit', 'A', '<img src=x onerror=alert(1)>', true);
        $device = new ManagedDevice(
            new DeviceIdentity('id', 'Yealink', 'SIP-T54W', '00:01:02:03:04:08'),
            'model-id',
            1,
            '<svg onload=alert(1)>',
            true,
            1
        );

        $html = IntercomTopologyView::render(
            new AdminOverview([], [$building], [$unit], [], [$device])
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringNotContainsString('<svg onload', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('&lt;svg onload=alert(1)&gt;', $html);
    }

    public function testShowsEmptyStatesWithoutCreatingFakeDevices(): void
    {
        $building = new Building(1, 1, 'building', 'Haus 1', 'H01', true);
        $unit = new Unit(1, 1, 'unit', 'Wohnung 01', 'WE01', true);
        $html = IntercomTopologyView::render(
            new AdminOverview([], [$building], [$unit], [], [])
        );

        self::assertSame(2, substr_count($html, 'Kein Gerät erfasst'));
        self::assertSame(0, substr_count($html, 'class="topology-device"'));
    }
    public function testRendersOnlySavedSipTargetsFromMatchingBuildingPlan(): void
    {
        $building = new Building(5, 1, 'building-id', 'Haus 5', 'H05', true);
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $other = new Unit(9, 5, 'other-id', 'Wohnung 09', 'WE09', true);
        $plan = new TwoNBuildingCallPlan(5, [
            [
                'unit_id' => 8,
                'code' => 'WE08',
                'destinations' => [
                    'sip:we08@10.30.8.20',
                    'sip:we08@10.30.8.21',
                ],
            ],
            [
                'unit_id' => 9,
                'code' => 'WE09',
                'destinations' => [],
            ],
        ], ['Kein Direkt-SIP-Rufziel für WE09.']);

        $html = IntercomTopologyView::render(
            new AdminOverview([], [$building], [$unit, $other], [], []),
            [$plan]
        );

        self::assertStringContainsString('2 gespeicherte SIP-Rufziele', $html);
        self::assertStringContainsString('sip:we08@10.30.8.20', $html);
        self::assertStringContainsString('sip:we08@10.30.8.21', $html);
        self::assertStringContainsString('Kein SIP-Rufziel hinterlegt', $html);
        self::assertStringContainsString('keine geprüfte Rufverbindung', $html);
        self::assertSame(2, substr_count($html, '<li><code>'));
    }

    public function testIgnoresPlansOfOtherBuildings(): void
    {
        $building = new Building(1, 1, 'building-id', 'Haus 1', 'H01', true);
        $unit = new Unit(1, 1, 'unit-id', 'Wohnung 01', 'WE01', true);
        $foreign = new TwoNBuildingCallPlan(5, [
            ['unit_id' => 1, 'code' => 'WE01', 'destinations' => ['sip:wrong@10.30.8.20']],
        ], []);

        $html = IntercomTopologyView::render(
            new AdminOverview([], [$building], [$unit], [], []),
            [$foreign]
        );

        self::assertStringNotContainsString('sip:wrong@', $html);
        self::assertStringNotContainsString('gespeicherte SIP-Rufziele', $html);
    }

}
