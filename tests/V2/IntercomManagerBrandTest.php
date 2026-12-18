<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Admin\AdminOverview;
use OpenPhonebook\V2\Admin\SqliteLocalAdminView;
use OpenPhonebook\V2\Admin\UnitCallPlanAdminView;
use PHPUnit\Framework\TestCase;

final class IntercomManagerBrandTest extends TestCase
{
    public function testStandalonePagesUseIntercomManagerNameAndRoutes(): void
    {
        $overview = new AdminOverview([], [], [], [], []);
        $dashboard = SqliteLocalAdminView::render($overview, 'csrf-test', '');
        $unit = UnitCallPlanAdminView::render($overview, null, 0, 'csrf-test', '');

        self::assertStringContainsString('Intercom Manager', $dashboard);
        self::assertStringNotContainsString('Open Phonebook', $dashboard);
        self::assertStringContainsString('/intercom-manager/call-targets/', $dashboard);
        self::assertStringContainsString('/intercom-manager/doors/', $dashboard);
        self::assertStringContainsString('Intercom Manager', $unit);
        self::assertStringContainsString('/intercom-manager/', $unit);
    }

    public function testCleanPublicEntrypointsExistWithoutObsoleteV2LocalEntrypoints(): void
    {
        $root = dirname(__DIR__, 2);

        $files = [
            '/public/intercom-manager/index.php',
            '/public/intercom-manager/install/index.php',
            '/public/intercom-manager/call-targets/index.php',
            '/public/intercom-manager/doors/index.php',
            '/public/intercom-manager/provision/index.php',
        ];
        foreach ($files as $file) {
            self::assertFileExists($root . $file);
        }

        self::assertFileDoesNotExist($root . '/public/v2/local/index.php');
        self::assertFileDoesNotExist($root . '/public/v2/install/index.php');
    }
}
