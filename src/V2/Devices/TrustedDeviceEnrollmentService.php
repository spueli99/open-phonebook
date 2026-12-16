<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use RuntimeException;

/**
 * For an authenticated administrator registering known MAC inventory only.
 * Never call this service with unauthenticated device-supplied identity.
 */
final readonly class TrustedDeviceEnrollmentService
{
    public function __construct(
        private DeviceManagementService $management,
        private DeviceCatalogRepositoryInterface $catalog,
        private LocationRepositoryInterface $locations,
        private DeviceEnrollmentPolicyRepositoryInterface $policies
    ) {
    }

    public function register(ManagedDevice $device): ManagedDevice
    {
        $this->management->register($device);

        if (!$this->eligibleForAutoApproval($device)) {
            return $device;
        }

        return $this->management->transition(
            $device->identity->deviceId,
            DeviceLifecycleStatus::Approved
        );
    }

    private function eligibleForAutoApproval(ManagedDevice $device): bool
    {
        if (
            !$device->isActive
            || $device->buildingId === null
            || !$this->policies->allowsAutoApproval($device->buildingId, $device->deviceModelId)
        ) {
            return false;
        }

        $model = $this->catalog->findModel($device->deviceModelId);

        if (
            $model === null
            || $model->firmwareProfile === ''
            || $model->manufacturer !== $device->identity->manufacturer
            || $model->model !== $device->identity->model
        ) {
            return false;
        }

        $capabilities = $this->catalog->capabilities($model->id);

        if (
            ($capabilities[DeviceCapability::HttpProvisioning->value] ?? null)
                !== CapabilityVerification::DeviceTested
            && ($capabilities[DeviceCapability::HttpsProvisioning->value] ?? null)
                !== CapabilityVerification::DeviceTested
        ) {
            return false;
        }

        if ($device->unitId !== null) {
            $unit = $this->locations->findUnit($device->unitId);

            if ($unit === null || !$unit->isActive || $unit->buildingId !== $device->buildingId) {
                throw new InvalidArgumentException('Device unit assignment is inconsistent.');
            }
        }

        return true;
    }
}
