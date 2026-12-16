<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160007 implements Migration
{
    public function id(): string
    {
        return '202612160007_global_model_enrollment_policy';
    }

    public function up(PDO $database): void
    {
        // Do not widen old building-specific grants implicitly. Global permission
        // must be deliberately enabled once by an administrator.
        $database->exec(
            'CREATE TABLE v2_model_enrollment_policies (
                model_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
                auto_approve TINYINT(1) NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                CONSTRAINT v2_global_policy_model_fk FOREIGN KEY (model_id)
                    REFERENCES v2_device_models (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $database->exec('DROP TABLE v2_device_enrollment_policies');
    }
}
