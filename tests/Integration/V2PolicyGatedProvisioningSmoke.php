<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\DeviceRequestLimiter;
use OpenPhonebook\V2\Provisioning\PilotProbeAdapter;
use OpenPhonebook\V2\Provisioning\PolicyGatedProvisioningService;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\SqliteV2AdminSchema;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$db = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($db);
SqliteV2AdminSchema::initialize($db);
$repository = new LocalV2RepositoryFactory($db);
$locations = new LocationRepository($db);
$management = new LocationManagementService($locations);
$site = $management->createSite('WEG');
$building = $management->createBuilding($site->id, 'House 13', 'H13');
$unit = $management->createUnit($building->id, 'Apartment 19', 'WE19');
$model = new DeviceModel(UuidV4::generate(), 'Open Phonebook Test', 'Provisioning Probe', 'bench-1');
$catalog = $repository->catalog();
$catalog->addModel($model);
$catalog->setCapability(
    $model->id,
    DeviceCapability::HttpProvisioning,
    CapabilityVerification::DeviceTested
);
$id = UuidV4::generate();
$device = new ManagedDevice(
    new DeviceIdentity($id, $model->manufacturer, $model->model, '02:aa:bb:cc:ef:19'),
    $model->id,
    $unit->id,
    'Test 19',
    true,
    $building->id
);
$deviceManagement = new DeviceManagementService($catalog, $locations);
$deviceManagement->register($device);
$deviceManagement->transition($id, DeviceLifecycleStatus::Approved);
$credentials = new DeviceCredentialService($repository->provisioning(), $catalog);
$issued = $credentials->issue($id);
$repository->provisioning()->publishProfile(new ProvisioningProfile(
    $id,
    'revision-1',
    ['display_name' => 'Test 19']
));
$fetcher = new PolicyGatedProvisioningService(
    $catalog,
    $repository->policies(),
    new ProvisioningDeliveryService(
        $credentials,
        $catalog,
        $repository->provisioning(),
        new ProvisioningTransportPolicy(true),
        [new PilotProbeAdapter()]
    )
);

$denies = static function (callable $attempt): void {
    try {
        $attempt();
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('Unexpectedly allowed provisioning request.');
};

$http = 'http://localhost/provision/';
$https = 'https://localhost/provision/';
$unknownId = UuidV4::generate();
$denies(static fn () => $fetcher->fetch($unknownId, $issued->password, $http));

if ($catalog->findDevice($unknownId) !== null) {
    throw new RuntimeException('An unknown device was unexpectedly registered.');
}

$denies(static fn () => $fetcher->fetch($id, $issued->password, $http));
$repository->policies()->setAutoApproval($model->id, true, 1);
$denies(static fn () => $fetcher->fetch($id, $issued->password, $https));
$denies(static fn () => $fetcher->fetch($id, 'wrong-password', $http));

if (
    $fetcher->fetch($id, $issued->password, $http)->content
    !== "open-phonebook-v2-probe=revision-1\n"
) {
    throw new RuntimeException('Verified model fetch did not deliver the expected profile.');
}

$repository->policies()->setAutoApproval($model->id, false, 1);
$denies(static fn () => $fetcher->fetch($id, $issued->password, $http));
$repository->policies()->setAutoApproval($model->id, true, 1);

$limiter = new DeviceRequestLimiter($db, str_repeat('K', 32));

for ($i = 0; $i < 5; $i++) {
    $limiter->fail('198.51.100.15');
}

if (
    !$limiter->isBlocked('198.51.100.15')
    || $limiter->isBlocked('198.51.100.16')
) {
    throw new RuntimeException('Per-IP provisioning brute-force limit failed.');
}

$limiter->clear('198.51.100.15');

if ($limiter->isBlocked('198.51.100.15')) {
    throw new RuntimeException('Provisioning limiter recovery failed.');
}

$deviceManagement->transition($id, DeviceLifecycleStatus::Suspended);
$denies(static fn () => $fetcher->fetch($id, $issued->password, $http));

echo "SQLite policy-gated device provisioning and rate limiting passed.\n";
