<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160004 implements Migration
{
    public function id(): string
    {
        return '202612160004_v2_provisioning_core';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE v2_provisioning_credentials (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                password_hash VARCHAR(255) NOT NULL,
                updated_at DATETIME NOT NULL,
                CONSTRAINT v2_credential_device_fk FOREIGN KEY (device_id)
                    REFERENCES v2_managed_devices (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE v2_provisioning_profiles (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                revision VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                settings_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (device_id, revision),
                CONSTRAINT v2_profile_device_fk FOREIGN KEY (device_id)
                    REFERENCES v2_managed_devices (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE v2_provisioning_assignments (
                device_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                revision VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                CONSTRAINT v2_assignment_profile_fk FOREIGN KEY (device_id, revision)
                    REFERENCES v2_provisioning_profiles (device_id, revision)
                    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
