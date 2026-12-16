<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceIdentity;

final class VendorProvisioningFilenameResolver
{
    public function forDevice(DeviceIdentity $device): ?VendorProvisioningFile
    {
        $mac = str_replace(':', '', $device->macAddress);

        return match ([$device->manufacturer, $device->model]) {
            ['2N', 'IP Verso 2.0'] => new VendorProvisioningFile(
                'verso2-' . implode('-', str_split($mac, 2)) . '.xml',
                '2N',
                'IP Verso 2.0'
            ),
            ['Fanvil', 'i56A'],
            ['Fanvil', 'i506W'],
            ['Fanvil', 'i501'] => new VendorProvisioningFile(
                $mac . '.cfg',
                'Fanvil',
                $device->model
            ),
            ['Yealink', 'SIP-T42U'] => new VendorProvisioningFile(
                $mac . '.cfg',
                'Yealink',
                'SIP-T42U'
            ),
            default => null,
        };
    }

    /**
     * An exact per-device filename match prevents cross-device access.
     */
    public function matches(DeviceIdentity $device, string $requestedFile): bool
    {
        $expected = $this->forDevice($device);

        return $expected !== null && hash_equals($expected->fileName, $requestedFile);
    }
}
