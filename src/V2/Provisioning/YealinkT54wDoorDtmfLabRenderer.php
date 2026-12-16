<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Telephony\DirectSipDestination;

/**
 * Offline candidate for direct door calling and in-call DTMF on SIP-T54W.
 *
 * The 2N switch code must be supplied only for the assigned building.
 * Never register this laboratory renderer for unattended device delivery
 * before the exact firmware/2N combination has been tested.
 */
final class YealinkT54wDoorDtmfLabRenderer
{
    public function render(
        DeviceIdentity $device,
        string $firmware,
        string $displayName,
        string $doorSipUri,
        string $doorDtmfCode
    ): ProvisioningArtifact {
        if (
            $device->manufacturer !== 'Yealink'
            || $device->model !== 'SIP-T54W'
            || $firmware !== '96.87.0.20'
            || preg_match('/^[A-Za-z0-9 ._()-]{1,48}$/D', $displayName) !== 1
        ) {
            throw new InvalidArgumentException('Unsupported T54W offline door profile.');
        }

        // Do not accept control characters, aliases or CFG-injected lines.
        if (preg_match('/^[0-9*#]{4,16}$/D', $doorDtmfCode) !== 1) {
            throw new InvalidArgumentException('Invalid 2N DTMF code.');
        }

        $destination = new DirectSipDestination($doorSipUri);

        // A door secret must NEVER be stored in a shared model template.
        // Firmware 96.87.0.20 support still needs a real device test.
        $config = "#!version:1.0.0.1\n"
            . 'account.1.label = ' . $displayName . "\n"
            . 'account.1.display_name = ' . $displayName . "\n"
            . "account.1.dtmf.type = 1\n"
            . "linekey.1.type = 13\n"
            . 'linekey.1.value = ' . $destination->uri . "\n"
            . "linekey.1.label = Haustuer\n"
            . "linekey.2.type = 11\n"
            . 'linekey.2.value = ' . $doorDtmfCode . "\n"
            . "linekey.2.label = Tuer oeffnen\n";

        return new ProvisioningArtifact(
            $config,
            'text/plain; charset=utf-8',
            hash('sha256', $device->deviceId . "\0" . $firmware . "\0" . $config)
        );
    }
}
