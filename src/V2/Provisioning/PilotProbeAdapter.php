<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceIdentity;

final class PilotProbeAdapter implements VendorProvisioningAdapterInterface
{
    public function supports(DeviceIdentity $device): bool
    {
        return $device->manufacturer === 'Open Phonebook Test'
            && $device->model === 'Provisioning Probe';
    }

    public function render(
        DeviceIdentity $device,
        ProvisioningRequest $request,
        array $settings
    ): ProvisioningArtifact {
        return new ProvisioningArtifact(
            'open-phonebook-v2-probe=' . $request->profileRevision . "\n",
            'text/plain; charset=utf-8',
            $request->profileRevision
        );
    }
}
