<?php

declare(strict_types=1);

use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Installer;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;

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
$name = 'openphonebook_v2_test_' . bin2hex(random_bytes(5));
$rootConnection->exec('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4');

$root = sys_get_temp_dir() . '/open-phonebook-v2-maria-' . bin2hex(random_bytes(6));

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
        || !in_array('v2_device_models', $tables, true)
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

    echo "Fresh standalone MariaDB v0.2 installation passed.\n";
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
