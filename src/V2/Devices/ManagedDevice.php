<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;

final readonly class ManagedDevice
{
    public function __construct(
        public DeviceIdentity $identity,
        public string $deviceModelId,
        public ?int $unitId,
        public string $displayName,
        public bool $isActive = true
    ) {
        if (
            trim($deviceModelId) === '' || trim($displayName) === ''
            || mb_strlen($displayName) > 160 || ($unitId !== null && $unitId < 1)
        ) {
            throw new InvalidArgumentException('Invalid managed device assignment.');
        }
    }
}
