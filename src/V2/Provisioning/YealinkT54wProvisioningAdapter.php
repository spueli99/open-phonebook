<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;

final class YealinkT54wProvisioningAdapter implements VendorProvisioningAdapterInterface
{
    public function supports(DeviceIdentity $device): bool
    {
        return $device->manufacturer === 'Yealink'
            && $device->model === 'SIP-T54W';
    }

    public function render(
        DeviceIdentity $device,
        ProvisioningRequest $request,
        array $settings
    ): ProvisioningArtifact {
        if (!$this->supports($device) || $request->deviceId !== $device->deviceId) {
            throw new InvalidArgumentException('Unsupported Yealink model.');
        }

        // Reject unreviewed account, SIP and credential parameters rather than
        // silently accepting them in a lab profile.
        if (array_keys($settings) !== ['display_name']) {
            throw new InvalidArgumentException('Only the display name is supported in this pilot.');
        }

        $label = $settings['display_name'] ?? null;

        if (
            !is_string($label)
            || preg_match('/^[a-zA-Z0-9 ._()-]{1,48}$/D', $label) !== 1
        ) {
            throw new InvalidArgumentException('A safe Yealink display name is required.');
        }

        // Documented MAC-oriented CFG syntax. No SIP account or authentication secrets.
        $config = "#!version:1.0.0.1\n"
            . 'account.1.label = ' . $label . "\n"
            . 'account.1.display_name = ' . $label . "\n";

        return new ProvisioningArtifact(
            $config,
            'text/plain; charset=utf-8',
            $request->profileRevision
        );
    }
}
