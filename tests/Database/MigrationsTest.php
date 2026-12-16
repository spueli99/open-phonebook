<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Database;

use OpenPhonebook\Database\Migration;
use OpenPhonebook\Database\Migrations;
use PHPUnit\Framework\TestCase;

final class MigrationsTest extends TestCase
{
    public function testEveryMigrationFileIsRegisteredExactlyOnce(): void
    {
        $files = glob(
            dirname(__DIR__, 2) . '/database/migrations/Version*.php'
        );

        if ($files === false) {
            self::fail('Migration files could not be enumerated.');
        }

        $expectedClasses = array_map(
            static fn (string $path): string =>
                'OpenPhonebook\\Database\\Migrations\\'
                . pathinfo($path, PATHINFO_FILENAME),
            $files
        );

        $migrations = Migrations::all();
        $registeredClasses = array_map(
            static fn (Migration $migration): string =>
                $migration::class,
            $migrations
        );

        sort($expectedClasses);
        sort($registeredClasses);

        self::assertSame($expectedClasses, $registeredClasses);

        $ids = array_map(
            static fn (Migration $migration): string => $migration->id(),
            $migrations
        );

        self::assertCount(count($ids), array_unique($ids));
    }
}
