<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use OpenPhonebook\Setup\LocalConfigWriter;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Encrypted offline SQLite migration; no web endpoint, raw config execution
 * or automatic overwrite of a configured destination.
 */
final class LocalV2SqliteMigration
{
    private const FORMAT = 'open-phonebook-weg-sqlite-migration-v1';
    private const MAX_ARCHIVE_BYTES = 104857600;
    private const KDF_ITERATIONS = 310000;

    public static function export(string $root, string $archivePath, string $passphrase): void
    {
        self::validatePassphrase($passphrase);
        $root = self::root($root);
        self::externalPath($root, $archivePath);

        $config = LocalV2Config::load($root);

        if ($config->driver() !== 'sqlite') {
            throw new RuntimeException('This migration format supports SQLite only.');
        }

        $database = LocalV2Appliance::boot($root)->database;
        $directory = $root . '/storage/v2-private';

        if (!is_dir($directory) || is_link($directory)) {
            throw new RuntimeException('Private SQLite storage is missing.');
        }

        $snapshot = $directory . '/.migration-' . bin2hex(random_bytes(12)) . '.sqlite';

        try {
            $quoted = $database->quote($snapshot);

            if (!is_string($quoted)) {
                throw new RuntimeException('Cannot prepare SQLite snapshot.');
            }

            $database->exec('VACUUM INTO ' . $quoted);
            $bytes = file_get_contents($snapshot);

            if (!is_string($bytes) || strlen($bytes) > self::MAX_ARCHIVE_BYTES / 2) {
                throw new RuntimeException('SQLite snapshot exceeds migration limit.');
            }

            $plain = json_encode([
                'format' => self::FORMAT,
                'database' => base64_encode($bytes),
                'sha256' => hash('sha256', $bytes),
                'key' => $config->key(),
                'provisioning' => [
                    'allow_http' => $config->allowHttpProvisioning(),
                    'yealink_label_lab' => $config->allowYealinkLab(),
                ],
            ], JSON_THROW_ON_ERROR);
        } finally {
            if (is_file($snapshot)) {
                unlink($snapshot);
            }
        }

        $salt = random_bytes(16);
        $nonce = random_bytes(12);
        $key = hash_pbkdf2('sha256', $passphrase, $salt, self::KDF_ITERATIONS, 32, true);
        $tag = '';
        $cipher = openssl_encrypt(
            $plain,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            self::FORMAT
        );

        if (!is_string($cipher)) {
            throw new RuntimeException('Could not encrypt migration snapshot.');
        }

        $archive = json_encode([
            'format' => self::FORMAT,
            'salt' => base64_encode($salt),
            'nonce' => base64_encode($nonce),
            'tag' => base64_encode($tag),
            'ciphertext' => base64_encode($cipher),
        ], JSON_THROW_ON_ERROR);

        if (strlen($archive) > self::MAX_ARCHIVE_BYTES) {
            throw new RuntimeException('Encrypted migration archive exceeds limit.');
        }

        $handle = @fopen($archivePath, 'x');

        if ($handle === false) {
            throw new RuntimeException('Migration destination must be a new file.');
        }

        try {
            if (!chmod($archivePath, 0600) || fwrite($handle, $archive) !== strlen($archive)) {
                throw new RuntimeException('Cannot securely write migration archive.');
            }
        } catch (Throwable $exception) {
            fclose($handle);
            unlink($archivePath);
            throw $exception;
        }

        fclose($handle);
    }

    public static function restore(string $root, string $archivePath, string $passphrase): void
    {
        self::validatePassphrase($passphrase);
        $root = self::root($root);
        self::externalPath($root, $archivePath);

        $configPath = $root . '/config/v2-local.php';
        $lockPath = $root . '/storage/v2-local.installed';
        $directory = $root . '/storage/v2-private';
        $databasePath = $directory . '/openphonebook.sqlite';

        if (
            file_exists($configPath) || is_link($configPath)
            || file_exists($lockPath) || is_link($lockPath)
            || file_exists($databasePath) || is_link($databasePath)
            || is_link($directory)
        ) {
            throw new RuntimeException('Restore requires an empty, uninstalled destination.');
        }

        $raw = file_get_contents($archivePath, false, null, 0, self::MAX_ARCHIVE_BYTES + 1);

        if (!is_string($raw) || strlen($raw) > self::MAX_ARCHIVE_BYTES) {
            throw new RuntimeException('Invalid or oversized migration archive.');
        }

        $wrapper = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);

        if (!is_array($wrapper) || ($wrapper['format'] ?? null) !== self::FORMAT) {
            throw new RuntimeException('Unsupported migration archive format.');
        }

        $salt = self::decodeField($wrapper, 'salt', 16);
        $nonce = self::decodeField($wrapper, 'nonce', 12);
        $tag = self::decodeField($wrapper, 'tag', 16);
        $cipher = self::decodeField($wrapper, 'ciphertext');

        $key = hash_pbkdf2('sha256', $passphrase, $salt, self::KDF_ITERATIONS, 32, true);
        $plain = openssl_decrypt(
            $cipher,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            self::FORMAT
        );

        if (!is_string($plain)) {
            throw new RuntimeException('Invalid passphrase or tampered migration archive.');
        }

        $payload = json_decode($plain, true, 16, JSON_THROW_ON_ERROR);

