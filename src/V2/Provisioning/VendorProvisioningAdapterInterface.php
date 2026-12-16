<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceIdentity;

interface VendorProvisioningAdapterInterface
{
    public function supports(DeviceIdentity $device): bool;

    /**
     * Input must be a validated, device-scoped configuration, never request parameters.
     *
     * @param array<string, bool|int|string> $settings
     */
    public function render(
        DeviceIdentity $device,
        ProvisioningRequest $request,
        array $settings
    ): ProvisioningArtifact;
}
