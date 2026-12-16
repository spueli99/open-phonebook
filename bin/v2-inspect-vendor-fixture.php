<?php

declare(strict_types=1);

use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\VendorFixtureInspector;

if (PHP_SAPI !== 'cli') {
    exit(2);
}

require dirname(__DIR__) . '/vendor/autoload.php';

if ($argc !== 5) {
    fwrite(STDERR, "Usage: php bin/v2-inspect-vendor-fixture.php <2N|Fanvil> <model> <firmware> <local-file>\n");
    exit(2);
}

[, $manufacturer, $model, $firmware, $path] = $argv;

try {
    if (!is_file($path) || is_link($path)) {
        throw new RuntimeException('Fixture must be a regular local file.');
    }

    $size = filesize($path);

    if ($size === false || $size < 1 || $size > 262144) {
        throw new RuntimeException('Fixture size outside 1–262144 bytes.');
    }

    $content = file_get_contents($path);

    if (!is_string($content)) {
        throw new RuntimeException('Fixture cannot be read.');
    }

    $identity = new DeviceIdentity(
        'offline-fixture',
        $manufacturer,
        $model,
        '02:00:00:00:00:01'
    );
    $result = (new VendorFixtureInspector())->inspect($identity, $firmware, $content);
    echo 'Screen passed (NOT vendor-verified or safe to provision).' . PHP_EOL;
    echo 'Model: ' . $result->manufacturer . ' / ' . $result->model . PHP_EOL;
    echo 'Firmware label: ' . $result->firmware . PHP_EOL;
    echo 'SHA-256: ' . $result->sha256 . PHP_EOL;
    echo 'Bytes: ' . $result->byteCount . PHP_EOL;
} catch (Throwable) {
    fwrite(STDERR, "Fixture screen rejected. Review file and firmware offline.\n");
    exit(1);
}
