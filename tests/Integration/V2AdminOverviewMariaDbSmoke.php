<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$locations = new LocationManagementService(new LocationRepository($database));
$site = $locations->createSite('Admin overview test');
$building = $locations->createBuilding($site->id, 'Building A', 'A');
$unit = $locations->createUnit($building->id, 'Apartment A1', 'A1');

$catalog = new MariaDbDeviceCatalogRepository($database);
$management = new DeviceManagementService($catalog, new LocationRepository($database));
$model = new DeviceModel(UuidV4::generate(), 'Yealink', 'SIP-T54W', 'lab');
$catalog->addModel($model);

$id = UuidV4::generate();
$mac = sprintf('02:44:55:%02x:%02x:%02x', random_int(0, 255), random_int(0, 255), random_int(0, 255));
$management->register(new ManagedDevice(
    new DeviceIdentity($id, 'Yealink', 'SIP-T54W', $mac),
    $model->id,
    $unit->id,
    'Admin overview station',
    true,
    $building->id
));
$management->transition($id, DeviceLifecycleStatus::Approved);

$overview = (new MariaDbAdminOverviewRepository($database))->load();

$foundSite = false;
$foundUnit = false;
$foundModel = false;
$foundDevice = false;

foreach ($overview->sites as $item) {
    $foundSite = $foundSite || $item->id === $site->id;
}

foreach ($overview->units as $item) {
    $foundUnit = $foundUnit || $item->id === $unit->id;
}

foreach ($overview->models as $item) {
    $foundModel = $foundModel || $item->id === $model->id;
}

foreach ($overview->devices as $item) {
    $foundDevice = $foundDevice
        || ($item->identity->deviceId === $id
            && $item->status === DeviceLifecycleStatus::Approved
            && $item->buildingId === $building->id
            && $item->unitId === $unit->id);
}

if (!$foundSite || !$foundUnit || !$foundModel || !$foundDevice) {
    throw new RuntimeException('Admin overview omitted linked inventory records.');
}

echo "MariaDB v0.2 admin overview smoke passed.\n";
