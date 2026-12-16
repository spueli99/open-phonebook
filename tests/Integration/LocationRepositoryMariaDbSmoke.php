<?php

declare(strict_types=1);

use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$service = new LocationManagementService(
    new LocationRepository($database)
);

$site = $service->createSite('MariaDB location smoke');
$building = $service->createBuilding(
    $site->id,
    'Building A',
    'H-A'
);
$unit = $service->createUnit(
    $building->id,
    'Unit 01',
    'WE01'
);

if ($building->siteId !== $site->id) {
    throw new \RuntimeException(
        'Building was not assigned to the expected site.'
    );
}

if ($unit->buildingId !== $building->id) {
    throw new \RuntimeException(
        'Unit was not assigned to the expected building.'
    );
}

if (count($service->buildings($site->id)) !== 1) {
    throw new \RuntimeException(
        'Building list did not contain the created building.'
    );
}

if (count($service->units($building->id)) !== 1) {
    throw new \RuntimeException(
        'Unit list did not contain the created unit.'
    );
}

foreach ([$site->publicId, $building->publicId, $unit->publicId] as $id) {
    if (
        preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-'
            . '[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $id
        ) !== 1
    ) {
        throw new \RuntimeException(
            'Location public identifier is not UUID v4.'
        );
    }
}

echo "MariaDB location repository smoke passed.\n";
