<?php

declare(strict_types=1);

use OpenPhonebook\V2\Storage\LocalV2DistributionBuilder;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || $argc !== 2 || !is_string($argv[1])) {
    fwrite(STDERR, "Usage: php bin/build-weg-v2.php /absolute/new/output-directory\n");
    exit(2);
}

try {
    LocalV2DistributionBuilder::build($root, $argv[1]);
    echo "WEG Intercom Manager standalone distribution created.\n";
} catch (Throwable) {
    fwrite(STDERR, "Standalone distribution build failed.\n");
    exit(1);
}
