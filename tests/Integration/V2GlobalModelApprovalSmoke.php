<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\V2\Admin\GlobalModelApprovalConsole;
use OpenPhonebook\V2\Admin\GlobalModelApprovalView;
use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$db = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($db);
$catalog = (new LocalV2RepositoryFactory($db))->catalog();
$id = UuidV4::generate();
$catalog->addModel(new DeviceModel($id, 'Yealink', 'SIP-T54W', 'T54W-FW-LAB'));
$console = new GlobalModelApprovalConsole($db);

if ($console->models()[0]['enabled'] || $console->models()[0]['verified']) {
    throw new RuntimeException('New models must be unverified and disabled.');
}

$failed = false;
try {
    $console->setApproval($id, true, 1);
} catch (InvalidArgumentException) {
    $failed = true;
}

if (!$failed) {
    throw new RuntimeException('Unverified hardware cannot be centrally approved.');
}

$_POST = [
    'model_id' => $id,
    'protocol' => 'http_provisioning',
    'verification' => 'device_tested',
    'confirmed' => 'no',
];
$failed = false;
try {
    (new SqliteLocalAdminActions($db))->execute('verify_model', 1);
} catch (InvalidArgumentException) {
    $failed = true;
}

if (!$failed) {
    throw new RuntimeException('Hardware-test declaration requires affirmative operator confirmation.');
}

$_POST['confirmed'] = 'yes';
(new SqliteLocalAdminActions($db))->execute('verify_model', 1);
$_POST = ['model_id' => $id, 'mode' => 'trusted'];
(new SqliteLocalAdminActions($db))->execute('approve_model', 1);

if (!$console->models()[0]['effective']) {
    throw new RuntimeException('Verified model should be globally approved.');
}

$html = GlobalModelApprovalView::render($console->models(), 'sample-csrf');
if (!str_contains($html, 'SIP-T54W') || !str_contains($html, 'Freigegeben')
    || str_contains($html, 'building_id')
) {
    throw new RuntimeException('Per-model WEG approval UI is incomplete or building-scoped.');
}

$_POST = [
    'model_id' => $id,
    'protocol' => 'http_provisioning',
    'verification' => 'documented',
    'confirmed' => 'yes',
];
(new SqliteLocalAdminActions($db))->execute('verify_model', 1);

if ($console->models()[0]['effective']) {
    throw new RuntimeException('Loss of hardware test must immediately disable effective approval.');
}

$_POST = ['model_id' => $id, 'mode' => 'disabled'];
(new SqliteLocalAdminActions($db))->execute('approve_model', 1);

if ($console->models()[0]['enabled']) {
    throw new RuntimeException('WEG-wide policy revocation failed.');
}

$events = $db->query("SELECT event_type FROM audit_events ORDER BY id");
$types = $events === false ? [] : $events->fetchAll(PDO::FETCH_COLUMN);
if (
    !in_array('device.capability_verification_changed', $types, true)
    || !in_array('device.enrollment_policy_changed', $types, true)
) {
    throw new RuntimeException('Global verification/approval must be audited.');
}

echo "Global device model approval console passed.\n";
