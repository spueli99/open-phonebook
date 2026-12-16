<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\TwoNXmlExportDiff;

require dirname(__DIR__) . '/vendor/autoload.php';

if ($argc !== 3 || !isset($argv[1], $argv[2])) {
    fwrite(STDERR, "Usage: php bin/weg-2n-export-diff.php BEFORE.xml AFTER.xml\n");
    exit(2);
}

try {
    $paths = [$argv[1], $argv[2]];
    $contents = [];

    foreach ($paths as $path) {
        if (is_link($path) || !is_file($path) || filesize($path) > 1048576) {
            throw new RuntimeException('Invalid 2N export path or size.');
        }

        $content = file_get_contents($path);

        if (!is_string($content)) {
            throw new RuntimeException('Cannot read XML export.');
        }

        $contents[] = $content;
    }

    $differences = (new TwoNXmlExportDiff())->compare($contents[0], $contents[1]);
    echo json_encode(
        ['changes' => $differences, 'count' => count($differences)],
        JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ) . "\n";
} catch (Throwable) {
    fwrite(STDERR, "Comparison refused. Check XML size, syntax and file permissions.\n");
    exit(1);
}
