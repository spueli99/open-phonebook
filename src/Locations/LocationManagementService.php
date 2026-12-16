<?php

declare(strict_types=1);

namespace OpenPhonebook\Locations;

use OpenPhonebook\Application\UuidV4;
use RuntimeException;

final class LocationManagementService
{
    public function __construct(
        private readonly LocationRepositoryInterface $locations
    ) {
    }

    /**
     * @return list<Site>
     */
    public function sites(): array
    {
        return $this->locations->allSites();
    }

    /**
     * @return list<Building>
     */
    public function buildings(int $siteId): array
    {
        $this->requireSite($siteId);

        return $this->locations->buildingsForSite($siteId);
    }

    /**
     * @return list<Unit>
     */
    public function units(int $buildingId): array
    {
        $this->requireBuilding($buildingId);

        return $this->locations->unitsForBuilding($buildingId);
    }

    public function createSite(string $name): Site
    {
        $name = $this->name($name);
        $siteId = $this->locations->createSite(
            UuidV4::generate(),
            $name
        );

        return $this->requireSite($siteId);
    }

    public function createBuilding(
        int $siteId,
        string $name,
        ?string $code
    ): Building {
        $site = $this->requireSite($siteId);

        if (!$site->isActive) {
            throw new RuntimeException('Site is inactive.');
        }

        $name = $this->name($name);
        $code = $this->code($code);

        $buildingId = $this->locations->createBuilding(
            $siteId,
            UuidV4::generate(),
            $name,
            $code
        );

        return $this->requireBuilding($buildingId);
    }

    public function createUnit(
        int $buildingId,
        string $name,
        ?string $code
    ): Unit {
        $building = $this->requireBuilding($buildingId);

        if (!$building->isActive) {
            throw new RuntimeException('Building is inactive.');
        }

        $name = $this->name($name);
        $code = $this->code($code);

        $unitId = $this->locations->createUnit(
            $buildingId,
            UuidV4::generate(),
            $name,
            $code
        );

        $unit = $this->locations->findUnit($unitId);

        if ($unit === null) {
            throw new RuntimeException(
                'Created unit could not be loaded.'
            );
        }

        return $unit;
    }

    private function requireSite(int $siteId): Site
    {
        $site = $this->locations->findSite($siteId);

        if ($site === null) {
            throw new RuntimeException('Site not found.');
        }

        return $site;
    }

    private function requireBuilding(int $buildingId): Building
    {
        $building = $this->locations->findBuilding($buildingId);

        if ($building === null) {
            throw new RuntimeException('Building not found.');
        }

        return $building;
    }

    private function name(string $value): string
    {
        $value = trim($value);

        if (
            $value === ''
            || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value) > 160
            || $this->hasControlCharacters($value)
        ) {
            throw new RuntimeException('Invalid location name.');
        }

        return $value;
    }

    private function code(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (
            !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value) > 64
            || $this->hasControlCharacters($value)
        ) {
            throw new RuntimeException('Invalid location code.');
        }

        return $value;
    }

    private function hasControlCharacters(string $value): bool
    {
        return preg_match('/[\x00-\x1F\x7F]/u', $value) === 1;
    }
}
