<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminShellView;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use PHPUnit\Framework\TestCase;

final class LocalAdminShellViewTest extends TestCase
{
    public function testRendersMonitorNavigationInventoryAndTopology(): void
    {
        $building = new Building(5, 1, 'building-id', 'Haus 5', 'H05', true);
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $plan = new TwoNBuildingCallPlan(5, [
            ['unit_id' => 8, 'code' => 'WE08', 'destinations' => ['sip:we08@10.30.8.20']],
        ], []);

        $html = LocalAdminShellView::render(
            new AdminOverview([], [$building], [$unit], [], []),
            [$plan],
            '<section id="custom">Inhalt</section>'
        );

        self::assertStringContainsString('class="weg-sidebar"', $html);
        self::assertStringContainsString('id="theme-toggle"', $html);
        self::assertStringContainsString('src="/assets/weg-theme.js"', $html);
        self::assertStringContainsString('class="weg-footer"', $html);
        self::assertStringContainsString('id="topology"', $html);
        self::assertStringContainsString('id="custom"', $html);
        self::assertStringContainsString('Haus 5', $html);
        self::assertStringContainsString('sip:we08@10.30.8.20', $html);
        self::assertStringContainsString('Wohnungen', $html);
    }

    public function testUnknownLocationsDoNotFabricateTopologyDevices(): void
    {
        $html = LocalAdminShellView::render(
            new AdminOverview([], [], [], [], []),
            [],
            '<p>Leer</p>'
        );

        self::assertStringContainsString('Noch keine Gebäude erfasst', $html);
        self::assertStringNotContainsString('class="topology-device"', $html);
    }
}
