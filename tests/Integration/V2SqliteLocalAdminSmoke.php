<?php

declare(strict_types=1);

use OpenPhonebook\V2\Admin\SqliteAdminOverviewRepository;
use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Admin\SqliteLocalAdminView;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use OpenPhonebook\V2\Storage\LocalV2AdminAuthentication;
use OpenPhonebook\V2\Storage\SqliteV2AdminSchema;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Telephony\SqliteUnitCallTargetRepository;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($database);
SqliteV2AdminSchema::initialize($database);
$auth = new LocalV2AdminAuthentication($database, str_repeat('x', 32));

$auth->createInitialAdmin('admin', 'correct-password-16plus');

if ($auth->authenticate('admin', 'wrong-password', '192.0.2.1') !== null) {
    throw new RuntimeException('Invalid password accepted.');
}

$account = $auth->authenticate('admin', 'correct-password-16plus', '192.0.2.2');

if ($account === null || !$auth->sessionValid($account['id'], $account['epoch'])) {
    throw new RuntimeException('Local SQLite admin authentication failed.');
}

$blockedAddress = '192.0.2.3';

for ($i = 0; $i < 5; $i++) {
    if ($auth->authenticate('missing', 'bad', $blockedAddress) !== null) {
        throw new RuntimeException('Unknown account accepted.');
    }
}

if ($auth->authenticate('admin', 'correct-password-16plus', $blockedAddress) !== null) {
    throw new RuntimeException('Login throttling failed.');
}

$repeat = false;

try {
    $auth->createInitialAdmin('other', 'another-long-password-123');
} catch (RuntimeException) {
    $repeat = true;
}

if (!$repeat) {
    throw new RuntimeException('Initial administrator bootstrap must be one-time only.');
}

$actions = new SqliteLocalAdminActions($database);
$_POST = ['name' => 'Pilot estate'];
$actions->execute('create_site', $account['id']);
$overview = (new SqliteAdminOverviewRepository($database))->load();
$siteId = $overview->sites[0]->id;

$_POST = ['site_id' => (string) $siteId, 'name' => 'House 5', 'code' => 'H5'];
$actions->execute('create_building', $account['id']);
$overview = (new SqliteAdminOverviewRepository($database))->load();
$buildingId = $overview->buildings[0]->id;

$_POST = ['building_id' => (string) $buildingId, 'name' => 'Apartment 08', 'code' => 'WE08'];
$actions->execute('create_unit', $account['id']);
$overview = (new SqliteAdminOverviewRepository($database))->load();
$unitId = $overview->units[0]->id;

$_POST = ['manufacturer' => 'Fanvil', 'model' => 'i56A', 'firmware' => 'firmware-test'];
$actions->execute('create_model', $account['id']);
$overview = (new SqliteAdminOverviewRepository($database))->load();
$modelId = $overview->models[0]->id;
$_POST = ['model_id' => $modelId, 'mode' => 'trusted'];
$allowed = false;

try {
    $actions->execute('set_policy', $account['id']);
} catch (InvalidArgumentException) {
    $allowed = true;
}

if (!$allowed) {
    throw new RuntimeException('Untested firmware received global approval.');
}

(new SqliteDeviceCatalogRepository($database))->setCapability(
    $modelId,
    DeviceCapability::HttpProvisioning,
    CapabilityVerification::DeviceTested
);
$actions->execute('set_policy', $account['id']);
$_POST = [
    'model_id' => $modelId,
    'capability' => 'https_provisioning',
    'confirmed' => 'yes',
    'evidence' => 'Lab 2026-12-16 on isolated firmware test phone',
];
$actions->execute('verify_capability', $account['id']);
$confirmed = (new SqliteDeviceCatalogRepository($database))->capabilities($modelId);

if (
    ($confirmed[DeviceCapability::HttpsProvisioning->value] ?? null)
    !== CapabilityVerification::DeviceTested
) {
    throw new RuntimeException('Verified hardware-test capability was not saved.');
}

$_POST = [
    'model_id' => $modelId,
    'building_id' => (string) $buildingId,
    'unit_id' => (string) $unitId,
    'mac_address' => '02:00:00:aa:bb:01',
    'display_name' => 'Innenstation WE08',
];
$actions->execute('register_device', $account['id']);
$overview = (new SqliteAdminOverviewRepository($database))->load();

if (count($overview->devices) !== 1 || $overview->devices[0]->status->value !== 'approved') {
    throw new RuntimeException('Admin trusted single-device registration failed.');
}

$_POST = [
    'unit_id' => (string) $unitId,
    'targets' => "sip:we08@10.30.8.20\nsip:we08@10.30.8.21",
];
$actions->execute('call_targets', $account['id']);

$savedTargets = (new SqliteUnitCallTargetRepository($database))->findForUnit($unitId);

if ($savedTargets === null || count($savedTargets->destinations) !== 2) {
    throw new RuntimeException('Local admin SIP target changes not saved.');
}

$page = SqliteLocalAdminView::render($overview, 'fake-token', 'Saved');

if (!str_contains($page, 'Innenstation WE08') || !str_contains($page, 'Globale Richtlinie')) {
    throw new RuntimeException('Local SQLite admin view is incomplete.');
}

echo "SQLite v0.2 local admin/auth integration smoke passed.\n";
