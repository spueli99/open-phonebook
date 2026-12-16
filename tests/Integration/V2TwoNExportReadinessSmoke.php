<?php

declare(strict_types=1);

use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Admin\TwoNBuildingPlanView;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlanService;
use OpenPhonebook\V2\Provisioning\TwoNXmlExportDiff;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\SqliteUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\UnitCallTargets;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$db = SqliteV2ConnectionFactory::memory();
SqliteV2Schema::initialize($db);
$locationRepository = new LocationRepository($db);
$locations = new LocationManagementService($locationRepository);
$site = $locations->createSite('WEG 13180');
$building = $locations->createBuilding($site->id, 'Haus 9', 'H09');
$targets = new SqliteUnitCallTargetRepository($db);
$ids = [];

for ($number = 13; $number <= 18; $number++) {
    $unit = $locations->createUnit(
        $building->id,
        'Wohnung ' . $number,
        'WE' . $number
    );
    $ids[] = $unit->id;

    if ($number < 18) {
        $targets->save(new UnitCallTargets($unit->id, [
            new DirectSipDestination('sip:we' . $number . '@10.30.' . $number . '.20'),
        ]), 1);
    }
}

$planner = new TwoNBuildingCallPlanService($locationRepository, $targets);
$incomplete = $planner->forBuilding($building->id);

if ($incomplete->isReadyForExportMapping() || count($incomplete->entries) !== 6) {
    throw new RuntimeException('An incomplete six-apartment plan must not be ready.');
}

$targets->save(new UnitCallTargets($ids[5], [
    new DirectSipDestination('sip:we18@10.30.18.20'),
    new DirectSipDestination('sip:backup@10.30.18.21'),
]), 1);
$ready = $planner->forBuilding($building->id);

if (
    !$ready->isReadyForExportMapping()
    || $ready->entries[0]['code'] !== 'WE13'
    || $ready->entries[5]['code'] !== 'WE18'
    || count($ready->entries[5]['destinations']) !== 2
    || $ready->fingerprint() === $incomplete->fingerprint()
) {
    throw new RuntimeException('2N desired-state call-plan preview is incomplete or unstable.');
}

$view = TwoNBuildingPlanView::render([$ready]);

if (
    !str_contains($view, 'WE13')
    || !str_contains($view, 'sip:backup@10.30.18.21')
    || !str_contains($view, 'Keine fertige 2N-XML')
) {
    throw new RuntimeException('2N preview must describe the mapped targets and fixture gate.');
}

$xml = new TwoNXmlExportDiff();
$before = '<?xml version="1.0"?><DeviceDatabase Version="4">'
    . '<Directory><Entry id="1"><Target>sip:first@10.0.0.1</Target></Entry></Directory>'
    . '</DeviceDatabase>';
$after = '<?xml version="1.0"?><DeviceDatabase Version="4">'
    . '<Directory><Entry id="1"><Target>sip:second@10.0.0.2</Target></Entry></Directory>'
    . '</DeviceDatabase>';

$diff = $xml->compare($before, $after);
$json = json_encode($diff, JSON_THROW_ON_ERROR);

if (
    count($diff) !== 1 || $diff[0]['change'] !== 'changed'
    || !str_contains($diff[0]['path'], '/Target[1]')
    || str_contains($json, 'sip:first') || str_contains($json, 'sip:second')
) {
    throw new RuntimeException('2N XML diff leaked values or missed changes.');
}

$invalidXml = [
    '<!DOCTYPE DeviceDatabase [<!ENTITY x SYSTEM "file:///etc/passwd">]>'
        . '<DeviceDatabase>&x;</DeviceDatabase>',
    '<OtherModel><Target>sip:test@10.0.0.1</Target></OtherModel>',
    '<DeviceDatabase><Broken></DeviceDatabase>',
];

foreach ($invalidXml as $invalid) {
    try {
        $xml->compare($invalid, $after);
    } catch (InvalidArgumentException) {
        continue;
    }

    throw new RuntimeException('Unsafe or unrelated manufacturer export was accepted.');
}

echo "Offline 2N building readiness and safe XML export comparison passed.\n";
