<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160005 implements Migration
{
    public function id(): string
    {
        return '202612160005_create_unit_direct_sip_targets';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE v2_unit_direct_sip_targets (
                unit_id BIGINT UNSIGNED NOT NULL,
                position TINYINT UNSIGNED NOT NULL,
                destination_uri VARCHAR(330) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (unit_id, position),
                UNIQUE KEY v2_unit_sip_uri_unique (unit_id, destination_uri),
                CONSTRAINT v2_unit_sip_unit_fk FOREIGN KEY (unit_id)
                    REFERENCES units (id) ON DELETE RESTRICT,
                CONSTRAINT v2_unit_sip_position_check CHECK (position BETWEEN 1 AND 4)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
