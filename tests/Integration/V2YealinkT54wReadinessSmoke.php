<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Admin\YealinkT54wAdminView;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessService;
use OpenPhonebook\V2\Provisioning\YealinkT54wCfgExportDiff;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\UnitCallTargets;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$db = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($db);
$locations = new LocationRepository($db);
$manager = new LocationManagementService($locations);
$site = $manager->createSite('WEG Lab');
$building = $manager->createBuilding($site->id, 'Haus 5', 'H05');
$unit = $manager->createUnit($building->id, 'Wohnung 08', 'WE08');
$factory = new LocalV2RepositoryFactory($db);
$catalog = $factory->catalog();
$model = new DeviceModel(UuidV4::generate(), 'Yealink', 'SIP-T54W', 'bench-fw');
$catalog->addModel($model);
$id = UuidV4::generate();
$phone = new ManagedDevice(
    new DeviceIdentity($id, 'Yealink', 'SIP-T54W', '02:aa:bb:cc:dd:08'),
    $model->id,
    $unit->id,
    'Test <T54W>',
    true,
    $building->id
);
$deviceManager = new DeviceManagementService($catalog, $locations);
$deviceManager->register($phone);
$deviceManager->transition($id, DeviceLifecycleStatus::Approved);
$readiness = new CallPlanReadinessService(
    new DeviceCallPlanResolver(
        $catalog,
        $locations,
        $factory->callTargets(),
        new DirectSipTelephonyAdapter()
    ),
    $catalog
);

if (!str_contains($readiness->inspect($id)->status->value, 'no_eligible_plan')) {
    throw new RuntimeException('An unconfigured T54W must not be ready.');
}

$factory->callTargets()->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:we08@10.30.8.20'),
]), 1);

if (!str_contains($readiness->inspect($id)->status->value, 'capability_unverified')) {
    throw new RuntimeException('An untested T54W must not be ready.');
}

$catalog->setCapability($model->id, DeviceCapability::DirectSip, CapabilityVerification::DeviceTested);

if (!str_contains($readiness->inspect($id)->status->value, 'vendor_renderer_unavailable')) {
    throw new RuntimeException('T54W must still lack an approved direct SIP renderer.');
}

$html = YealinkT54wAdminView::render([[
    'name' => $phone->displayName,
    'mac' => $phone->identity->macAddress,
    'unit' => $unit->code ?? $unit->name,
    'firmware' => $model->firmwareProfile,
    'call_plan' => $readiness->inspect($id)->status->value,
    'destinations' => 1,
    'approved' => false,
    'credentials' => false,
]]);

if (
    !str_contains($html, 'y000000000096.cfg')
    || !str_contains($html, 'vendor_renderer_unavailable')
    || !str_contains($html, 'Test &lt;T54W&gt;')
    || str_contains($html, 'Test <T54W>')
) {
    throw new RuntimeException('Unsafe or missing T54W administration preview.');
}

$diff = new YealinkT54wCfgExportDiff();
$before = "#!version:1.0.0.1\naccount.1.label = Test\nlinekey.1.value = sip:old@10.0.0.1\n"
    . "admin.password = beforeSECRET\n";
$after = "#!version:1.0.0.1\naccount.1.label = Test\nlinekey.1.value = sip:new@10.0.0.2\n"
    . "admin.password = afterSECRET\n";
$changes = $diff->compare($before, $after);
$json = json_encode($changes, JSON_THROW_ON_ERROR);

if (
    count($changes) !== 2
    || !str_contains($json, 'linekey.1.value')
    || str_contains($json, 'beforeSECRET')
    || str_contains($json, 'afterSECRET')
    || str_contains($json, 'sip:old')
    || str_contains($json, 'sip:new')
) {
    throw new RuntimeException('T54W CFG diff leaked values or failed to detect a change.');
}

$invalid = [
    '<?xml version="1.0"?><Cfg><Value>1</Value></Cfg>',
    "account.1.label = a\naccount.1.label = b\n",
    "unrecognized-line\n",
    "linekey.1.value = abc\0",
];

foreach ($invalid as $source) {
    try {
        $diff->compare($source, $after);
    } catch (InvalidArgumentException) {
        continue;
    }

    throw new RuntimeException('Invalid Yealink export format was accepted.');
}

echo "Existing T54W offline readiness, UI and secret-free CFG comparison passed.\n";
