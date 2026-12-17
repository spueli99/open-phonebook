<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612180001 implements Migration
{
    public function id(): string
    {
        return '202612180001_create_unit_external_phone_targets';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE v2_unit_phone_targets (
                unit_id BIGINT UNSIGNED NOT NULL,
                position TINYINT UNSIGNED NOT NULL,
                phone_number VARCHAR(21) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                sip_account TINYINT UNSIGNED NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (unit_id, position),
                UNIQUE KEY v2_unit_phone_unique (unit_id, phone_number, sip_account),
                CONSTRAINT v2_unit_phone_unit_fk FOREIGN KEY (unit_id)
                    REFERENCES units (id) ON DELETE RESTRICT,
                CONSTRAINT v2_unit_phone_position_check CHECK (position BETWEEN 1 AND 4),
                CONSTRAINT v2_unit_phone_account_check CHECK (sip_account BETWEEN 2 AND 4)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