        if (!is_array($payload) || ($payload['format'] ?? null) !== self::FORMAT) {
            throw new RuntimeException('Invalid migration payload.');
        }

        $encodedDatabase = $payload['database'] ?? null;
        $digest = $payload['sha256'] ?? null;
        $applicationKey = $payload['key'] ?? null;
        $sourceProvisioning = $payload['provisioning'] ?? null;

        if (
            !is_array($sourceProvisioning)
            || !is_bool($sourceProvisioning['allow_http'] ?? null)
            || !is_bool($sourceProvisioning['yealink_label_lab'] ?? null)
        ) {
            throw new RuntimeException('Invalid migration provisioning settings.');
        }

        if (
            !is_string($encodedDatabase) || !is_string($digest)
            || !is_string($applicationKey) || strlen($applicationKey) < 32
        ) {
            throw new RuntimeException('Migration payload is incomplete.');
        }

        $bytes = base64_decode($encodedDatabase, true);

        if (
            !is_string($bytes) || strlen($bytes) > self::MAX_ARCHIVE_BYTES / 2
            || !hash_equals(hash('sha256', $bytes), $digest)
        ) {
            throw new RuntimeException('Migration database checksum mismatch.');
        }

        if (!is_dir($directory) && !mkdir($directory, 0700)) {
            throw new RuntimeException('Cannot create private SQLite directory.');
        }

        if (!chmod($directory, 0700)) {
            throw new RuntimeException('Cannot protect private SQLite directory.');
        }

        $stage = $directory . '/.restore-' . bin2hex(random_bytes(12));
        $installed = false;

        try {
            if (
                file_put_contents($stage, $bytes, LOCK_EX) !== strlen($bytes)
                || !chmod($stage, 0600)
            ) {
                throw new RuntimeException('Cannot securely stage restored database.');
            }

            self::verifySqlite($stage);

            if (
                file_exists($databasePath)
                || !rename($stage, $databasePath)
            ) {
                throw new RuntimeException('SQLite restore destination is unavailable.');
            }

            // Preserve the reviewed transport/adapter policy from the source.
            // Model release, device approval and credentials are checked per request.
            (new LocalConfigWriter($configPath))->write([
                'driver' => 'sqlite',
                'key' => $applicationKey,
                'database' => ['path' => $databasePath],
                'provisioning' => [
                    'allow_http' => $sourceProvisioning['allow_http'],
                    'yealink_label_lab' => $sourceProvisioning['yealink_label_lab'],
                ],
            ]);

            if (
                file_put_contents($lockPath, gmdate(DATE_ATOM) . "\n", LOCK_EX) === false
                || !chmod($lockPath, 0600)
            ) {
                throw new RuntimeException('Cannot finalize restored installation.');
            }

            $installed = true;
        } finally {
            if (is_file($stage)) {
                unlink($stage);
            }

            if (!$installed) {
                if (is_file($configPath)) {
                    unlink($configPath);
                }

                if (is_file($lockPath)) {
                    unlink($lockPath);
                }

                if (is_file($databasePath)) {
                    unlink($databasePath);
                }
            }
        }
    }

    private static function verifySqlite(string $path): void
    {
        $database = new PDO('sqlite:' . $path);
        $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $integrity = $database->query('PRAGMA integrity_check');

        if ($integrity === false || $integrity->fetchColumn() !== 'ok') {
            throw new RuntimeException('Restored SQLite integrity check failed.');
        }

        $foreignKeys = $database->query('PRAGMA foreign_key_check');

        if ($foreignKeys === false || $foreignKeys->fetch() !== false) {
            throw new RuntimeException('Restored SQLite foreign key check failed.');
        }

        $version = $database->query('SELECT version FROM v2_schema_info LIMIT 1');

        if ($version === false || (int) $version->fetchColumn() !== SqliteV2Schema::VERSION) {
            throw new RuntimeException('Unsupported SQLite schema in migration.');
        }

        $admin = $database->query('SELECT count(*) FROM v2_local_admins');

        if ($admin === false || (int) $admin->fetchColumn() < 1) {
            throw new RuntimeException('Migration contains no administrator.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function decodeField(array $data, string $name, ?int $length = null): string
    {
        $value = $data[$name] ?? null;
        $decoded = is_string($value) ? base64_decode($value, true) : false;

        if (!is_string($decoded) || ($length !== null && strlen($decoded) !== $length)) {
            throw new RuntimeException('Invalid encrypted archive field.');
        }

        return $decoded;
    }

    private static function root(string $root): string
    {
        $resolved = realpath($root);

        if (
            $resolved === false || !is_dir($resolved . '/public')
            || !is_dir($resolved . '/config') || !is_dir($resolved . '/storage')
        ) {
            throw new RuntimeException('Invalid standalone application root.');
        }

        return $resolved;
    }

    private static function externalPath(string $root, string $path): void
    {
        $parent = realpath(dirname($path));
        $public = realpath($root . '/public');

        if (
            $path === '' || $parent === false || $public === false
            || $parent === $public || str_starts_with($parent, $public . '/')
            || is_link($path)
        ) {
            throw new RuntimeException('Migration archives must stay outside the web root.');
        }
    }

    private static function validatePassphrase(string $passphrase): void
    {
        if (strlen($passphrase) < 16) {
            throw new RuntimeException('Migration passphrase must contain at least 16 bytes.');
        }
    }

    private function __construct()
    {
    }
}
