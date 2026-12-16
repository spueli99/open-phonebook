<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceEnrollmentPolicyRepositoryInterface;
use RuntimeException;

/**
 * Global model release is checked on EVERY download, not only at registration.
 * Revoking a grant immediately stops further device provisioning requests.
 */
final readonly class PolicyGatedProvisioningService
{
    public function __construct(
        private DeviceCatalogRepositoryInterface $catalog,
        private DeviceEnrollmentPolicyRepositoryInterface $policies,
        private ProvisioningDeliveryService $delivery
    ) {
    }

    public function fetch(string $deviceId, string $secret, string $serverUrl): ProvisioningArtifact
    {
        $device = $this->catalog->findDevice($deviceId);
        $model = $device === null ? null : $this->catalog->findModel($device->deviceModelId);
        $request = new ProvisioningRequest($deviceId, 'policy-check', $serverUrl);

        if (
            $device === null || $model === null || $model->firmwareProfile === ''
            || $model->manufacturer !== $device->identity->manufacturer
            || $model->model !== $device->identity->model
            || !$this->policies->allowsAutoApproval($model->id)
        ) {
            throw new RuntimeException('Provisioning not authorized.');
        }

        $capability = $request->transport === Transport::Https
            ? DeviceCapability::HttpsProvisioning : DeviceCapability::HttpProvisioning;
        $capabilities = $this->catalog->capabilities($model->id);

        if (
            ($capabilities[$capability->value] ?? null)
            !== CapabilityVerification::DeviceTested
        ) {
            throw new RuntimeException('Provisioning not authorized.');
        }

        return $this->delivery->fetch($deviceId, $secret, $serverUrl);
    }
}
