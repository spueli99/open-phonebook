<?php

declare(strict_types=1);

namespace OpenPhonebook\Locations;

interface LocationRepositoryInterface
{
    /**
     * @return list<Site>
     */
    public function allSites(): array;

    public function findSite(int $siteId): ?Site;

    /**
     * @return list<Building>
     */
    public function buildingsForSite(int $siteId): array;

    public function findBuilding(int $buildingId): ?Building;

    /**
     * @return list<Unit>
     */
    public function unitsForBuilding(int $buildingId): array;

    public function findUnit(int $unitId): ?Unit;

    public function createSite(string $publicId, string $name): int;

    public function createBuilding(
        int $siteId,
        string $publicId,
        string $name,
        ?string $code
    ): int;

    public function createUnit(
        int $buildingId,
        string $publicId,
        string $name,
        ?string $code
    ): int;
}
