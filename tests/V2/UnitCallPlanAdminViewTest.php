<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\UnitCallPlanAdminView;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\TestCase;

final class UnitCallPlanAdminViewTest extends TestCase
{
    public function testRendersAssignedAndOrderedTargets(): void
    {
        $site = new Site(1, 'site-id', 'Estate', true);
        $building = new Building(5, 1, 'building-id', 'House Five', '5', true);
        $unit = new Unit(8, 5, 'unit-id', 'Apartment Eight', 'WE08', true);
        $targets = new UnitCallTargets(8, [
            new DirectSipDestination('sip:indoor1@10.30.8.20'),
            new DirectSipDestination('sip:indoor2@10.30.8.21'),
        ]);

        $html = UnitCallPlanAdminView::render(
            new AdminOverview([$site], [$building], [$unit], [], []),
            $targets,
            8,
            'csrf-test',
            'Saved'
        );

        self::assertStringContainsString('Estate / House Five / WE08', $html);
        self::assertStringContainsString('value="indoor1"', $html);
        self::assertStringContainsString('value="10.30.8.20"', $html);
        self::assertStringContainsString('value="indoor2"', $html);
        self::assertStringContainsString('value="10.30.8.21"', $html);
        self::assertSame(4, substr_count($html, 'name="sip_users[]"'));
        self::assertSame(4, substr_count($html, 'name="sip_hosts[]"'));
        self::assertSame(2, substr_count($html, 'name="phone_numbers[]"'));
        self::assertSame(2, substr_count($html, 'name="phone_accounts[]"'));
        self::assertStringContainsString('name="csrf" value="csrf-test"', $html);
        self::assertStringContainsString('value="clear"', $html);
    }

    public function testEscapesUntrustedNamesAndDoesNotShowFormWithoutUnit(): void
    {
        $site = new Site(1, 'site-id', '<script>alert(1)</script>', true);
        $html = UnitCallPlanAdminView::render(
            new AdminOverview([$site], [], [], [], []),
            null,
            0,
            'csrf',
            '<unsafe>message'
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<unsafe>', $html);
        self::assertStringContainsString('&lt;unsafe&gt;message', $html);
        self::assertStringNotContainsString('name="sip_users[]"', $html);
    }
}
