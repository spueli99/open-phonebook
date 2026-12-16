<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\YealinkT54wCfgExportDiff;

require dirname(__DIR__) . '/vendor/autoload.php';

if ($argc !== 3 || !isset($argv[1], $argv[2])) {
    fwrite(STDERR, "Usage: php bin/weg-yealink-t54w-export-diff.php BEFORE.cfg AFTER.cfg\n");
    exit(2);
}

try {
    $data = [];

    foreach ([$argv[1], $argv[2]] as $path) {
        if (is_link($path) || !is_file($path) || filesize($path) > 262144) {
            throw new RuntimeException('Invalid exported configuration file.');
        }

        $bytes = file_get_contents($path);

        if (!is_string($bytes)) {
            throw new RuntimeException('Cannot read exported configuration.');
        }

        $data[] = $bytes;
    }

    $changes = (new YealinkT54wCfgExportDiff())->compare($data[0], $data[1]);
    echo json_encode(
        ['changes' => $changes, 'count' => count($changes)],
        JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ) . "\n";
} catch (Throwable) {
    fwrite(STDERR, "Comparison refused: invalid or unsupported local CFG export.\n");
    exit(1);
}
