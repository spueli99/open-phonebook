<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use PDO;
use RuntimeException;

/**
 * Independent SQLite v0.2 runtime. Legacy v0.1 bootstrap is never invoked.
 */
final readonly class SqliteV2Appliance
{
    private function __construct(
        public PDO $database,
        public SqliteV2AdminAuthentication $authentication
    ) {
    }

    public static function boot(string $projectRoot): self
    {
        $config = Config::load($projectRoot);

        if (
            $config->deploymentProfile() !== DeploymentProfile::Appliance
            || $config->get('v2.sqlite.enabled') !== true
        ) {
            throw new RuntimeException('SQLite v0.2 appliance is disabled.');
        }

        $path = $config->get('v2.sqlite.path');
        $key = $config->get('app.key');

        if (!is_string($path) || !is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('SQLite appliance configuration is incomplete.');
        }

        $public = realpath($projectRoot . '/public');
        $parent = realpath(dirname($path));

        if (
            $public === false
            || $parent === false
            || ($parent === $public || str_starts_with($parent, $public . '/'))
            || !is_file($path)
        ) {
            throw new RuntimeException('SQLite database must exist outside the public directory.');
        }

        $database = SqliteV2ConnectionFactory::file($path);
        $check = $database->query('SELECT version FROM v2_schema_info LIMIT 1');

        if ($check === false || (int) $check->fetchColumn() !== SqliteV2Schema::VERSION) {
            throw new RuntimeException('SQLite v0.2 schema is not initialized.');
        }

        return new self($database, new SqliteV2AdminAuthentication($database, $key));
    }
}
