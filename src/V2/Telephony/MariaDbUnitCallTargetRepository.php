<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Stores validated, non-secret desired call destinations only.
 *
 * No SIP traffic, password material, or device configuration is produced here.
 */
final class MariaDbUnitCallTargetRepository
{
    public function __construct(private readonly PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('This repository requires MariaDB/MySQL.');
        }
    }

    public function findForUnit(int $unitId): ?UnitCallTargets
    {
        if ($unitId < 1) {
            throw new \InvalidArgumentException('Invalid unit ID.');
        }

        $statement = $this->database->prepare(
            'SELECT destination_uri FROM v2_unit_direct_sip_targets
             WHERE unit_id = :unit_id ORDER BY position ASC'
        );
        $statement->execute(['unit_id' => $unitId]);
        $destinations = [];

        while (($uri = $statement->fetchColumn()) !== false) {
            $destinations[] = new DirectSipDestination((string) $uri);
        }

        return $destinations === [] ? null : new UnitCallTargets($unitId, $destinations);
    }

    /**
     * Atomically replaces a unit's entire ordered call plan.
     * Foreign keys reject units that do not exist; callers must enforce authorization.
     */
    public function save(UnitCallTargets $targets): void
    {
        $this->database->beginTransaction();

        try {
            // Lock the parent unit so concurrent writers serialize, even for an empty plan.
            $unit = $this->database->prepare('SELECT id FROM units WHERE id = :id FOR UPDATE');
            $unit->execute(['id' => $targets->unitId]);

            if ($unit->fetchColumn() === false) {
                throw new \InvalidArgumentException('Unknown unit ID.');
            }

            $delete = $this->database->prepare(
                'DELETE FROM v2_unit_direct_sip_targets WHERE unit_id = :unit_id'
            );
            $delete->execute(['unit_id' => $targets->unitId]);

            $insert = $this->database->prepare(
                'INSERT INTO v2_unit_direct_sip_targets
                    (unit_id, position, destination_uri, updated_at)
                 VALUES (:unit_id, :position, :destination_uri, UTC_TIMESTAMP())'
            );

            foreach ($targets->destinations as $index => $destination) {
                $insert->execute([
                    'unit_id' => $targets->unitId,
                    'position' => $index + 1,
                    'destination_uri' => $destination->uri,
                ]);
            }

            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function clearForUnit(int $unitId): void
    {
        if ($unitId < 1) {
            throw new \InvalidArgumentException('Invalid unit ID.');
        }

        $statement = $this->database->prepare(
            'DELETE FROM v2_unit_direct_sip_targets WHERE unit_id = :unit_id'
        );
        $statement->execute(['unit_id' => $unitId]);
    }
}
