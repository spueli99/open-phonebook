<?php

declare(strict_types=1);

use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Installer;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$root = sys_get_temp_dir() . '/open-phonebook-v2-' . bin2hex(random_bytes(6));

if (
    !mkdir($root, 0700) || !mkdir($root . '/config', 0700)
    || !mkdir($root . '/storage', 0700) || !mkdir($root . '/public', 0700)
) {
    throw new RuntimeException('Cannot initialize isolated installer fixture.');
}

try {
    (new LocalV2Installer($root))->install(
        'sqlite',
        [],
        'admin',
        'test-password-strong-enough'
    );

    if (
        !is_file($root . '/config/weg-intercom.php')
        || is_file($root . '/config/local.php')
        || is_file($root . '/storage/installed.lock')
    ) {
        throw new RuntimeException('New v0.2 installation must remain independent of v0.1.');
    }

    $app = LocalV2Appliance::boot($root);
    $repositories = new LocalV2RepositoryFactory($app->database);
    $models = $repositories->catalog()->allModels();

    if (count($models) !== 5) {
        throw new RuntimeException('All five WEG equipment models must be present on fresh install.');
    }

    foreach ($models as $model) {
        if (
            $model->firmwareProfile !== ''
            || $repositories->policies()->allowsAutoApproval($model->id)
            || $repositories->catalog()->capabilities($model->id) !== []
        ) {
            throw new RuntimeException('Default catalog templates must start untested and blocked.');
        }
    }

    $login = $app->authentication->authenticate(
        'admin',
        'test-password-strong-enough',
        '192.0.2.5'
    );

    if ($login === null || !$app->authentication->sessionValid($login['id'], $login['epoch'])) {
        throw new RuntimeException('Fresh SQLite first admin cannot log in.');
    }

    $schema = $app->database->query('SELECT version FROM v2_schema_info');
    if ($schema === false || (int) $schema->fetchColumn() !== 1) {
        throw new RuntimeException('Standalone SQLite schema missing.');
    }

    $repeated = false;

    try {
        (new LocalV2Installer($root))->install(
            'sqlite',
            [],
            'other',
            'another-long-password-123'
        );
    } catch (RuntimeException) {
        $repeated = true;
    }

    if (!$repeated) {
        throw new RuntimeException('Setup must be inaccessible after successful installation.');
    }

    echo "Fresh standalone SQLite v0.2 installation passed.\n";
} finally {
    $directory = $root . '/storage/weg-intercom-private';

    foreach (glob($directory . '/*') ?: [] as $file) {
        unlink($file);
    }

    $createdFiles = [
        $root . '/config/weg-intercom.php',
        $root . '/storage/weg-intercom.installed',
    ];

    foreach ($createdFiles as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    if (is_dir($directory)) {
        rmdir($directory);
    }

    rmdir($root . '/config');
    rmdir($root . '/storage');
    rmdir($root . '/public');
    rmdir($root);
}
