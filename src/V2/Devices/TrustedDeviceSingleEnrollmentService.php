<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;
use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Audit\AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Explicit administrator enrollment of a single device at a house or apartment.
 * Devices never self-register based on an untrusted MAC claim.
 */
final readonly class TrustedDeviceSingleEnrollmentService
{
    public function __construct(
        private PDO $database,
        private DeviceCatalogRepositoryInterface $catalog,
        private LocationRepositoryInterface $locations,
        private TrustedDeviceEnrollmentService $enrollment
    ) {
        if (!in_array($database->getAttribute(PDO::ATTR_DRIVER_NAME), ['mysql', 'sqlite'], true)) {
            throw new RuntimeException('An SQLite or MariaDB connection is required.');
        }
    }

    public function register(
        int $buildingId,
        ?int $unitId,
        string $modelId,
        string $macAddress,
        string $displayName,
        int $actorUserId
    ): ManagedDevice {
        if ($buildingId < 1 || ($unitId !== null && $unitId < 1) || $actorUserId < 1) {
            throw new InvalidArgumentException('Invalid device assignment.');
        }

        $model = $this->catalog->findModel($modelId);

        if ($model === null) {
            throw new InvalidArgumentException('Unknown device model.');
        }

        $building = $this->locations->findBuilding($buildingId);
        $site = $building === null ? null : $this->locations->findSite($building->siteId);

        if ($building === null || !$building->isActive || $site === null || !$site->isActive) {
            throw new InvalidArgumentException('Building or site is not active.');
        }

        if ($unitId !== null) {
            $unit = $this->locations->findUnit($unitId);

            if ($unit === null || !$unit->isActive || $unit->buildingId !== $buildingId) {
                throw new InvalidArgumentException('Apartment does not belong to selected building.');
            }
        }

        $device = new ManagedDevice(
            new DeviceIdentity(
                UuidV4::generate(),
                $model->manufacturer,
                $model->model,
                $macAddress
            ),
            $model->id,
            $unitId,
            $displayName,
            true,
            $buildingId
        );

        if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->database->exec('BEGIN IMMEDIATE');
        } else {
            $this->database->beginTransaction();
        }

        try {
            $registered = $this->enrollment->register($device);
            (new AuditEventRepository($this->database))->record(
                AuditEventType::DeviceEnrolled,
                $actorUserId,
                $unitId === null ? AuditTargetType::Building : AuditTargetType::Unit,
                $unitId ?? $buildingId,
                [
                    'model_id' => $model->id,
                    'device_id' => $registered->identity->deviceId,
                    'approved' => $registered->status === DeviceLifecycleStatus::Approved,
                ]
            );
            $this->database->commit();

            return $registered;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
