<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use OpenPhonebook\Audit\AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use PDO;
use RuntimeException;
use Throwable;

final readonly class MariaDbDeviceEnrollmentPolicyRepository implements DeviceEnrollmentPolicyRepositoryInterface
{
    public function __construct(private PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('Device enrollment policies require MariaDB/MySQL.');
        }
    }

    public function allowsAutoApproval(int $buildingId, string $modelId): bool
    {
        if ($buildingId < 1 || $modelId === '') {
            return false;
        }

        $statement = $this->database->prepare(
            'SELECT auto_approve FROM v2_device_enrollment_policies
             WHERE building_id = :building_id AND model_id = :model_id'
        );
        $statement->execute(['building_id' => $buildingId, 'model_id' => $modelId]);

        $enabled = $statement->fetchColumn();

        return $enabled === 1 || $enabled === '1';
    }

    public function setAutoApproval(
        int $buildingId,
        string $modelId,
        bool $enabled,
        int $actorUserId
    ): void {
        if ($buildingId < 1 || $modelId === '' || $actorUserId < 1) {
            throw new \InvalidArgumentException('Invalid enrollment policy identifiers.');
        }

        $this->database->beginTransaction();

        try {
            $statement = $this->database->prepare(
                'INSERT INTO v2_device_enrollment_policies
                    (building_id, model_id, auto_approve, updated_at)
                 VALUES (:building_id, :model_id, :auto_approve, UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE
                    auto_approve = VALUES(auto_approve), updated_at = UTC_TIMESTAMP()'
            );
            $statement->execute([
                'building_id' => $buildingId,
                'model_id' => $modelId,
                'auto_approve' => (int) $enabled,
            ]);

            (new AuditEventRepository($this->database))->record(
                AuditEventType::DeviceEnrollmentPolicyChanged,
                $actorUserId,
                AuditTargetType::Building,
                $buildingId,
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
