<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use RuntimeException;

final readonly class ProvisioningDeliveryService
{
    /**
     * @param list<VendorProvisioningAdapterInterface> $adapters
     */
    public function __construct(
        private DeviceCredentialService $credentials,
        private DeviceCatalogRepositoryInterface $devices,
        private ProvisioningRepositoryInterface $provisioning,
        private ProvisioningTransportPolicy $transportPolicy,
        private array $adapters
    ) {
    }

    /**
     * Fails closed for unknown devices, invalid credentials, missing profiles
     * and unsupported vendor/firmware. Callers must normalize failures into
     * indistinguishable HTTP responses and rate-limit authentication attempts.
     */
    public function fetch(
        string $deviceId,
        string $secret,
        string $serverUrl
    ): ProvisioningArtifact {
        if (!$this->credentials->authenticate($deviceId, $secret)) {
            throw new RuntimeException('Provisioning not authorized.');
        }

        $device = $this->devices->findDevice($deviceId);
        $profile = $this->provisioning->currentProfile($deviceId);

        if ($device === null || $profile === null) {
            throw new RuntimeException('Provisioning not authorized.');
        }

        $request = new ProvisioningRequest($deviceId, $profile->revision, $serverUrl);

        if (!$this->transportPolicy->permits($request->transport)) {
            throw new RuntimeException('Provisioning transport is disabled.');
        }

        foreach ($this->adapters as $adapter) {
            if ($adapter->supports($device->identity)) {
                return $adapter->render($device->identity, $request, $profile->settings);
            }
        }

        throw new RuntimeException('No verified provisioning adapter for this model.');
    }
}
