<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use PDO;
use RuntimeException;

/**
 * An isolated SQLite-only authentication scope for the local v0.2 appliance.
 * Legacy v0.1 users and their MySQL sessions are intentionally not imported.
 */
final class SqliteV2AdminSchema
{
    public static function initialize(PDO $database): void
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('SQLite admin schema requires SQLite.');
        }

        $database->exec(
            'CREATE TABLE IF NOT EXISTS v2_local_admins (
                id INTEGER PRIMARY KEY,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                session_epoch INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS v2_device_request_failures (
                ip_hash TEXT PRIMARY KEY,
                attempts INTEGER NOT NULL DEFAULT 0,
                first_attempt_at INTEGER NOT NULL,
                locked_until INTEGER NOT NULL DEFAULT 0
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS v2_admin_login_failures (
                ip_hash TEXT PRIMARY KEY,
                attempts INTEGER NOT NULL DEFAULT 0,
                first_attempt_at INTEGER NOT NULL,
                locked_until INTEGER NOT NULL DEFAULT 0
            )'
        );
    }

    private function __construct()
    {
    }
}
