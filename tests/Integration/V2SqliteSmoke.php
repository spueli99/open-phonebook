<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Admin\SqliteAdminOverviewRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\SqliteDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceBatchEnrollmentService;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\PilotProbeAdapter;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;
use OpenPhonebook\V2\Provisioning\SqliteProvisioningRepository;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\SqliteUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\PhoneDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$foreignDatabase = SqliteV2ConnectionFactory::memory();
$foreignDatabase->exec('CREATE TABLE contacts (id INTEGER PRIMARY KEY)');
$rejectedForeignDatabase = false;
try {
    SqliteV2Schema::initialize($foreignDatabase);
} catch (RuntimeException) {
    $rejectedForeignDatabase = true;
}

if (!$rejectedForeignDatabase) {
    throw new RuntimeException('Intercom Manager must reject an unrelated SQLite database.');
}

$remaining = $foreignDatabase->query(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
);
if ($remaining === false || $remaining->fetchAll(PDO::FETCH_COLUMN) !== ['contacts']) {
    throw new RuntimeException('Rejected SQLite initialization must leave existing schema untouched.');
}

$database = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($database);
SqliteV2Schema::initialize($database);
$fk = $database->query('PRAGMA foreign_keys');

if ($fk === false || (int) $fk->fetchColumn() !== 1) {
    throw new RuntimeException('SQLite foreign keys must be enforced.');
}

$locationsRepo = new LocationRepository($database);
$locations = new LocationManagementService($locationsRepo);
$site = $locations->createSite('SQLite v0.2 tests');
$building = $locations->createBuilding($site->id, 'House 5', 'H05');
$unit = $locations->createUnit($building->id, 'Apartment 08', 'WE08');
$otherBuilding = $locations->createBuilding($site->id, 'House 9', 'H09');
$otherUnit = $locations->createUnit($otherBuilding->id, 'Apartment 13', 'WE13');

$catalog = new SqliteDeviceCatalogRepository($database);
$policies = new SqliteDeviceEnrollmentPolicyRepository($database);
$model = new DeviceModel(UuidV4::generate(), 'Open Phonebook Test', 'Provisioning Probe', 'fw-lab');
$catalog->addModel($model);
$catalog->setCapability($model->id, DeviceCapability::HttpProvisioning, CapabilityVerification::DeviceTested);

if ($policies->allowsAutoApproval($model->id)) {
    throw new RuntimeException('SQLite auto-approval must default to off.');
}

$policies->setAutoApproval($model->id, true, 1);
$enrollment = new TrustedDeviceEnrollmentService(
    new DeviceManagementService($catalog, $locationsRepo),
    $catalog,
    $locationsRepo,
    $policies
);
$deviceId = UuidV4::generate();
$enrolled = $enrollment->register(new ManagedDevice(
    new DeviceIdentity($deviceId, $model->manufacturer, $model->model, '02:aa:bb:cc:dd:01'),
    $model->id,
    $unit->id,
    'Test phone',
    true,
    $building->id
));

if ($enrolled->status !== DeviceLifecycleStatus::Approved) {
    throw new RuntimeException('SQLite trusted enrollment did not auto-approve.');
}

$other = $enrollment->register(new ManagedDevice(
    new DeviceIdentity(UuidV4::generate(), $model->manufacturer, $model->model, '02:aa:bb:cc:dd:02'),
    $model->id,
    $otherUnit->id,
    'Phone in second house',
    true,
    $otherBuilding->id
));

if ($other->status !== DeviceLifecycleStatus::Approved) {
    throw new RuntimeException('Global model approval must span both buildings.');
}

$plans = new SqliteUnitCallTargetRepository($database);
$plans->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:we08@10.30.8.20'),
    new DirectSipDestination('sip:we08@10.30.8.21'),
], [
    new PhoneDestination('015123456789', 2),
]), 1);
$plan = (new DeviceCallPlanResolver(
    $catalog,
    $locationsRepo,
    $plans,
    new DirectSipTelephonyAdapter()
))->resolve($deviceId);

