<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan;

/**
 * OFFLINE-ONLY lab candidate for SIP-T54W direct-IP speed dial keys.
 *
 * Vendor syntax is documented, but functionality without SIP registration
 * still requires testing on the exact hardware/firmware. Never register
 * this renderer as a device-facing provisioning adapter.
 */
final class YealinkT54wDirectSipLabRenderer
{
    public function render(
        ResolvedDeviceCallPlan $plan,
        string $firmwareProfile,
        string $displayName
    ): ProvisioningArtifact {
        if (
            $plan->device->manufacturer !== 'Yealink'
            || $plan->device->model !== 'SIP-T54W'
            || preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $firmwareProfile) !== 1
            || preg_match('/^[A-Za-z0-9 ._()-]{1,48}$/D', $displayName) !== 1
        ) {
            throw new InvalidArgumentException('Unsupported T54W offline lab fixture.');
        }

        // Official Yealink DSS: linekey.X.type=13 is Speed Dial;
        // linekey.X.value specifies the target. An accepted SIP URI must
        // still be confirmed on the exact firmware and with no PBX.
        $config = "#!version:1.0.0.1\n"
            . 'account.1.label = ' . $displayName . "\n"
            . 'account.1.display_name = ' . $displayName . "\n";

        foreach ($plan->destinationUris as $index => $uri) {
            $number = $index + 1;
            $config .= 'linekey.' . $number . '.type = 13' . "\n"
                . 'linekey.' . $number . '.value = ' . $uri . "\n"
                . 'linekey.' . $number . '.label = Ziel ' . $number . "\n";
        }

        return new ProvisioningArtifact(
            $config,
            'text/plain; charset=utf-8',
            $plan->fingerprint
        );
    }
}
