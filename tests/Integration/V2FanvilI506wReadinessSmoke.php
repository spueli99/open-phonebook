<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Admin\FanvilI506wAdminView;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessService;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessStatus;
use OpenPhonebook\V2\Provisioning\FanvilCfgExportDiff;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\UnitCallTargets;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($database);
$locations = new LocationRepository($database);
$locationManagement = new LocationManagementService($locations);
$site = $locationManagement->createSite('WEG Fanvil Lab');
$building = $locationManagement->createBuilding($site->id, 'Haus 9', 'H09');
$unit = $locationManagement->createUnit($building->id, 'Wohnung 13', 'WE13');
$repository = new LocalV2RepositoryFactory($database);
$catalog = $repository->catalog();
$model = new DeviceModel(UuidV4::generate(), 'Fanvil', 'i506W', 'bench-test');
$catalog->addModel($model);
$id = UuidV4::generate();
$managed = new ManagedDevice(
    new DeviceIdentity($id, 'Fanvil', 'i506W', '02:aa:bb:cc:dd:13'),
    $model->id,
    $unit->id,
    'Teststation <WE13>',
    true,
    $building->id
);
$manager = new DeviceManagementService($catalog, $locations);
$manager->register($managed);
$manager->transition($id, \OpenPhonebook\V2\Devices\DeviceLifecycleStatus::Approved);
$service = new CallPlanReadinessService(
    new DeviceCallPlanResolver(
        $catalog,
        $locations,
        $repository->callTargets(),
        new DirectSipTelephonyAdapter()
    ),
    $catalog
);

if ($service->inspect($id)->status !== CallPlanReadinessStatus::NoEligiblePlan) {
    throw new RuntimeException('Fanvil without a configured SIP target must remain blocked.');
}

$repository->callTargets()->save(new UnitCallTargets($unit->id, [
    new DirectSipDestination('sip:we13@10.30.13.20'),
]), 1);

if ($service->inspect($id)->status !== CallPlanReadinessStatus::CapabilityUnverified) {
    throw new RuntimeException('Unverified direct SIP firmware must not be approved.');
}

$catalog->setCapability($model->id, DeviceCapability::DirectSip, CapabilityVerification::DeviceTested);

if ($service->inspect($id)->status !== CallPlanReadinessStatus::VendorRendererUnavailable) {
    throw new RuntimeException('The missing Fanvil vendor renderer must block the final readiness.');
}

$view = FanvilI506wAdminView::render([[
    'name' => $managed->displayName,
    'mac' => $managed->identity->macAddress,
    'unit' => $unit->code ?? $unit->name,
    'firmware' => $model->firmwareProfile,
    'call_plan' => $service->inspect($id)->status->value,
    'destinations' => 1,
    'approved' => false,
    'credentials' => false,
]]);

if (
    !str_contains($view, 'WE13')
    || !str_contains($view, 'vendor_renderer_unavailable')
    || !str_contains($view, 'Teststation &lt;WE13&gt;')
    || str_contains($view, 'Teststation <WE13>')
    || !str_contains($view, 'Herstelleradapter')
) {
    throw new RuntimeException('Incomplete or unsafe Fanvil i506W admin preview.');
}

$diff = new FanvilCfgExportDiff();
$before = "# synthetic fixture, not a Fanvil factory export\n"
    . "sip_target=sip:we13@10.30.13.20\n"
    . "web_password=beforeSecret\n"
    . "mode=lab\n";
$after = "# synthetic fixture, not a Fanvil factory export\n"
    . "sip_target=sip:we14@10.30.14.20\n"
    . "web_password=afterSecret\n"
    . "new_key=test\n";
$changes = $diff->compare($before, $after);
$json = json_encode($changes, JSON_THROW_ON_ERROR);

if (
    count($changes) !== 4
    || str_contains($json, 'beforeSecret')
    || str_contains($json, 'afterSecret')
    || str_contains($json, 'sip:we13')
    || str_contains($json, 'sip:we14')
) {
    throw new RuntimeException('Fanvil CFG diff leaked values or missed changes.');
}

$unsafe = [
    '<?xml version="1.0"?><Cfg><Parameter key="x">y</Parameter></Cfg>',
    "duplicate=one\nduplicate=two\n",
    "not-an-equals-config\n",
    "badkey=valid\n\x00",
    "key=value\n" . str_repeat("n", 262144),
];

foreach ($unsafe as $fixture) {
    try {
        $diff->compare($fixture, $after);
    } catch (InvalidArgumentException) {
        continue;
    }

    throw new RuntimeException('Unsupported/unsafe i506W export format was accepted.');
}

echo "Fanvil i506W offline readiness and secret-free CFG export diff passed.\n";