if ($plan === null || count($plan->destinationUris) !== 2) {
    throw new RuntimeException('SQLite unit call plan could not be resolved.');
}

$storedTargets = $plans->findForUnit($unit->id);
if (
    $storedTargets === null
    || count($storedTargets->phoneDestinations) !== 1
    || $storedTargets->phoneDestinations[0]->toTwoNPeer() !== '015123456789/S2'
) {
    throw new RuntimeException('External apartment number was not persisted in SQLite.');
}

$provisioning = new SqliteProvisioningRepository($database);
$credentials = new DeviceCredentialService($provisioning, $catalog);
$issued = $credentials->issue($deviceId);
$provisioning->publishProfile(new ProvisioningProfile($deviceId, 'rev-01', ['display_name' => 'First']));
$provisioning->publishProfile(new ProvisioningProfile($deviceId, 'rev-02', ['display_name' => 'Second']));

if ($provisioning->currentProfile($deviceId)?->revision !== 'rev-02') {
    throw new RuntimeException('SQLite current profile revision is incorrect.');
}

$delivery = new ProvisioningDeliveryService(
    $credentials,
    $catalog,
    $provisioning,
    new ProvisioningTransportPolicy(true),
    [new PilotProbeAdapter()]
);

if (
    $delivery->fetch($deviceId, $issued->password, 'http://localhost/v2/provision/')->content
    !== "open-phonebook-v2-probe=rev-02\n"
) {
    throw new RuntimeException('SQLite authenticated probe delivery failed.');
}

$batch = new TrustedDeviceBatchEnrollmentService($database, $catalog, $locationsRepo, $enrollment);
$result = $batch->register(
    $building->id,
    $model->id,
    "WE08;02:aa:bb:cc:dd:03;Station 3\nWE08;02:aa:bb:cc:dd:04;Station 4",
    1
);

if ($result->registered !== 2 || $result->approved !== 2) {
    throw new RuntimeException('SQLite batch auto-approval failed.');
}

$count = $database->prepare('SELECT COUNT(*) FROM im_devices');
$count->execute();
$before = (int) $count->fetchColumn();
$failed = false;

try {
    $batch->register(
        $building->id,
        $model->id,
        "WE08;02:aa:bb:cc:dd:05;Will rollback\nWE08;02:aa:bb:cc:dd:03;Duplicate",
        1
    );
} catch (PDOException) {
    $failed = true;
}

$count->execute();

if (!$failed || (int) $count->fetchColumn() !== $before) {
    throw new RuntimeException('SQLite batch rollback failed.');
}

$overview = (new SqliteAdminOverviewRepository($database))->load();

if (
    count($overview->sites) !== 1
    || count($overview->buildings) !== 2
    || count($overview->devices) !== 4
) {
    throw new RuntimeException('SQLite administrative overview failed.');
}

$rotated = $credentials->issue($deviceId);

if (
    $credentials->authenticate($deviceId, $issued->password)
    || !$credentials->authenticate($deviceId, $rotated->password)
) {
    throw new RuntimeException('SQLite credential rotation failed.');
}

(new DeviceManagementService($catalog, $locationsRepo))
    ->transition($deviceId, DeviceLifecycleStatus::Suspended);

if (
    $credentials->authenticate($deviceId, $rotated->password)
    || (new DeviceCallPlanResolver(
        $catalog,
        $locationsRepo,
        $plans,
        new DirectSipTelephonyAdapter()
    ))->resolve($deviceId) !== null
) {
    throw new RuntimeException('SQLite suspended devices must fail closed.');
}

$credentials->revoke($deviceId);

if ($provisioning->credentialHash($deviceId) !== null) {
    throw new RuntimeException('SQLite credential revocation failed.');
}

echo "SQLite isolated v0.2 integration smoke passed.\n";
