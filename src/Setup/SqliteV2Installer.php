<?php

declare(strict_types=1);

namespace OpenPhonebook\Setup;

use OpenPhonebook\V2\Storage\SqliteV2AdminAuthentication;
use OpenPhonebook\V2\Storage\SqliteV2AdminSchema;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use RuntimeException;

/**
 * Installs ONLY the independent local v0.2 application, not the legacy v0.1 app.
 */
final readonly class SqliteV2Installer
{
    public function __construct(
        private LocalConfigWriter $configWriter,
        private InstallationState $installationState
    ) {
    }

    public function install(
        string $projectRoot,
        string $baseUrl,
        string $timezone,
        string $locale,
        string $adminUsername,
        string $adminPassword
    ): void {
        if ($this->installationState->isInstalled()) {
            throw new RuntimeException('Open Phonebook is already installed.');
        }

        if (
            !extension_loaded('pdo_sqlite')
            || !str_starts_with($baseUrl, 'https://')
            || !in_array($timezone, timezone_identifiers_list(), true)
            || !in_array($locale, ['de', 'en'], true)
        ) {
            throw new RuntimeException('SQLite installation requirements are not met.');
        }

        $this->configWriter->assertWritable();
        $this->installationState->assertWritable();

        // Existing private storage/ is already a required installer directory.
        $directory = realpath($projectRoot . '/storage');

        if (
            $directory === false
            || !is_writable($directory)
            || is_link($projectRoot . '/storage')
        ) {
            throw new RuntimeException('Private storage directory is unavailable.');
        }

        $private = $directory . '/v2-private';

        if (!is_dir($private) && !mkdir($private, 0700)) {
            throw new RuntimeException('Cannot create private SQLite directory.');
        }

        if (is_link($private) || !is_dir($private) || !chmod($private, 0700)) {
            throw new RuntimeException('SQLite directory is unsafe.');
        }

        $path = $private . '/openphonebook.sqlite';

        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException('SQLite database already exists; refusing to overwrite.');
        }

        $key = bin2hex(random_bytes(32));
        $database = SqliteV2ConnectionFactory::file($path);
        SqliteV2Schema::initialize($database);
        SqliteV2AdminSchema::initialize($database);
        (new SqliteV2AdminAuthentication($database, $key))->createInitialAdmin(
            $adminUsername,
            $adminPassword
        );

        $this->configWriter->write([
            'app' => [
                'deployment_profile' => 'appliance',
                'base_url' => $baseUrl,
                'timezone' => $timezone,
                'locale' => $locale,
                'key' => $key,
            ],
            'v2' => [
                'sqlite' => [
                    'enabled' => true,
                    'path' => $path,
                ],
            ],
        ]);

        $this->installationState->markInstalled();
    }
}
