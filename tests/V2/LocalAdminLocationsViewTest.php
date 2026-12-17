<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\LocalAdminFormView;
use OpenPhonebook\V2\Admin\LocalAdminLocationsView;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use PHPUnit\Framework\TestCase;

final class LocalAdminLocationsViewTest extends TestCase
{
    public function testRendersSiteBuildingUnitAndPreservesThreeForms(): void
    {
        $site = new Site(1, 'site-id', 'WEG 13180', true);
        $building = new Building(5, 1, 'building-id', 'Haus 5', 'H05', true);
        $unit = new Unit(8, 5, 'unit-id', 'Wohnung 08', 'WE08', true);
        $html = LocalAdminLocationsView::render(
            new AdminOverview([$site], [$building], [$unit], [], []),
            'csrf-test'
        );

        self::assertStringContainsString('WEG 13180', $html);
        self::assertStringContainsString('Haus 5', $html);
        self::assertStringContainsString('WE08', $html);
        self::assertSame(3, substr_count($html, '<form method="post"'));
        self::assertSame(3, substr_count($html, 'name="csrf" value="csrf-test"'));
        self::assertStringContainsString('value="create_site"', $html);
        self::assertStringContainsString('value="create_building"', $html);
        self::assertStringContainsString('value="create_unit"', $html);
    }

    public function testEscapesUntrustedLabelsAndCsrfFields(): void
    {
        $site = new Site(1, 'site-id', '<script>alert(1)</script>', true);
        $building = new Building(1, 1, 'building', '<img src=x>', 'H01', true);
        $unit = new Unit(1, 1, 'unit', 'Unknown', 'WE"<bad>', true);
        $html = LocalAdminLocationsView::render(
            new AdminOverview([$site], [$building], [$unit], [], []),
            'token"<'
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<img src=x>', $html);
        self::assertStringNotContainsString('WE"<bad>', $html);
        self::assertStringContainsString('token&quot;&lt;', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testOnlyRegistered2nBuildingShowsDoorConfiguration(): void
    {
        $site = new Site(1, 'site-id', 'WEG', true);
        $house = new Building(13, 1, 'b13', 'Haus 13', 'H13', true);
        $house5 = new Building(5, 1, 'b5', 'Haus 5', 'H05', true);
        $model = new DeviceModel('2n-id', '2N', 'IP Verso 2.0');
        $door = new ManagedDevice(
            new DeviceIdentity('door-id', '2N', 'IP Verso 2.0', '02:aa:bb:cc:dd:13'),
            $model->id,
            null,
            'Tür Haus 13',
            true,
            13
        );
        $html = LocalAdminLocationsView::render(
            new AdminOverview([$site], [$house, $house5], [], [$model], [$door]),
            'csrf-test',
            [13 => true]
        );

        self::assertSame(1, substr_count($html, 'value="configure_house_door"'));
        self::assertStringContainsString('Türstation konfigurieren (vorhanden)', $html);
        self::assertStringContainsString('name="door_sip_uri"', $html);
        self::assertStringContainsString('name="dtmf_code"', $html);
        self::assertSame(1, substr_count($html, 'name="dtmf_code"'));
        self::assertStringNotContainsString('731942', $html);
    }

    public function testSharedFormHelperEscapesAction(): void
    {
        $html = LocalAdminFormView::start('csrf', 'bad" onmouseover="evil');

        self::assertStringContainsString('value="bad&quot; onmouseover=&quot;evil"', $html);
        self::assertStringNotContainsString('value="bad" onmouseover=', $html);
    }

    public function testEmptyLocationStructureStaysEditable(): void
    {
        $html = LocalAdminLocationsView::render(new AdminOverview([], [], [], [], []), 'csrf');

        self::assertStringContainsString('Noch keine Standorte erfasst', $html);
        self::assertStringContainsString('value="create_site"', $html);
    }
}
