<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use RuntimeException;

final readonly class DeviceManagementService
{
    public function __construct(
        private DeviceCatalogRepositoryInterface $catalog,
        private LocationRepositoryInterface $locations
    ) {
    }

    public function register(ManagedDevice $device): void
    {
        if ($device->status !== DeviceLifecycleStatus::Registered) {
            throw new InvalidArgumentException('New devices must start as registered.');
        }

        $model = $this->catalog->findModel($device->deviceModelId);

        if ($model === null || $model->manufacturer !== $device->identity->manufacturer
            || $model->model !== $device->identity->model
        ) {
            throw new InvalidArgumentException('Device identity does not match the catalog model.');
        }

        $this->validateLocation($device);
        $this->catalog->addDevice($device);
    }

    public function transition(string $deviceId, DeviceLifecycleStatus $next): ManagedDevice
    {
        $current = $this->catalog->findDevice($deviceId);

        if ($current === null) {
            throw new RuntimeException('Managed device not found.');
        }

        if (!$current->status->canTransitionTo($next)) {
            throw new InvalidArgumentException('Invalid device lifecycle transition.');
        }

        if ($next === DeviceLifecycleStatus::Approved) {
            $this->validateLocation($current);
        }

        if (!$this->catalog->changeDeviceStatus($deviceId, $current->status, $next)) {
            throw new RuntimeException('Device lifecycle changed concurrently.');
        }

        $updated = $this->catalog->findDevice($deviceId);

        if ($updated === null) {
            throw new RuntimeException('Updated managed device not found.');
        }

        return $updated;
    }

    private function validateLocation(ManagedDevice $device): void
    {
        if ($device->buildingId === null && $device->unitId === null) {
            throw new InvalidArgumentException('A device must belong to a building or unit.');
        }

        $buildingId = $device->buildingId;

        if ($device->unitId !== null) {
            $unit = $this->locations->findUnit($device->unitId);

            if ($unit === null || !$unit->isActive) {
                throw new InvalidArgumentException('Unit not found or inactive.');
            }

            if ($buildingId !== null && $buildingId !== $unit->buildingId) {
                throw new InvalidArgumentException('Unit belongs to a different building.');
            }

            $buildingId = $unit->buildingId;
        }

        if ($buildingId === null) {
            throw new InvalidArgumentException('Device building cannot be resolved.');
        }

        $building = $this->locations->findBuilding($buildingId);

        if ($building === null || !$building->isActive) {
            throw new InvalidArgumentException('Building not found or inactive.');
        }

        $site = $this->locations->findSite($building->siteId);

        if ($site === null || !$site->isActive) {
            throw new InvalidArgumentException('Site not found or inactive.');
        }
    }
}
