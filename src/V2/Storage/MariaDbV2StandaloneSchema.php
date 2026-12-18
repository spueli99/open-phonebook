<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Fresh Intercom Manager schema v1. Never invokes the legacy migration registry.
 */
final class MariaDbV2StandaloneSchema
{
    public const VERSION = 1;

    public static function initialize(PDO $database): void
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('MariaDB is required.');
        }

        $tables = [
            'CREATE TABLE IF NOT EXISTS im_local_schema_info (
                version INT NOT NULL PRIMARY KEY
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_sites (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(36) NOT NULL UNIQUE,
                name VARCHAR(160) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_buildings (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                site_id BIGINT UNSIGNED NOT NULL,
                public_id CHAR(36) NOT NULL UNIQUE,
                name VARCHAR(160) NOT NULL,
                code VARCHAR(64) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY im_buildings_site_code (site_id, code),
                FOREIGN KEY (site_id) REFERENCES im_sites(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_units (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                building_id BIGINT UNSIGNED NOT NULL,
                public_id CHAR(36) NOT NULL UNIQUE,
                name VARCHAR(160) NOT NULL,
                code VARCHAR(64) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY im_units_building_code (building_id, code),
                FOREIGN KEY (building_id) REFERENCES im_buildings(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_device_models (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                manufacturer VARCHAR(80) NOT NULL,
                model VARCHAR(100) NOT NULL,
                firmware_profile VARCHAR(80) NOT NULL DEFAULT \'\',
                created_at DATETIME NOT NULL,
                UNIQUE KEY model_profile_unique (manufacturer, model, firmware_profile)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_device_model_capabilities (
                model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                capability VARCHAR(64) NOT NULL,
                verification VARCHAR(32) NOT NULL,
                PRIMARY KEY (model_id, capability),
                FOREIGN KEY (model_id) REFERENCES im_device_models(id) ON DELETE CASCADE
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_managed_devices (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                device_model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                building_id BIGINT UNSIGNED NOT NULL,
                unit_id BIGINT UNSIGNED NULL,
                mac_address CHAR(17) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
                display_name VARCHAR(160) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                lifecycle_status VARCHAR(24) NOT NULL DEFAULT \'registered\',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX im_unit_idx (unit_id),
                FOREIGN KEY (device_model_id) REFERENCES im_device_models(id),
                FOREIGN KEY (building_id) REFERENCES im_buildings(id),
                FOREIGN KEY (unit_id) REFERENCES im_units(id)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_model_enrollment_policies (
                model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                auto_approve TINYINT(1) NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (model_id) REFERENCES im_device_models(id) ON DELETE CASCADE
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_unit_direct_sip_targets (
                unit_id BIGINT UNSIGNED NOT NULL,
                position TINYINT UNSIGNED NOT NULL,
                destination_uri VARCHAR(330) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (unit_id, position),
                UNIQUE KEY unit_uri_unique (unit_id, destination_uri),
                FOREIGN KEY (unit_id) REFERENCES im_units(id),
                CONSTRAINT sip_position_range CHECK (position BETWEEN 1 AND 4)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_unit_phone_targets (
                unit_id BIGINT UNSIGNED NOT NULL,
                position TINYINT UNSIGNED NOT NULL,
                phone_number VARCHAR(21) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                sip_account TINYINT UNSIGNED NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (unit_id, position),
                UNIQUE KEY unit_phone_unique (unit_id, phone_number, sip_account),
                FOREIGN KEY (unit_id) REFERENCES im_units(id),
                CONSTRAINT phone_position_range CHECK (position BETWEEN 1 AND 4),
                CONSTRAINT phone_account_range CHECK (sip_account BETWEEN 2 AND 4)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_provisioning_credentials (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                password_hash VARCHAR(255) NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (device_id) REFERENCES im_managed_devices(id) ON DELETE CASCADE
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_provisioning_profiles (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                revision VARCHAR(100) NOT NULL,
                settings_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (device_id, revision),
                FOREIGN KEY (device_id) REFERENCES im_managed_devices(id) ON DELETE CASCADE
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_provisioning_assignments (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                revision VARCHAR(100) NOT NULL,
                FOREIGN KEY (device_id, revision)
                    REFERENCES im_provisioning_profiles(device_id, revision)
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_audit_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                event_type VARCHAR(100) NOT NULL,
                actor_user_id BIGINT UNSIGNED NULL,
                target_type VARCHAR(50) NOT NULL,
                target_id BIGINT UNSIGNED NOT NULL,
                metadata_json TEXT NOT NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_local_admins (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(64) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                session_epoch INT NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB',
            'CREATE TABLE IF NOT EXISTS im_admin_login_failures (
                ip_hash CHAR(64) NOT NULL PRIMARY KEY,
                attempts INT NOT NULL DEFAULT 0,
                first_attempt_at BIGINT NOT NULL,
                locked_until BIGINT NOT NULL DEFAULT 0
            ) ENGINE=InnoDB',
        ];

        $marker = $database->query("SHOW TABLES LIKE 'im_local_schema_info'");

        if ($marker === false) {
            throw new RuntimeException('Cannot inspect standalone database schema.');
        }

        // Never install into a populated legacy or unrelated schema.
        if ($marker->fetchColumn() === false) {
            $count = $database->query('SHOW TABLES');

            if ($count === false || $count->fetchColumn() !== false) {
                throw new RuntimeException('A fresh empty MariaDB database is required.');
            }
        }

        foreach ($tables as $sql) {
            $database->exec($sql);
        }

        $current = $database->query('SELECT version FROM im_local_schema_info LIMIT 1');

        if ($current === false) {
            throw new RuntimeException('Cannot read standalone schema version.');
        }

        $version = $current->fetchColumn();

        if ($version === false) {
            $database->exec('INSERT INTO im_local_schema_info (version) VALUES (1)');
        } elseif ((int) $version !== self::VERSION) {
            throw new RuntimeException('Unsupported standalone MariaDB schema version.');
        }
    }

    private function __construct()
    {
    }
}
