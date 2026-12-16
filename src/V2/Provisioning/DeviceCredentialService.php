<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use RuntimeException;

final readonly class DeviceCredentialService
{
    public function __construct(
        private ProvisioningRepositoryInterface $provisioning,
        private DeviceCatalogRepositoryInterface $devices
    ) {
    }

    /**
     * Returns a password exactly once. The caller must display it only to an authorized admin.
     */
    public function issue(string $deviceId): IssuedDeviceCredential
    {
        $device = $this->devices->findDevice($deviceId);

        if (
            $device === null || !$device->isActive
            || $device->status !== DeviceLifecycleStatus::Approved
        ) {
            throw new RuntimeException('Only approved, active devices can receive credentials.');
        }

        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $hash = password_hash($secret, PASSWORD_DEFAULT);
        $this->provisioning->replaceDeviceCredential($deviceId, $hash);

        return new IssuedDeviceCredential($deviceId, $secret);
    }

    public function revoke(string $deviceId): void
    {
        $this->provisioning->revokeDeviceCredential($deviceId);
    }

    /**
     * @phpstan-impure
     */
    public function authenticate(string $deviceId, string $secret): bool
    {
        $hash = $this->provisioning->credentialHash($deviceId);
        $device = $this->devices->findDevice($deviceId);

        if (
            $device === null || !$device->isActive
            || $device->status !== DeviceLifecycleStatus::Approved
            || $hash === null || $secret === ''
        ) {
            return false;
        }

        return password_verify($secret, $hash);
    }
}
