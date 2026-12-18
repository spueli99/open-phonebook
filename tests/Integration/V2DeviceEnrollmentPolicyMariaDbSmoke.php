<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceBatchEnrollmentService;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$locations = new LocationManagementService(new LocationRepository($database));
$site = $locations->createSite('Enrollment policy smoke');
$building = $locations->createBuilding($site->id, 'Policy building', 'POL');
$unit = $locations->createUnit($building->id, 'Policy unit', 'POL-01');
$catalog = new MariaDbDeviceCatalogRepository($database);
$policies = new MariaDbDeviceEnrollmentPolicyRepository($database);
$model = new DeviceModel(UuidV4::generate(), 'Fanvil', 'i56A', 'enrollment-' . bin2hex(random_bytes(6)));
$catalog->addModel($model);

$actor = $database->prepare(
    'INSERT INTO users (email, display_name, password_hash, role, created_at, updated_at)
     VALUES (:email, :display_name, :hash, :role, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
);
$actor->execute([
    'email' => 'enrollment-' . bin2hex(random_bytes(8)) . '@example.invalid',
    'display_name' => 'Enrollment test',
    'hash' => password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT),
    'role' => 'system_admin',
]);
$actorId = (int) $database->lastInsertId();

if ($policies->allowsAutoApproval($model->id)) {
    throw new RuntimeException('Automatic enrollment must be disabled by default.');
}

$policies->setAutoApproval($model->id, true, $actorId);

if (!$policies->allowsAutoApproval($model->id)) {
    throw new RuntimeException('Enabled enrollment policy not persisted.');
}

$policyAudit = $database->prepare(
    'SELECT event_type, actor_user_id, metadata_json FROM im_audit_events
     WHERE target_type = :target_type AND target_id = :target_id
     ORDER BY id DESC LIMIT 1'
);
$policyAudit->execute(['target_type' => 'system', 'target_id' => 1]);
$event = $policyAudit->fetch(PDO::FETCH_ASSOC);

if (
    $event === false
    || $event['event_type'] !== 'device.enrollment_policy_changed'
    || (int) $event['actor_user_id'] !== $actorId
) {
    throw new RuntimeException('Enrollment policy audit is missing.');
}

$locationsRepo = new LocationRepository($database);
$manager = new DeviceManagementService($catalog, $locationsRepo);
$enrollment = new TrustedDeviceEnrollmentService($manager, $catalog, $locationsRepo, $policies);

$device = new ManagedDevice(
    new DeviceIdentity(
        UuidV4::generate(),
        'Fanvil',
        'i56A',
        '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
    ),
    $model->id,
    $unit->id,
    'Unverified policy test phone',
    true,
    $building->id
);
$unverified = $enrollment->register($device);

if ($unverified->status !== DeviceLifecycleStatus::Registered) {
    throw new RuntimeException('Policy must not approve unverified provisioning capability.');
}

$catalog->setCapability(
    $model->id,
    DeviceCapability::HttpProvisioning,
    CapabilityVerification::DeviceTested
);
$verifiedDevice = new ManagedDevice(
    new DeviceIdentity(
        UuidV4::generate(),
        'Fanvil',
        'i56A',
        '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
    ),
    $model->id,
    $unit->id,
    'Verified policy test phone',
    true,
    $building->id
);
$approved = $enrollment->register($verifiedDevice);

if (
    $approved->status !== DeviceLifecycleStatus::Approved
    || $catalog->findDevice($approved->identity->deviceId)?->status
        !== DeviceLifecycleStatus::Approved
) {
    throw new RuntimeException('Trusted registration failed to auto-approve verified device.');
}

$otherBuilding = $locations->createBuilding($site->id, 'Second policy building', 'POL-B');
$otherUnit = $locations->createUnit($otherBuilding->id, 'Second policy unit', 'POL-B01');
$otherDevice = new ManagedDevice(
    new DeviceIdentity(
        UuidV4::generate(),
        'Fanvil',
        'i56A',
        '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
    ),
    $model->id,
    $otherUnit->id,
    'Device in second building',
    true,
    $otherBuilding->id
);
$otherApproval = $enrollment->register($otherDevice);

if ($otherApproval->status !== DeviceLifecycleStatus::Approved) {
    throw new RuntimeException('Global model approval did not apply to a second building.');
}

$policies->setAutoApproval($model->id, false, $actorId);
$disabledDevice = new ManagedDevice(
    new DeviceIdentity(
        UuidV4::generate(),
        'Fanvil',
        'i56A',
        '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
    ),
    $model->id,
    $unit->id,
    'Disabled policy test phone',
    true,
    $building->id
);

if ($enrollment->register($disabledDevice)->status !== DeviceLifecycleStatus::Registered) {
    throw new RuntimeException('Disabled policy unexpectedly approved a new device.');
}


$policies->setAutoApproval($model->id, true, $actorId);
$batch = new TrustedDeviceBatchEnrollmentService(
    $database,
    $catalog,
    $locationsRepo,
    $enrollment
);
$batchMac1 = '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2));
$batchMac2 = '02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2));
$batchResult = $batch->register(
    $building->id,
    $model->id,
    $unit->code . ';' . $batchMac1 . ";Phone 1\n"
        . $unit->code . ';' . $batchMac2 . ';Phone 2',
    $actorId
);

if ($batchResult->registered !== 2 || $batchResult->approved !== 2) {
    throw new RuntimeException('Trusted batch did not approve both tested devices.');
}

$batchAudit = $database->prepare(
    'SELECT event_type, metadata_json FROM im_audit_events
     WHERE target_type = :target_type AND target_id = :target_id
       AND event_type = :event_type ORDER BY id DESC LIMIT 1'
);
$batchAudit->execute([
    'target_type' => 'building',
    'target_id' => $building->id,
    'event_type' => 'device.batch_enrolled',
]);
$batchEvent = $batchAudit->fetch(PDO::FETCH_ASSOC);

if (
    $batchEvent === false
    || $batchEvent['metadata_json'] !== '{"registered_count":2,"approved_count":2}'
) {
    throw new RuntimeException('Batch enrollment audit missing or incorrect.');
}

$countStatement = $database->prepare('SELECT COUNT(*) FROM im_managed_devices');
$countStatement->execute();
$before = (int) $countStatement->fetchColumn();
$rejected = false;

try {
    $batch->register(
        $building->id,
        $model->id,
        $unit->code . ';02:' . implode(':', str_split(bin2hex(random_bytes(5)), 2))
            . ";Temporary\n"
            . $unit->code . ';' . $batchMac1 . ';Duplicate existing MAC',
        $actorId
    );
} catch (PDOException $exception) {
    $rejected = $exception->getCode() === '23000';
}

$countStatement->execute();
$after = (int) $countStatement->fetchColumn();

if (!$rejected || $after !== $before) {
    throw new RuntimeException('Failed bulk import must roll back every record.');
}

echo "MariaDB v2 device enrollment policy smoke passed.\n";
