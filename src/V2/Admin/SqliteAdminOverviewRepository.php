<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use PDO;
use RuntimeException;

final readonly class SqliteAdminOverviewRepository implements AdminOverviewRepositoryInterface
{
    public function __construct(private PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('SQLite is required for the v0.2 admin overview.');
        }
    }

    public function load(): AdminOverview
    {
        $locations = new LocationRepository($this->database);
        $catalog = new SqliteDeviceCatalogRepository($this->database);
        $sites = $locations->allSites();
        $buildings = [];
        $units = [];

        foreach ($sites as $site) {
            foreach ($locations->buildingsForSite($site->id) as $building) {
                $buildings[] = $building;

                foreach ($locations->unitsForBuilding($building->id) as $unit) {
                    $units[] = $unit;
                }
            }
        }

        return new AdminOverview(
            $sites,
            $buildings,
            $units,
            $catalog->allModels(),
            $catalog->allDevices()
        );
    }
}
