<?php

declare(strict_types=1);

namespace OpenPhonebook\Database\Migrations;

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\Migration;
use PDO;
use RuntimeException;

final class Version202612160002 implements Migration
{
    public function id(): string
    {
        return '202612160002_add_device_identity_location';
    }

    public function up(PDO $database): void
    {
        $database->exec(
            'ALTER TABLE devices
                ADD public_id CHAR(36) CHARACTER SET ascii
                    COLLATE ascii_bin NULL AFTER id,
                ADD unit_id BIGINT UNSIGNED NULL AFTER owner_user_id'
        );

        $statement = $database->query(
            'SELECT id
             FROM devices
             WHERE public_id IS NULL
             ORDER BY id ASC'
        );

        if ($statement === false) {
            throw new RuntimeException(
                'Existing devices could not be enumerated.'
            );
        }

        $update = $database->prepare(
            'UPDATE devices
             SET public_id = :public_id
             WHERE id = :id
               AND public_id IS NULL'
        );

        while (($deviceId = $statement->fetchColumn()) !== false) {
            $update->execute([
                'public_id' => UuidV4::generate(),
                'id' => (int) $deviceId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Existing device identity could not be backfilled.'
                );
            }
        }

        $database->exec(
            'ALTER TABLE devices
                MODIFY public_id CHAR(36) CHARACTER SET ascii
                    COLLATE ascii_bin NOT NULL,
                ADD UNIQUE KEY devices_public_id_unique (public_id),
                ADD INDEX devices_unit_idx (unit_id),
                ADD CONSTRAINT devices_unit_fk
                    FOREIGN KEY (unit_id)
                    REFERENCES units (id)
                    ON DELETE SET NULL'
        );
    }
}
