<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;
use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\V2\Persistence\ImAuditEventRepository as AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Administrator-only, all-or-nothing batch inventory enrollment.
 *
 * Not callable from provisioning requests or untrusted device discovery.
 */
final readonly class TrustedDeviceBatchEnrollmentService
{
    public function __construct(
        private PDO $database,
        private DeviceCatalogRepositoryInterface $catalog,
        private LocationRepositoryInterface $locations,
        private TrustedDeviceEnrollmentService $enrollment
    ) {
        if (!in_array($database->getAttribute(PDO::ATTR_DRIVER_NAME), ['mysql', 'sqlite'], true)) {
            throw new RuntimeException('MariaDB or SQLite is required for atomic batch enrollment.');
        }
    }

    public function register(
        int $buildingId,
        string $modelId,
        string $text,
        int $actorUserId
    ): DeviceBatchEnrollmentResult {
        if ($buildingId < 1 || $modelId === '' || $actorUserId < 1) {
            throw new InvalidArgumentException('Invalid batch scope.');
        }

        $entries = DeviceBatchInput::parse($text);
        $model = $this->catalog->findModel($modelId);
        $building = $this->locations->findBuilding($buildingId);
        $site = $building === null ? null : $this->locations->findSite($building->siteId);

        if (
            $model === null || $building === null || !$building->isActive
            || $site === null || !$site->isActive
        ) {
            throw new InvalidArgumentException('Inactive or unknown batch scope.');
        }

        $units = [];

        foreach ($this->locations->unitsForBuilding($buildingId) as $unit) {
            if ($unit->isActive && $unit->code !== null) {
                if (isset($units[$unit->code])) {
                    throw new InvalidArgumentException('Duplicate unit codes in building.');
                }

                $units[$unit->code] = $unit->id;
            }
        }

        $devices = [];

        foreach ($entries as $entry) {
            $code = $entry['unit_code'];
            $unitId = $code === '-' ? null : ($units[$code] ?? null);

            if ($code !== '-' && $unitId === null) {
                throw new InvalidArgumentException('Unknown or inactive unit in batch.');
            }

            $devices[] = new ManagedDevice(
                new DeviceIdentity(
                    UuidV4::generate(),
                    $model->manufacturer,
                    $model->model,
                    $entry['mac_address']
                ),
                $model->id,
                $unitId,
                $entry['display_name'],
                true,
                $buildingId
            );
        }

        if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->database->exec('BEGIN IMMEDIATE');
        } else {
            $this->database->beginTransaction();
        }

        try {
            $approved = 0;

            foreach ($devices as $device) {
                $registered = $this->enrollment->register($device);

                if ($registered->status === DeviceLifecycleStatus::Approved) {
                    $approved++;
                }
            }

            (new AuditEventRepository($this->database))->record(
                AuditEventType::DeviceBatchEnrolled,
                $actorUserId,
                AuditTargetType::Building,
                $buildingId,
                ['registered_count' => count($devices), 'approved_count' => $approved]
            );
            $this->database->commit();

            return new DeviceBatchEnrollmentResult(count($devices), $approved);
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
