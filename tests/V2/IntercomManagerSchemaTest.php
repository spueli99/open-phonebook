<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Storage\MariaDbV2StandaloneSchema;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class IntercomManagerSchemaTest extends TestCase
{
    public function testBothStandaloneDatabasesCreateOnlyIdenticalImTables(): void
    {
        $root = dirname(__DIR__, 2);
        $sqlite = array_merge(
            $this->tableNames($root . '/src/V2/Storage/SqliteV2Schema.php'),
            $this->tableNames($root . '/src/V2/Storage/SqliteV2AdminSchema.php')
        );
        $maria = $this->tableNames($root . '/src/V2/Storage/MariaDbV2StandaloneSchema.php');

        sort($sqlite, SORT_STRING);
        sort($maria, SORT_STRING);

        self::assertCount(16, $sqlite);
        self::assertSame($sqlite, $maria);

        foreach ($sqlite as $name) {
            self::assertStringStartsWith('im_', $name);
        }

        self::assertContains('im_schema_info', $sqlite);
        self::assertContains('im_devices', $sqlite);
        self::assertContains('im_admins', $sqlite);
        self::assertContains('im_unit_sip_targets', $sqlite);
        self::assertContains('im_audit_events', $sqlite);
        self::assertSame(1, SqliteV2Schema::VERSION);
        self::assertSame(1, MariaDbV2StandaloneSchema::VERSION);
    }

    /**
     * @return list<string>
     */
    private function tableNames(string $path): array
    {
        $source = file_get_contents($path);
        if (!is_string($source)) {
            throw new RuntimeException('Schema source not found.');
        }

        $names = [];
        preg_match_all('/CREATE TABLE IF NOT EXISTS (im_[a-z_]+)/', $source, $matches);
        foreach ($matches[1] as $name) {
            $names[] = $name;
        }

        return $names;
    }
}
