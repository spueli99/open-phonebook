<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use OpenPhonebook\Database\ConnectionFactory;
use PDO;
use RuntimeException;

/**
 * The standalone local v0.2 app never invokes WebRuntime/v0.1.
 */
final readonly class LocalV2Appliance
{
    private function __construct(
        public PDO $database,
        public LocalV2AdminAuthentication $authentication
    ) {
    }

    public static function boot(string $root): self
    {
        $config = LocalV2Config::load($root);

        if (!is_file($root . '/storage/weg-intercom.installed')) {
            throw new RuntimeException('Local v0.2 installation is not complete.');
        }

        if ($config->driver() === 'sqlite') {
            $settings = $config->database();
            $path = $settings['path'] ?? null;

            if (!is_string($path) || !is_file($path) || is_link($path)) {
                throw new RuntimeException('SQLite file is unavailable.');
            }

            $public = realpath($root . '/public');
            $parent = realpath(dirname($path));

            if (
                $public === false || $parent === false
                || $parent === $public || str_starts_with($parent, $public . '/')
            ) {
                throw new RuntimeException('SQLite database must be private.');
            }

            $db = SqliteV2ConnectionFactory::file($path);
            SqliteV2AdminSchema::initialize($db);
            $check = $db->query('SELECT version FROM v2_schema_info LIMIT 1');
            $version = SqliteV2Schema::VERSION;
        } else {
            $db = ConnectionFactory::create($config->database());
            $check = $db->query('SELECT version FROM v2_local_schema_info LIMIT 1');
            $version = MariaDbV2StandaloneSchema::VERSION;
        }

        if ($check === false || (int) $check->fetchColumn() !== $version) {
            throw new RuntimeException('Unexpected local v0.2 schema version.');
        }

        return new self($db, new LocalV2AdminAuthentication($db, $config->key()));
    }
}
