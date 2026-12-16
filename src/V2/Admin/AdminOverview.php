<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;

final readonly class AdminOverview
{
    /**
     * @param list<Site> $sites
     * @param list<Building> $buildings
     * @param list<Unit> $units
     * @param list<DeviceModel> $models
     * @param list<ManagedDevice> $devices
     */
    public function __construct(
        public array $sites,
        public array $buildings,
        public array $units,
        public array $models,
        public array $devices
    ) {
    }
}
