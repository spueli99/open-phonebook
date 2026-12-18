<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use OpenPhonebook\V2\Persistence\ImAuditEventRepository as AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Stores validated, non-secret desired call destinations only.
 *
 * No SIP traffic, password material, or device configuration is produced here.
 */
final class MariaDbUnitCallTargetRepository implements UnitCallTargetRepositoryInterface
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
            'SELECT destination_uri FROM im_unit_direct_sip_targets
             WHERE unit_id = :unit_id ORDER BY position ASC'
        );
        $statement->execute(['unit_id' => $unitId]);
        $destinations = [];

        while (($uri = $statement->fetchColumn()) !== false) {
            $destinations[] = new DirectSipDestination((string) $uri);
        }

        $phonesStatement = $this->database->prepare(
            'SELECT phone_number, sip_account FROM im_unit_phone_targets
             WHERE unit_id = :unit_id ORDER BY position ASC'
        );
        $phonesStatement->execute(['unit_id' => $unitId]);
        $phones = [];

        while (($row = $phonesStatement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $phones[] = new PhoneDestination((string) $row['phone_number'], (int) $row['sip_account']);
        }

        return $destinations === [] && $phones === []
            ? null
            : new UnitCallTargets($unitId, $destinations, $phones);
    }

    /**
     * Atomically replaces a unit's entire ordered call plan.
     * Foreign keys reject units that do not exist; callers must enforce authorization.
     */
    public function save(UnitCallTargets $targets, ?int $actorUserId = null): void
    {
        $this->database->beginTransaction();

        try {
            // Lock the parent unit so concurrent writers serialize, even for an empty plan.
            $unit = $this->database->prepare('SELECT id FROM im_units WHERE id = :id FOR UPDATE');
            $unit->execute(['id' => $targets->unitId]);

            if ($unit->fetchColumn() === false) {
                throw new \InvalidArgumentException('Unknown unit ID.');
            }

            $delete = $this->database->prepare(
                'DELETE FROM im_unit_direct_sip_targets WHERE unit_id = :unit_id'
            );
            $delete->execute(['unit_id' => $targets->unitId]);

            $insert = $this->database->prepare(
                'INSERT INTO im_unit_direct_sip_targets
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

            $deletePhones = $this->database->prepare(
                'DELETE FROM im_unit_phone_targets WHERE unit_id = :unit_id'
            );
            $deletePhones->execute(['unit_id' => $targets->unitId]);

            $insertPhone = $this->database->prepare(
                'INSERT INTO im_unit_phone_targets
                    (unit_id, position, phone_number, sip_account, updated_at)
                 VALUES (:unit_id, :position, :phone_number, :sip_account, UTC_TIMESTAMP())'
            );

            foreach ($targets->phoneDestinations as $index => $phone) {
                $insertPhone->execute([
                    'unit_id' => $targets->unitId,
                    'position' => $index + 1,
                    'phone_number' => $phone->number,
                    'sip_account' => $phone->sipAccount,
                ]);
            }

            if ($actorUserId !== null) {
                (new AuditEventRepository($this->database))->record(
                    AuditEventType::UnitCallPlanSaved,
                    $actorUserId,
                    AuditTargetType::Unit,
                    $targets->unitId,
                    ['destination_count' => count($targets->destinations) + count($targets->phoneDestinations)]
                );
            }

            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function clearForUnit(int $unitId, ?int $actorUserId = null): void
    {
        if ($unitId < 1) {
            throw new \InvalidArgumentException('Invalid unit ID.');
        }

        $this->database->beginTransaction();

        try {
            $unit = $this->database->prepare('SELECT id FROM im_units WHERE id = :id FOR UPDATE');
            $unit->execute(['id' => $unitId]);

            if ($unit->fetchColumn() === false) {
                throw new \InvalidArgumentException('Unknown unit ID.');
            }

            $statement = $this->database->prepare(
                'DELETE FROM im_unit_direct_sip_targets WHERE unit_id = :unit_id'
            );
            $statement->execute(['unit_id' => $unitId]);

            $deletePhones = $this->database->prepare(
                'DELETE FROM im_unit_phone_targets WHERE unit_id = :unit_id'
            );
            $deletePhones->execute(['unit_id' => $unitId]);

            if ($actorUserId !== null) {
                (new AuditEventRepository($this->database))->record(
                    AuditEventType::UnitCallPlanCleared,
                    $actorUserId,
                    AuditTargetType::Unit,
                    $unitId
                );
            }

            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
