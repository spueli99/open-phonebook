<?php

declare(strict_types=1);

namespace OpenPhonebook\Locations;

final readonly class Building
{
    public function __construct(
        public int $id,
        public int $siteId,
        public string $publicId,
        public string $name,
        public ?string $code,
        public bool $isActive,
    ) {
    }
}
