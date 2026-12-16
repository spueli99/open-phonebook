<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;

final readonly class VendorProvisioningFile
{
    public function __construct(
        public string $fileName,
        public string $vendor,
        public string $model
    ) {
        if (
            preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,127}$/D', $fileName) !== 1
            || str_contains($fileName, '..')
            || trim($vendor) === ''
            || trim($model) === ''
        ) {
            throw new InvalidArgumentException('Invalid vendor provisioning filename.');
        }
    }
}
