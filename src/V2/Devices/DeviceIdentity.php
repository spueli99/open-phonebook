<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;

final readonly class DeviceIdentity
{
    public string $macAddress;

    public function __construct(
        public string $deviceId,
        public string $manufacturer,
        public string $model,
        string $macAddress
    ) {
        if ($deviceId === '' || $manufacturer === '' || $model === '') {
            throw new InvalidArgumentException('Device identity fields must not be empty.');
        }

        $normalized = strtolower(str_replace([':', '-'], '', $macAddress));

        if (preg_match('/^[0-9a-f]{12}$/D', $normalized) !== 1) {
            throw new InvalidArgumentException('MAC address must contain exactly 12 hexadecimal digits.');
        }

        $this->macAddress = implode(':', str_split($normalized, 2));
    }
}
