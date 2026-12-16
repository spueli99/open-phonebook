<?php

declare(strict_types=1);

namespace OpenPhonebook\Locations;

final readonly class Unit
{
    public function __construct(
        public int $id,
        public int $buildingId,
        public string $publicId,
        public string $name,
        public ?string $code,
        public bool $isActive,
    ) {
    }
}
