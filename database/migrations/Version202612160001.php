<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160001 implements Migration
{
    public function id(): string
    {
        return '202612160001_create_locations';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE sites (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                public_id CHAR(36) CHARACTER SET ascii
                    COLLATE ascii_bin NOT NULL,
                name VARCHAR(160) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY sites_public_id_unique (public_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE buildings (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                site_id BIGINT UNSIGNED NOT NULL,
                public_id CHAR(36) CHARACTER SET ascii
                    COLLATE ascii_bin NOT NULL,
                name VARCHAR(160) NOT NULL,
                code VARCHAR(64) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY buildings_public_id_unique (public_id),
                UNIQUE KEY buildings_site_code_unique (site_id, code),
                INDEX buildings_site_idx (site_id),
                CONSTRAINT buildings_site_fk
                    FOREIGN KEY (site_id)
                    REFERENCES sites (id)
                    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_unicode_ci'
        );

        $database->exec(
            'CREATE TABLE units (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                building_id BIGINT UNSIGNED NOT NULL,
                public_id CHAR(36) CHARACTER SET ascii
                    COLLATE ascii_bin NOT NULL,
                name VARCHAR(160) NOT NULL,
                code VARCHAR(64) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY units_public_id_unique (public_id),
                UNIQUE KEY units_building_code_unique (
                    building_id,
                    code
                ),
                INDEX units_building_idx (building_id),
                CONSTRAINT units_building_fk
                    FOREIGN KEY (building_id)
                    REFERENCES buildings (id)
                    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_unicode_ci'
        );
    }
}
