<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

/**
 * Non-authorizing offline inspection metadata, not a provisioning approval.
 */
final readonly class VendorFixtureInspection
{
    public function __construct(
        public string $manufacturer,
        public string $model,
        public string $firmware,
        public string $sha256,
        public int $byteCount
    ) {
    }
}
