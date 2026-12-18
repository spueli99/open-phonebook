<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;
use OpenPhonebook\V2\Persistence\ImAuditEventRepository as AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use PDO;
use RuntimeException;
use Throwable;

/**
 * One explicit policy per exact model and firmware profile, across the appliance.
 */
final readonly class SqliteDeviceEnrollmentPolicyRepository implements DeviceEnrollmentPolicyRepositoryInterface
{
    public function __construct(private PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('Device enrollment policies require SQLite.');
        }
    }

    public function allowsAutoApproval(string $modelId): bool
    {
        if ($modelId === '') {
            return false;
        }

        $statement = $this->database->prepare(
            'SELECT auto_approve FROM im_model_enrollment_policies
             WHERE model_id = :model_id'
        );
        $statement->execute(['model_id' => $modelId]);
        $enabled = $statement->fetchColumn();

        return $enabled === 1 || $enabled === '1';
    }

    public function setAutoApproval(
        string $modelId,
        bool $enabled,
        int $actorUserId
    ): void {
        if ($modelId === '' || $actorUserId < 1) {
            throw new InvalidArgumentException('Invalid model enrollment policy.');
        }

        $this->database->exec('BEGIN IMMEDIATE');

        try {
            $statement = $this->database->prepare(
                'INSERT INTO im_model_enrollment_policies
                    (model_id, auto_approve, updated_at)
                 VALUES (:model_id, :auto_approve, UTC_TIMESTAMP())
                 ON CONFLICT(model_id) DO UPDATE SET
                    auto_approve = excluded.auto_approve, updated_at = UTC_TIMESTAMP()'
            );
            $statement->execute([
                'model_id' => $modelId,
                'auto_approve' => (int) $enabled,
            ]);

            // AuditTargetType::System / id 1 is the global policy scope, not a building.
            (new AuditEventRepository($this->database))->record(
                AuditEventType::DeviceEnrollmentPolicyChanged,
                $actorUserId,
                AuditTargetType::System,
                1,
                ['model_id' => $modelId, 'enabled' => $enabled]
            );
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
