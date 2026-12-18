<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Independent Intercom Manager schema v1, never reusing an existing application database.
 * The version marker prevents silently running newer code against older layouts.
 */
final class SqliteV2Schema
{
    public const VERSION = 1;

    public static function initialize(PDO $database): void
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('SQLite connection required.');
        }

        // A fresh Intercom Manager must never install into an old or unrelated SQLite database.
        $existing = $database->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
        );
        if ($existing === false) {
            throw new RuntimeException('Unable to inspect SQLite database.');
        }

        $tables = $existing->fetchAll(PDO::FETCH_COLUMN);
        if ($tables !== [] && !in_array('im_schema_info', $tables, true)) {
            throw new RuntimeException('Intercom Manager requires a clean SQLite database.');
        }

        $database->exec('BEGIN IMMEDIATE');

        try {
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_schema_info (
                    version INTEGER NOT NULL PRIMARY KEY CHECK (version = 1)
                )'
            );
            $stmt = $database->query('SELECT version FROM im_schema_info LIMIT 1');

            if ($stmt === false) {
                throw new RuntimeException('Cannot inspect SQLite schema version.');
            }

            $version = $stmt->fetchColumn();

            if ($version !== false && (int) $version !== self::VERSION) {
                throw new RuntimeException('Unsupported SQLite v0.2 schema version.');
            }

            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_sites (
                    id INTEGER PRIMARY KEY,
                    public_id TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_buildings (
                    id INTEGER PRIMARY KEY,
                    site_id INTEGER NOT NULL REFERENCES im_sites(id) ON DELETE RESTRICT,
                    public_id TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    code TEXT,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL,
                    UNIQUE (site_id, code)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_units (
                    id INTEGER PRIMARY KEY,
                    building_id INTEGER NOT NULL REFERENCES im_buildings(id) ON DELETE RESTRICT,
                    public_id TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    code TEXT,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL,
                    UNIQUE (building_id, code)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_device_models (
                    id TEXT PRIMARY KEY,
                    manufacturer TEXT NOT NULL,
                    model TEXT NOT NULL,
                    firmware_profile TEXT NOT NULL DEFAULT \'\',
                    created_at TEXT NOT NULL,
                    UNIQUE (manufacturer, model, firmware_profile)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_device_model_capabilities (
                    model_id TEXT NOT NULL REFERENCES im_device_models(id) ON DELETE CASCADE,
                    capability TEXT NOT NULL,
                    verification TEXT NOT NULL,
                    PRIMARY KEY (model_id, capability)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_managed_devices (
                    id TEXT PRIMARY KEY,
                    device_model_id TEXT NOT NULL REFERENCES im_device_models(id) ON DELETE RESTRICT,
                    building_id INTEGER REFERENCES im_buildings(id) ON DELETE RESTRICT,
                    unit_id INTEGER REFERENCES im_units(id) ON DELETE RESTRICT,
                    mac_address TEXT NOT NULL UNIQUE,
                    display_name TEXT NOT NULL,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    lifecycle_status TEXT NOT NULL DEFAULT \'registered\',
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )'
            );
            $database->exec(
                'CREATE INDEX IF NOT EXISTS im_device_building_idx
                    ON im_managed_devices(building_id)'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_model_enrollment_policies (
                    model_id TEXT PRIMARY KEY REFERENCES im_device_models(id) ON DELETE CASCADE,
                    auto_approve INTEGER NOT NULL DEFAULT 0 CHECK (auto_approve IN (0, 1)),
                    updated_at TEXT NOT NULL
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_unit_direct_sip_targets (
                    unit_id INTEGER NOT NULL REFERENCES im_units(id) ON DELETE RESTRICT,
                    position INTEGER NOT NULL CHECK (position BETWEEN 1 AND 4),
                    destination_uri TEXT NOT NULL,
                    updated_at TEXT NOT NULL,
                    PRIMARY KEY (unit_id, position),
                    UNIQUE (unit_id, destination_uri)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_unit_phone_targets (
                    unit_id INTEGER NOT NULL REFERENCES im_units(id) ON DELETE RESTRICT,
                    position INTEGER NOT NULL CHECK (position BETWEEN 1 AND 4),
                    phone_number TEXT NOT NULL,
                    sip_account INTEGER NOT NULL CHECK (sip_account BETWEEN 2 AND 4),
                    updated_at TEXT NOT NULL,
                    PRIMARY KEY (unit_id, position),
                    UNIQUE (unit_id, phone_number, sip_account)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_provisioning_credentials (
                    device_id TEXT PRIMARY KEY
                        REFERENCES im_managed_devices(id) ON DELETE CASCADE,
                    password_hash TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_provisioning_profiles (
                    device_id TEXT NOT NULL
                        REFERENCES im_managed_devices(id) ON DELETE CASCADE,
                    revision TEXT NOT NULL,
                    settings_json TEXT NOT NULL,
                    created_at TEXT NOT NULL,
                    PRIMARY KEY (device_id, revision)
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_provisioning_assignments (
                    device_id TEXT PRIMARY KEY,
                    revision TEXT NOT NULL,
                    FOREIGN KEY (device_id, revision)
                        REFERENCES im_provisioning_profiles(device_id, revision)
                        ON DELETE RESTRICT
                )'
            );
            $database->exec(
                'CREATE TABLE IF NOT EXISTS im_audit_events (
                    id INTEGER PRIMARY KEY,
                    event_type TEXT NOT NULL,
                    actor_user_id INTEGER,
                    target_type TEXT NOT NULL,
                    target_id INTEGER NOT NULL,
                    metadata_json TEXT NOT NULL,
                    created_at TEXT NOT NULL
                )'
            );

            if ($version === false) {
                $database->exec('INSERT INTO im_schema_info (version) VALUES (1)');
            }

            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }

            throw $exception;
        }
    }

    private function __construct()
    {
    }
}
