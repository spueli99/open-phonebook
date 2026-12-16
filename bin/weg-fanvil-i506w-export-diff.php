<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\FanvilCfgExportDiff;

require dirname(__DIR__) . '/vendor/autoload.php';

if ($argc !== 3 || !isset($argv[1], $argv[2])) {
    fwrite(STDERR, "Usage: php bin/weg-fanvil-i506w-export-diff.php BEFORE.cfg AFTER.cfg\n");
    exit(2);
}

try {
    $content = [];

    foreach ([$argv[1], $argv[2]] as $path) {
        if (is_link($path) || !is_file($path) || filesize($path) > 262144) {
            throw new RuntimeException('Invalid exported configuration file.');
        }

        $raw = file_get_contents($path);

        if (!is_string($raw)) {
            throw new RuntimeException('Cannot read exported configuration file.');
        }

        $content[] = $raw;
    }

    $changes = (new FanvilCfgExportDiff())->compare($content[0], $content[1]);
    echo json_encode(
        ['changes' => $changes, 'count' => count($changes)],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    ) . "\n";
} catch (Throwable) {
    fwrite(STDERR, "Comparison refused: unsupported, ambiguous or oversized CFG export.\n");
    exit(1);
}
