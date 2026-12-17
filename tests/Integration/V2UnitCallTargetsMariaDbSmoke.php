<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\PhoneDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$locations = new LocationManagementService(new LocationRepository($database));
$site = $locations->createSite('Call-plan smoke');
$building = $locations->createBuilding($site->id, 'Building', 'SIP');
$unit = $locations->createUnit($building->id, 'Unit', 'SIP-01');
$repository = new MariaDbUnitCallTargetRepository($database);

if ($repository->findForUnit($unit->id) !== null) {
    throw new RuntimeException('Fresh unit must have no call plan.');
}

$repository->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:indoor1@10.30.8.20:5060'),
    new DirectSipDestination('sip:indoor2@10.30.8.21'),
], [
    new PhoneDestination('015123456789', 2),
]));
$stored = $repository->findForUnit($unit->id);

if (
    $stored === null || count($stored->destinations) !== 2
    || $stored->destinations[0]->uri !== 'sip:indoor1@10.30.8.20:5060'
    || $stored->destinations[1]->uri !== 'sip:indoor2@10.30.8.21'
    || count($stored->phoneDestinations) !== 1
    || $stored->phoneDestinations[0]->toTwoNPeer() !== '015123456789/S2'
) {
    throw new RuntimeException('Ordered call plan read-back failed.');
}

$repository->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:replacement@10.30.8.22'),
]));
$replaced = $repository->findForUnit($unit->id);
if (
    $replaced === null || count($replaced->destinations) !== 1
    || $replaced->destinations[0]->uri !== 'sip:replacement@10.30.8.22'
    || $replaced->phoneDestinations !== []
) {
    throw new RuntimeException('Atomic replacement failed.');
}

$rejected = false;
try {
    $repository->save(new UnitCallTargets(999999999, [
        new DirectSipDestination('sip:test@host.local'),
    ]));
} catch (InvalidArgumentException $exception) {
    $rejected = true;
}

if (!$rejected || $repository->findForUnit($unit->id) === null) {
    throw new RuntimeException('Unknown unit was accepted or existing plan was lost.');
}

$repository->clearForUnit($unit->id);
if ($repository->findForUnit($unit->id) !== null) {
    throw new RuntimeException('Call plan clearing failed.');
}


$createUser = $database->prepare(
    'INSERT INTO users (email, display_name, password_hash, role, created_at, updated_at)
     VALUES (:email, :display_name, :password_hash, :role, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
);
$createUser->execute([
    'email' => 'sip-smoke-' . bin2hex(random_bytes(8)) . '@example.invalid',
    'display_name' => 'SIP smoke administrator',
    'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    'role' => 'system_admin',
]);
$actorId = (int) $database->lastInsertId();
$repository->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:audited@10.30.8.23'),
]), $actorId);

$events = $database->prepare(
    'SELECT event_type, actor_user_id, metadata_json FROM audit_events
     WHERE target_type = :target_type AND target_id = :target_id ORDER BY id DESC'
);
$events->execute(['target_type' => 'unit', 'target_id' => $unit->id]);
$event = $events->fetch(PDO::FETCH_ASSOC);
if (
    $event === false
    || $event['event_type'] !== 'unit.call_plan_saved'
    || (int) $event['actor_user_id'] !== $actorId
    || $event['metadata_json'] !== '{"destination_count":1}'
) {
    throw new RuntimeException('Audited SIP update was not recorded correctly.');
}

$auditFailureRejected = false;
try {
    $repository->save(new UnitCallTargets($unit->id, [
        new DirectSipDestination('sip:shouldrollback@10.30.8.24'),
    ]), 999999999);
} catch (PDOException $exception) {
    $auditFailureRejected = $exception->getCode() === '23000';
}
$stillStored = $repository->findForUnit($unit->id);
if (
    !$auditFailureRejected || $stillStored === null
    || $stillStored->destinations[0]->uri !== 'sip:audited@10.30.8.23'
) {
    throw new RuntimeException('Failed audit did not roll back SIP change.');
}

$repository->clearForUnit($unit->id, $actorId);
$events->execute(['target_type' => 'unit', 'target_id' => $unit->id]);
$event = $events->fetch(PDO::FETCH_ASSOC);
if (
    $event === false || $event['event_type'] !== 'unit.call_plan_cleared'
    || $repository->findForUnit($unit->id) !== null
) {
    throw new RuntimeException('Audited SIP clear failed.');
}


$locationsRepository = new LocationRepository($database);
$catalog = new MariaDbDeviceCatalogRepository($database);
$model = new DeviceModel(UuidV4::generate(), 'Fanvil', 'i56A');
$catalog->addModel($model);
$deviceId = UuidV4::generate();
$device = new ManagedDevice(
    new DeviceIdentity(
        $deviceId,
        'Fanvil',
        'i56A',
        '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
    ),
    $model->id,
    $unit->id,
    'Call-target integration phone',
    true,
    $building->id
);
$management = new DeviceManagementService($catalog, $locationsRepository);
$management->register($device);
$repository->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:resolved@10.30.8.25'),
]));
$resolver = new DeviceCallPlanResolver(
    $catalog,
    $locationsRepository,
    $repository,
    new DirectSipTelephonyAdapter()
);

if ($resolver->resolve($deviceId) !== null) {
    throw new RuntimeException('Unapproved device unexpectedly received a plan.');
}

$management->transition($deviceId, DeviceLifecycleStatus::Approved);
$approvedResolver = new DeviceCallPlanResolver(
    $catalog,
    $locationsRepository,
    $repository,
    new DirectSipTelephonyAdapter()
);
$resolved = $approvedResolver->resolve($deviceId);

if (
    $resolved === null
    || $resolved->unitId !== $unit->id
    || $resolved->destinationUris !== ['sip:resolved@10.30.8.25']
) {
    throw new RuntimeException('Approved device call plan resolution failed.');
}

$management->transition($deviceId, DeviceLifecycleStatus::Suspended);
$suspendedResolver = new DeviceCallPlanResolver(
    $catalog,
    $locationsRepository,
    $repository,
    new DirectSipTelephonyAdapter()
);

if ($suspendedResolver->resolve($deviceId) !== null) {
    throw new RuntimeException('Suspended device unexpectedly received a plan.');
}

echo "MariaDB v2 unit direct SIP call targets smoke passed.\n";
