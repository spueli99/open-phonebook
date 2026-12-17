<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Admin\SqliteLocalAdminView;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\SupportedDeviceModels;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\SqliteV2AdminSchema;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;

$root = getenv('WEG_PACKAGE_ROOT');

if (!is_string($root) || $root === '') {
    throw new RuntimeException('Run this smoke test against the clean standalone WEG package.');
}

require $root . '/vendor/autoload.php';

$database = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($database);
SqliteV2AdminSchema::initialize($database);
$factory = new LocalV2RepositoryFactory($database);
$catalog = $factory->catalog();
$policies = $factory->policies();
SupportedDeviceModels::seed($catalog);

if (count($catalog->allModels()) !== 5) {
    throw new RuntimeException('All five supported WEG models must be listed.');
}

foreach ($catalog->allModels() as $model) {
    if ($policies->allowsAutoApproval($model->id) || $catalog->capabilities($model->id) !== []) {
        throw new RuntimeException('New models must not have a testing/approval bypass.');
    }
}

$profile = new DeviceModel(UuidV4::generate(), 'Yealink', 'SIP-T54W', '96.87.0.20');
$catalog->addModel($profile);
$actions = new SqliteLocalAdminActions($database, str_repeat('k', 64));
$_POST = ['model_id' => $profile->id, 'mode' => 'trusted'];
$denied = false;

try {
    $actions->execute('set_policy', 1);
} catch (InvalidArgumentException) {
    $denied = true;
}

if (!$denied) {
    throw new RuntimeException('Untested firmware was released.');
}

$_POST = [
    'model_id' => $profile->id,
    'capability' => DeviceCapability::HttpProvisioning->value,
    'confirmed' => 'no',
    'evidence' => 'Firmware 96.87.0.20, laboratory HTTP download',
];

try {
    $actions->execute('verify_capability', 1);
    throw new RuntimeException('Missing explicit confirmation was accepted.');
} catch (InvalidArgumentException) {
    // Expected.
}

$_POST['confirmed'] = 'yes';
$actions->execute('verify_capability', 1);
$_POST = ['model_id' => $profile->id, 'mode' => 'trusted'];
$actions->execute('set_policy', 1);

if (!$policies->allowsAutoApproval($profile->id)) {
    throw new RuntimeException('Global WEG model grant was not persisted.');
}

$statement = $database->query(
    "SELECT metadata_json FROM audit_events WHERE event_type = 'device.capability_verified'"
);
$metadata = $statement === false ? false : $statement->fetchColumn();

if (
    !is_string($metadata) || !str_contains($metadata, 'evidence_sha256')
    || str_contains($metadata, 'laboratory HTTP download')
) {
    throw new RuntimeException('Evidence must be recorded only as a digest in the audit.');
}

$_POST = ['name' => 'WEG 13180'];
$actions->execute('create_site', 1);
$site = $factory->overview()->load()->sites[0];
$_POST = ['site_id' => (string) $site->id, 'name' => 'Haus 5', 'code' => 'H5'];
$actions->execute('create_building', 1);
$building = $factory->overview()->load()->buildings[0];
$_POST = ['building_id' => (string) $building->id, 'name' => 'Wohnung 08', 'code' => 'WE08'];
$actions->execute('create_unit', 1);
$unit = $factory->overview()->load()->units[0];
$_POST = [
    'building_id' => (string) $building->id,
    'unit_id' => (string) $unit->id,
    'model_id' => $profile->id,
    'mac_address' => '02:aa:bb:cc:dd:08',
    'display_name' => 'WE08 Telefon',
];
$firstCredentials = $actions->execute('register_device', 1);

// A station cannot silently be attached to a different building.
$_POST['building_id'] = '999';
$rejected = false;

try {
    $actions->execute('register_device', 1);
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected || count($catalog->allDevices()) !== 1) {
    throw new RuntimeException('Invalid building assignment was accepted.');
}

$deviceId = $catalog->allDevices()[0]->identity->deviceId;
$_POST = ['device_id' => $deviceId];

