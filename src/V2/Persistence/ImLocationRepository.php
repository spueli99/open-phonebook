<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Persistence;

use OpenPhonebook\Locations\{Building, LocationRepositoryInterface, Site, Unit};

use PDO;
use RuntimeException;

final class ImLocationRepository implements LocationRepositoryInterface
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function allSites(): array
    {
        $statement = $this->database->query(
            'SELECT id, public_id, name, is_active
             FROM im_sites
             ORDER BY name ASC, id ASC'
        );

        if ($statement === false) {
            throw new RuntimeException('Site query failed.');
        }

        $im_sites = [];

        while (($row = $statement->fetch()) !== false) {
            $im_sites[] = $this->hydrateSite($this->row($row));
        }

        return $im_sites;
    }

    public function findSite(int $siteId): ?Site
    {
        $statement = $this->database->prepare(
            'SELECT id, public_id, name, is_active
             FROM im_sites
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $siteId]);
        $row = $statement->fetch();

        return $row === false
            ? null
            : $this->hydrateSite($this->row($row));
    }

    public function buildingsForSite(int $siteId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, site_id, public_id, name, code, is_active
             FROM im_buildings
             WHERE site_id = :site_id
             ORDER BY name ASC, id ASC'
        );
        $statement->execute(['site_id' => $siteId]);

        $im_buildings = [];

        while (($row = $statement->fetch()) !== false) {
            $im_buildings[] = $this->hydrateBuilding($this->row($row));
        }

        return $im_buildings;
    }

    public function findBuilding(int $buildingId): ?Building
    {
        $statement = $this->database->prepare(
            'SELECT id, site_id, public_id, name, code, is_active
             FROM im_buildings
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $buildingId]);
        $row = $statement->fetch();

        return $row === false
            ? null
            : $this->hydrateBuilding($this->row($row));
    }

    public function unitsForBuilding(int $buildingId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, building_id, public_id, name, code, is_active
             FROM im_units
             WHERE building_id = :building_id
             ORDER BY name ASC, id ASC'
        );
        $statement->execute(['building_id' => $buildingId]);

        $im_units = [];

        while (($row = $statement->fetch()) !== false) {
            $im_units[] = $this->hydrateUnit($this->row($row));
        }

        return $im_units;
    }

    public function findUnit(int $unitId): ?Unit
    {
        $statement = $this->database->prepare(
            'SELECT id, building_id, public_id, name, code, is_active
             FROM im_units
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $unitId]);
        $row = $statement->fetch();

        return $row === false
            ? null
            : $this->hydrateUnit($this->row($row));
    }

    public function createSite(string $publicId, string $name): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO im_sites (
                public_id,
                name,
                is_active,
                created_at,
                updated_at
             ) VALUES (
                :public_id,
                :name,
                1,
                UTC_TIMESTAMP(),
                UTC_TIMESTAMP()
             )'
        );
        $statement->execute([
            'public_id' => $publicId,
            'name' => $name,
        ]);

        return (int) $this->database->lastInsertId();
    }

    public function createBuilding(
        int $siteId,
        string $publicId,
        string $name,
        ?string $code
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO im_buildings (
                site_id,
                public_id,
                name,
                code,
                is_active,
                created_at,
                updated_at
             ) VALUES (
                :site_id,
                :public_id,
                :name,
                :code,
                1,
                UTC_TIMESTAMP(),
                UTC_TIMESTAMP()
             )'
        );
        $statement->execute([
            'site_id' => $siteId,
            'public_id' => $publicId,
            'name' => $name,
            'code' => $code,
        ]);

        return (int) $this->database->lastInsertId();
    }

    public function createUnit(
        int $buildingId,
        string $publicId,
        string $name,
        ?string $code
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO im_units (
                building_id,
                public_id,
                name,
                code,
                is_active,
                created_at,
                updated_at
             ) VALUES (
                :building_id,
                :public_id,
                :name,
                :code,
                1,
                UTC_TIMESTAMP(),
                UTC_TIMESTAMP()
             )'
        );
        $statement->execute([
            'building_id' => $buildingId,
            'public_id' => $publicId,
            'name' => $name,
            'code' => $code,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * @param mixed $row
     *
     * @return array<string, mixed>
     */
    private function row(mixed $row): array
    {
        if (!is_array($row)) {
            throw new RuntimeException(
                'Unexpected location query result.'
            );
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateSite(array $row): Site
    {
        return new Site(
            (int) $row['id'],
            (string) $row['public_id'],
            (string) $row['name'],
            (bool) $row['is_active'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateBuilding(array $row): Building
    {
        return new Building(
            (int) $row['id'],
            (int) $row['site_id'],
            (string) $row['public_id'],
            (string) $row['name'],
            $row['code'] === null ? null : (string) $row['code'],
            (bool) $row['is_active'],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateUnit(array $row): Unit
    {
        return new Unit(
            (int) $row['id'],
            (int) $row['building_id'],
            (string) $row['public_id'],
            (string) $row['name'],
            $row['code'] === null ? null : (string) $row['code'],
            (bool) $row['is_active'],
        );
    }
}
