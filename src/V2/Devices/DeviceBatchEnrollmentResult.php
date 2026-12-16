<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

final readonly class DeviceBatchEnrollmentResult
{
    public function __construct(
        public int $registered,
        public int $approved
    ) {
    }
}
