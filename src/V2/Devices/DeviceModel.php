<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;

final readonly class DeviceModel
{
    public function __construct(
        public string $id,
        public string $manufacturer,
        public string $model,
        public string $firmwareProfile = ''
    ) {
        foreach ([$id, $manufacturer, $model] as $required) {
            if (trim($required) === '') {
                throw new InvalidArgumentException('Device model identity is required.');
            }
        }

        if (
            mb_strlen($manufacturer) > 80 || mb_strlen($model) > 100
            || mb_strlen($firmwareProfile) > 80
        ) {
            throw new InvalidArgumentException('Device model field too long.');
        }
    }
}
