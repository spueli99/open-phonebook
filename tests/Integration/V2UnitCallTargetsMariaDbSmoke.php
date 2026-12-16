<?php

declare(strict_types=1);

use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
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
]));
$stored = $repository->findForUnit($unit->id);

if (
    $stored === null || count($stored->destinations) !== 2
    || $stored->destinations[0]->uri !== 'sip:indoor1@10.30.8.20:5060'
    || $stored->destinations[1]->uri !== 'sip:indoor2@10.30.8.21'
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

echo "MariaDB v2 unit direct SIP call targets smoke passed.\n";
