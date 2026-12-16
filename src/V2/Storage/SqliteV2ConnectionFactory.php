<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use PDO;
use RuntimeException;

/**
 * An isolated v0.2 database. Does NOT replace the v0.1 MariaDB runtime.
 */
final class SqliteV2ConnectionFactory
{
    public static function memory(): PDO
    {
        return self::connect('sqlite::memory:');
    }

    /**
     * The operator must supply an absolute path outside the web document root.
     * Creating a new file uses mode 0600; never follow an existing symlink.
     */
    public static function file(string $path): PDO
    {
        if (
            $path === ''
            || $path[0] !== '/'
            || str_contains($path, "\0")
            || str_contains($path, '/../')
            || str_ends_with($path, '/..')
            || is_link($path)
            || is_dir($path)
        ) {
            throw new RuntimeException('Invalid SQLite file path.');
        }

        $directory = realpath(dirname($path));

        if ($directory === false || !is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('SQLite parent directory is unavailable.');
        }

        $name = basename($path);

        if ($name === '.' || $name === '..') {
            throw new RuntimeException('SQLite file name is invalid.');
        }

        $file = $directory . DIRECTORY_SEPARATOR . $name;

        if (is_link($file)) {
            throw new RuntimeException('SQLite symlink is prohibited.');
        }

        if (!file_exists($file)) {
            $handle = @fopen($file, 'x');

            if ($handle === false) {
                throw new RuntimeException('Cannot create SQLite database file.');
            }

            try {
                if (!chmod($file, 0600)) {
                    throw new RuntimeException('Cannot secure SQLite database file.');
                }
            } finally {
                fclose($handle);
            }
        }

        if (!is_file($file) || !is_writable($file)) {
            throw new RuntimeException('SQLite database file is unavailable.');
        }

        return self::connect('sqlite:' . $file);
    }

    private static function connect(string $dsn): PDO
    {
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException('pdo_sqlite PHP extension is required.');
        }

        $database = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $database->exec('PRAGMA foreign_keys = ON');
        $database->exec('PRAGMA busy_timeout = 5000');

        // Existing shared location/audit repositories use UTC_TIMESTAMP().
        $database->sqliteCreateFunction(
            'UTC_TIMESTAMP',
            static fn (): string => gmdate('Y-m-d H:i:s'),
            0
        );

        if ($dsn !== 'sqlite::memory:') {
            $mode = $database->query('PRAGMA journal_mode = WAL');

            if ($mode === false || $mode->fetchColumn() !== 'wal') {
                throw new RuntimeException('Could not enable SQLite WAL mode.');
            }
        }

        return $database;
    }

    private function __construct()
    {
    }
}
