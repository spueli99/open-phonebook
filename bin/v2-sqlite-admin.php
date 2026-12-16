<?php

declare(strict_types=1);

use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\V2\Storage\SqliteV2AdminAuthentication;
use OpenPhonebook\V2\Storage\SqliteV2AdminSchema;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Storage\SqliteV2Schema;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (
    PHP_SAPI !== 'cli'
    || $argc !== 3
    || $argv[1] !== 'init-admin'
    || !is_string($argv[2])
) {
    fwrite(STDERR, "Usage: php bin/v2-sqlite-admin.php init-admin USERNAME (password via stdin)\n");
    exit(2);
}

try {
    $config = Config::load($root);

    if (
        $config->deploymentProfile() !== DeploymentProfile::Appliance
        || $config->get('v2.sqlite.enabled') !== true
    ) {
        throw new RuntimeException('SQLite local appliance must be enabled.');
    }

    $path = $config->get('v2.sqlite.path');
    $key = $config->get('app.key');

    if (!is_string($path) || !is_string($key) || strlen($key) < 32) {
        throw new RuntimeException('Incomplete SQLite appliance configuration.');
    }

    $public = realpath($root . '/public');
    $parent = realpath(dirname($path));

    if (
        $public === false
        || $parent === false
        || $parent === $public
        || str_starts_with($parent, $public . '/')
    ) {
        throw new RuntimeException('SQLite database must be outside the web root.');
    }

    $password = fgets(STDIN);

    if (!is_string($password)) {
        throw new RuntimeException('A password must be supplied through stdin.');
    }

    $password = rtrim($password, "\r\n");
    $database = SqliteV2ConnectionFactory::file($path);
    SqliteV2Schema::initialize($database);
    SqliteV2AdminSchema::initialize($database);
    (new SqliteV2AdminAuthentication($database, $key))->createInitialAdmin($argv[2], $password);
    echo "SQLite v0.2 initial administrator created.\n";
} catch (Throwable) {
    fwrite(STDERR, "SQLite v0.2 initialization failed; check configuration and access rights.\n");
    exit(1);
}
