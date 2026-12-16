<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\V2\Devices\SupportedDeviceModels;
use OpenPhonebook\Setup\LocalConfigWriter;
use PDO;
use RuntimeException;

/**
 * Fresh local v0.2 installation. No v0.1 migrations, users or install locks.
 */
final readonly class LocalV2Installer
{
    public function __construct(private string $root)
    {
    }

    /**
     * @param array<string, mixed> $connection
     */
    public function install(
        string $driver,
        array $connection,
        string $username,
        string $password
    ): void {
        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException('Invalid database type.');
        }

        $lock = $this->root . '/storage/v2-local.installed';
        $writer = new LocalConfigWriter($this->root . '/config/v2-local.php');
        $writer->assertWritable();

        if (is_file($lock) || is_file($this->root . '/config/v2-local.php')) {
            throw new RuntimeException('The local v0.2 application is already installed.');
        }

        $key = bin2hex(random_bytes(32));

        if ($driver === 'sqlite') {
            $storage = $this->root . '/storage/v2-private';

            if (
                !is_dir($storage) && !mkdir($storage, 0700)
                || is_link($storage) || !is_dir($storage)
                || !chmod($storage, 0700)
            ) {
                throw new RuntimeException('Cannot initialize secure SQLite storage.');
            }

            $path = $storage . '/openphonebook.sqlite';

            if (file_exists($path) || is_link($path)) {
                throw new RuntimeException('SQLite file already exists.');
            }

            $database = SqliteV2ConnectionFactory::file($path);
            SqliteV2Schema::initialize($database);
            SqliteV2AdminSchema::initialize($database);
            $settings = ['path' => $path];
        } else {
            if (($connection['driver'] ?? null) !== 'mysql') {
                throw new RuntimeException('MariaDB configuration is invalid.');
            }

            $database = ConnectionFactory::create($connection);
            MariaDbV2StandaloneSchema::initialize($database);
            $settings = $connection;
        }

        SupportedDeviceModels::seed((new LocalV2RepositoryFactory($database))->catalog());

        (new LocalV2AdminAuthentication($database, $key))->createInitialAdmin(
            $username,
            $password
        );

        $writer->write([
            'driver' => $driver,
            'key' => $key,
            'database' => $settings,
            'provisioning' => [
                // Local device HTTP bootstrap was explicitly selected for the WEG pilot.
                // Delivery still requires a verified model, approved device,
                // per-device credentials, profile and compatible adapter.
                'allow_http' => true,
                'yealink_label_lab' => false,
            ],
        ]);

        if (file_put_contents($lock, gmdate(DATE_ATOM) . "\n", LOCK_EX) === false) {
            throw new RuntimeException('Cannot finalize local v0.2 installation.');
        }

        chmod($lock, 0600);
    }
}