if (
    !str_starts_with($firstCredentials, 'Neuer Gerätezugang für ')
    || !str_contains($firstCredentials, '02:aa:bb:cc:dd:08')
    || !str_contains($firstCredentials, '02aabbccdd08.cfg')
    || !str_contains($firstCredentials, 'Einmalpasswort ')
) {
    throw new RuntimeException('Individual T54W credential issuance failed.');
}

$initialProfile = $factory->provisioning()->currentProfile($deviceId);

if (
    $initialProfile === null
    || $initialProfile->settings !== ['display_name' => 'WE08 Telefon']
) {
    throw new RuntimeException('The T54W initial profile was not published.');
}

$repeatDenied = false;

try {
    $actions->execute('issue_device_credentials', 1);
} catch (InvalidArgumentException) {
    $repeatDenied = true;
}

if (!$repeatDenied) {
    throw new RuntimeException('Existing device credentials must never be shown again.');
}

$_POST = ['device_id' => 'unknown-device'];
$unknownDenied = false;

try {
    $actions->execute('issue_device_credentials', 1);
} catch (InvalidArgumentException) {
    $unknownDenied = true;
}

if (!$unknownDenied) {
    throw new RuntimeException('Unknown device received provisioning credentials.');
}

$doorModel = null;

foreach ($catalog->allModels() as $candidateModel) {
    if ($candidateModel->manufacturer === '2N' && $candidateModel->model === 'IP Verso 2.0') {
        $doorModel = $candidateModel;
        break;
    }
}

if ($doorModel === null) {
    throw new RuntimeException('Default 2N model is missing.');
}

$_POST = [
    'building_id' => (string) $building->id,
    'unit_id' => '',
    'model_id' => $doorModel->id,
    'mac_address' => '02:aa:bb:cc:dd:13',
    'display_name' => 'Tür Haus 5',
];
$actions->execute('register_device', 1);
$_POST = [
    'building_id' => (string) $building->id,
    'door_sip_uri' => 'sip:door@10.30.30.5',
    'dtmf_code' => '726483',
];
$message = $actions->execute('configure_house_door', 1);

if (str_contains($message, '726483')) {
    throw new RuntimeException('A house door secret leaked into the admin success notice.');
}

$storedDoor = (new BuildingDoorProfileRepository(
    $database,
    str_repeat('k', 64)
))->forBuilding($building->id);

if ($storedDoor === null || $storedDoor['dtmf_code'] !== '726483') {
    throw new RuntimeException('Encrypted 2N house door profile was not saved.');
}

$doorAudit = $database->query(
    "SELECT event_type, metadata_json FROM audit_events
     WHERE event_type = 'building.door_profile_changed' ORDER BY id DESC LIMIT 1"
);
$doorEvent = $doorAudit === false ? false : $doorAudit->fetch(PDO::FETCH_ASSOC);

if (
    $doorEvent === false
    || str_contains((string) $doorEvent['metadata_json'], '726483')
    || !str_contains((string) $doorEvent['metadata_json'], 'sip_sha256')
) {
    throw new RuntimeException('House door changes must be audited without the DTMF secret.');
}

$overview = $factory->overview()->load();
$states = [];

foreach ($overview->models as $model) {
    $verified = [];

    foreach ($catalog->capabilities($model->id) as $capability => $state) {
        if ($state->value === 'device_tested') {
            $verified[] = $capability;
        }
    }

    $states[$model->id] = [
        'approved' => $policies->allowsAutoApproval($model->id),
        'tested' => $verified,
    ];
}

$page = SqliteLocalAdminView::render($overview, 'csrf-token', '', $states);

$expectedLabels = [
    'IP Verso 2.0', 'i56A', 'i506W', 'i501', 'SIP-T54W',
    'Hardwareprüfung dokumentieren', 'Freigegeben', 'Gesperrt',
    'Türstation konfigurieren', 'configure_house_door',
];

foreach ($expectedLabels as $expected) {
    if (!str_contains($page, $expected)) {
        throw new RuntimeException('Incomplete model release center: ' . $expected);
    }
}

if (str_contains($page, '/v2/') || !str_contains($page, 'action="/admin/"')) {
    throw new RuntimeException('Standalone model release center contains legacy public routes.');
}

echo "Standalone WEG device model release center smoke passed.\n";
