<?php

declare(strict_types=1);

namespace OpenPhonebook\Locations;

final readonly class Site
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $name,
        public bool $isActive,
    ) {
    }
}
