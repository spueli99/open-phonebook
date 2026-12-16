<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

interface ProvisioningRepositoryInterface
{
    public function replaceDeviceCredential(string $deviceId, string $passwordHash): void;

    public function credentialHash(string $deviceId): ?string;

    public function revokeDeviceCredential(string $deviceId): void;

    public function publishProfile(ProvisioningProfile $profile): void;

    public function currentProfile(string $deviceId): ?ProvisioningProfile;
}
