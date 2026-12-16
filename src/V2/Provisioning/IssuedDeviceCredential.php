<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

final readonly class IssuedDeviceCredential
{
    public function __construct(
        public string $username,
        public string $password
    ) {
    }
}
