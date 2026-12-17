<?php

declare(strict_types=1);

use OpenPhonebook\V2\Storage\LocalV2SqliteMigration;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$operation = $argv[1] ?? '';
$archive = $argv[2] ?? '';
$keyFile = getenv('WEG_MIGRATION_PASSPHRASE_FILE');

if (
    !in_array($operation, ['export', 'restore'], true)
    || !is_string($archive) || $archive === ''
    || !is_string($keyFile) || $keyFile === ''
    || !is_file($keyFile) || is_link($keyFile)
    || (fileperms($keyFile) & 0077) !== 0
) {
    fwrite(STDERR, "Usage: WEG_MIGRATION_PASSPHRASE_FILE=/secure/0600-file "
        . "php bin/weg-migrate.php export|restore /secure/archive.weg\n");
    exit(2);
}

$passphrase = file_get_contents($keyFile, false, null, 0, 1025);

if (!is_string($passphrase) || strlen($passphrase) > 1024) {
    fwrite(STDERR, "Invalid migration passphrase file.\n");
    exit(2);
}

$passphrase = rtrim($passphrase, "\r\n");

try {
    if ($operation === 'export') {
        LocalV2SqliteMigration::export($root, $archive, $passphrase);
        fwrite(STDOUT, "Encrypted SQLite migration export created.\n");
    } else {
        LocalV2SqliteMigration::restore($root, $archive, $passphrase);
        fwrite(STDOUT, "SQLite migration restored; provisioning remains disabled.\n");
    }
} catch (Throwable) {
    fwrite(STDERR, "Migration failed. Check source/target, file permissions and passphrase.\n");
    exit(1);
}
