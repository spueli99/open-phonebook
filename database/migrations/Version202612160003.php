<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Database\Migration;
use PDO;

final class Version202612160003 implements Migration
{
    public function id(): string
    {
        return '202612160003_v2_device_building_lifecycle';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'ALTER TABLE v2_managed_devices
                ADD COLUMN building_id BIGINT UNSIGNED NULL AFTER device_model_id,
                ADD COLUMN lifecycle_status VARCHAR(24) NOT NULL
                    DEFAULT \'registered\' AFTER is_active,
                ADD INDEX v2_device_building_idx (building_id),
                ADD CONSTRAINT v2_device_building_fk FOREIGN KEY (building_id)
                    REFERENCES buildings (id) ON DELETE RESTRICT'
        );

        $database->exec(
            'UPDATE v2_managed_devices d
                INNER JOIN units u ON u.id = d.unit_id
                SET d.building_id = u.building_id
                WHERE d.building_id IS NULL'
        );
    }
}
