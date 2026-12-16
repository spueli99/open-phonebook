<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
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

if ($policies->allowsAutoApproval($building->id, $model->id)) {
    throw new RuntimeException('Automatic enrollment must be disabled by default.');
}

$policies->setAutoApproval($building->id, $model->id, true, $actorId);

if (!$policies->allowsAutoApproval($building->id, $model->id)) {
    throw new RuntimeException('Enabled enrollment policy not persisted.');
}

$policyAudit = $database->prepare(
    'SELECT event_type, actor_user_id, metadata_json FROM audit_events
     WHERE target_type = :target_type AND target_id = :target_id
     ORDER BY id DESC LIMIT 1'
);
$policyAudit->execute(['target_type' => 'building', 'target_id' => $building->id]);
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

$policies->setAutoApproval($building->id, $model->id, false, $actorId);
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

echo "MariaDB v2 device enrollment policy smoke passed.\n";
