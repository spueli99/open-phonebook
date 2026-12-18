<?php

declare(strict_types=1);

use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Installer;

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
        !is_file($root . '/config/intercom-manager.php')
        || is_file($root . '/config/local.php')
        || is_file($root . '/storage/installed.lock')
    ) {
        throw new RuntimeException('New v0.2 installation must remain independent of v0.1.');
    }

    $app = LocalV2Appliance::boot($root);
    $login = $app->authentication->authenticate(
        'admin',
        'test-password-strong-enough',
        '192.0.2.5'
    );

    if ($login === null || !$app->authentication->sessionValid($login['id'], $login['epoch'])) {
        throw new RuntimeException('Fresh SQLite first admin cannot log in.');
    }

    $tablesStmt = $app->database->query(
        "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
    );
    $tables = $tablesStmt === false ? [] : $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        if (!is_string($table) || !str_starts_with($table, 'im_')) {
            throw new RuntimeException('Unexpected non-Intercom-Manager table: ' . (string) $table);
        }
    }

    $requiredTables = [
        'im_sites', 'im_buildings', 'im_units', 'im_audit_events',
        'im_managed_devices', 'im_unit_phone_targets', 'im_local_admins',
    ];
    foreach ($requiredTables as $required) {
        if (!in_array($required, $tables, true)) {
            throw new RuntimeException('Missing Intercom Manager table: ' . $required);
        }
    }

    $schema = $app->database->query('SELECT version FROM im_schema_info');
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
    $directory = $root . '/storage/intercom-manager';

    foreach (glob($directory . '/*') ?: [] as $file) {
        unlink($file);
    }

    $createdFiles = [
        $root . '/config/intercom-manager.php',
        $root . '/storage/intercom-manager.installed',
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
