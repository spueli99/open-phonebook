<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160002 implements Migration
{
    public function id(): string
    {
        return '202612160002_create_v2_device_catalog';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE v2_device_models (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                manufacturer VARCHAR(80) NOT NULL,
                model VARCHAR(100) NOT NULL,
                firmware_profile VARCHAR(80) NOT NULL DEFAULT \'\',
                created_at DATETIME NOT NULL,
                UNIQUE KEY v2_models_key (manufacturer, model, firmware_profile)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE v2_device_model_capabilities (
                model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                capability VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                verification VARCHAR(32) NOT NULL,
                PRIMARY KEY (model_id, capability),
                CONSTRAINT v2_cap_model_fk FOREIGN KEY (model_id)
                    REFERENCES v2_device_models (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE v2_managed_devices (
                id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                device_model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                unit_id BIGINT UNSIGNED NULL,
                mac_address CHAR(17) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                display_name VARCHAR(160) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY v2_device_mac_unique (mac_address),
                INDEX v2_device_unit_idx (unit_id),
                CONSTRAINT v2_device_model_fk FOREIGN KEY (device_model_id)
                    REFERENCES v2_device_models (id) ON DELETE RESTRICT,
                CONSTRAINT v2_device_unit_fk FOREIGN KEY (unit_id)
                    REFERENCES units (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
