<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160006 implements Migration
{
    public function id(): string
    {
        return '202612160006_v2_device_enrollment_policies';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE v2_device_enrollment_policies (
                building_id BIGINT UNSIGNED NOT NULL,
                model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                auto_approve TINYINT(1) NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (building_id, model_id),
                CONSTRAINT v2_enrollment_building_fk FOREIGN KEY (building_id)
                    REFERENCES buildings (id) ON DELETE CASCADE,
                CONSTRAINT v2_enrollment_model_fk FOREIGN KEY (model_id)
                    REFERENCES v2_device_models (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
