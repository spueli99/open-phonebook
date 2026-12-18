<?php

declare(strict_types=1);

use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Installer;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\PhoneDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$password = getenv('OPENPHONEBOOK_V2_TEST_ROOT_PASSWORD');

if (!is_string($password) || $password === '') {
    throw new RuntimeException('Dedicated MariaDB standalone test root password is required.');
}

$host = getenv('OPENPHONEBOOK_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: '3306');
$rootConnection = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
    'root',
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$name = 'intercom_manager_test_' . bin2hex(random_bytes(5));
$rootConnection->exec('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4');

$root = sys_get_temp_dir() . '/intercom-manager-maria-' . bin2hex(random_bytes(6));

if (
    !mkdir($root, 0700) || !mkdir($root . '/config', 0700)
    || !mkdir($root . '/storage', 0700) || !mkdir($root . '/public', 0700)
) {
    throw new RuntimeException('Cannot initialize MariaDB installer fixture.');
}

try {
    (new LocalV2Installer($root))->install(
        'mysql',
        [
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => 'root',
            'password' => $password,
            'charset' => 'utf8mb4',
        ],
        'admin',
        'test-password-strong-enough'
    );

    $app = LocalV2Appliance::boot($root);
    $login = $app->authentication->authenticate(
        'admin',
        'test-password-strong-enough',
        '192.0.2.5'
    );

    if ($login === null || !$app->authentication->sessionValid($login['id'], $login['epoch'])) {
        throw new RuntimeException('Fresh MariaDB v0.2 administrator login failed.');
    }

    $queries = $app->database->query('SHOW TABLES');
    $tables = $queries === false ? [] : $queries->fetchAll(PDO::FETCH_COLUMN);

    if (
        in_array('users', $tables, true)
        || in_array('contacts', $tables, true)
        || !in_array('im_device_models', $tables, true)
        || !in_array('im_sites', $tables, true)
        || !in_array('im_buildings', $tables, true)
        || !in_array('im_units', $tables, true)
        || !in_array('im_audit_events', $tables, true)
        || count(array_filter(
            $tables,
            static fn (string $table): bool => !str_starts_with($table, 'im_')
        )) !== 0
    ) {
        throw new RuntimeException('Standalone MariaDB installation includes legacy tables.');
    }

    $actions = new SqliteLocalAdminActions($app->database);
    $_POST = ['name' => 'New WEG'];
    $actions->execute('create_site', $login['id']);
    $overview = (new LocalV2RepositoryFactory($app->database))->overview()->load();

    if (count($overview->sites) !== 1) {
        throw new RuntimeException('Standalone MariaDB admin actions failed.');
    }

    $_POST = [
        'site_id' => (string) $overview->sites[0]->id,
        'name' => 'House 13',
        'code' => 'H13',
    ];
    $actions->execute('create_building', $login['id']);
    $overview = (new LocalV2RepositoryFactory($app->database))->overview()->load();

    if (count($overview->buildings) !== 1) {
        throw new RuntimeException('MariaDB building creation failed.');
    }

    $_POST = [
        'building_id' => (string) $overview->buildings[0]->id,
        'name' => 'Apartment 08',
        'code' => 'WE08',
    ];
    $actions->execute('create_unit', $login['id']);

    $_POST = [
        'manufacturer' => '2N',
        'model' => 'IP Verso 2.0',
        'firmware' => '4.0.0.85.1',
    ];
    $actions->execute('create_model', $login['id']);
    $repositories = new LocalV2RepositoryFactory($app->database);
    $overview = $repositories->overview()->load();
    $model = $overview->models[0];
    $unit = $overview->units[0];

    $_POST = [
        'model_id' => $model->id,
        'building_id' => (string) $overview->buildings[0]->id,
        'unit_id' => '',
        'mac_address' => '02:aa:bb:cc:dd:77',
        'display_name' => 'WEG-Intercom-H13',
    ];
    $actions->execute('register_device', $login['id']);
    $overview = $repositories->overview()->load();

    if (count($overview->devices) !== 1) {
        throw new RuntimeException('Intercom Manager device registration failed.');
    }

    $targets = $repositories->callTargets();
    $targets->save(new UnitCallTargets(
        $unit->id,
        [new DirectSipDestination('sip:we08@10.30.8.10')],
        [new PhoneDestination('015123456789', 2)]
    ), $login['id']);
    $saved = $targets->findForUnit($unit->id);
    if (
        $saved === null || count($saved->destinations) !== 1
        || count($saved->phoneDestinations) !== 1
        || $saved->phoneDestinations[0]->toTwoNPeer() !== '015123456789/S2'
    ) {
        throw new RuntimeException('MariaDB mixed SIP and external calls failed.');
    }

    $plan = (new TwoNBuildingCallPlan($targets))->forDoor(
        $repositories->overview()->load(),
        $overview->devices[0]->identity->deviceId,
        true
    );

    $original = '<DeviceDatabase Version="48">'
        . '<WebServer><DeviceName>WEG-Intercom-H13</DeviceName></WebServer>'
        . '<Phone><Sip At="1"><Enabled>1</Enabled></Sip></Phone>'
        . '<Directory><User><Name>WE08</Name><Buttons>2</Buttons>'
        . '<Calling><Position At="0"><Peer>sip:old@192.0.2.1</Peer>'
        . '</Position></Calling></User></Directory></DeviceDatabase>';
    $xml = (new TwoNVerso2OfflineDirectoryEditor())->render(
        $original,
        $plan,
        'WEG-Intercom-H13'
    );
    if (
        !str_contains($xml, 'sip:we08@10.30.8.10')
        || !str_contains($xml, '015123456789/S2')
        || !str_contains($xml, '<Buttons>2</Buttons>')
    ) {
        throw new RuntimeException('2N apartment directory integration failed.');
    }

    echo "Fresh Intercom Manager MariaDB installation and 2N export passed.\n";
} finally {
    $rootConnection->exec('DROP DATABASE IF EXISTS `' . $name . '`');

    foreach ([$root . '/config/intercom-manager.php', $root . '/storage/intercom-manager.installed'] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    foreach (['/config', '/storage', '/public'] as $folder) {
        rmdir($root . $folder);
    }

    rmdir($root);
}
