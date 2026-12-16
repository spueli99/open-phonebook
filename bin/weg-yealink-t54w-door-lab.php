<?php

declare(strict_types=1);

use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\YealinkT54wDoorDtmfLabRenderer;

if (PHP_SAPI !== 'cli' || $argc !== 6) {
    fwrite(STDERR, "Usage: php bin/weg-yealink-t54w-door-lab.php "
        . "MAC FIRMWARE DOOR_SIP_URI PRIVATE_CODE_FILE NEW_OUTPUT_CFG\n");
    exit(2);
}

umask(0077);

require dirname(__DIR__) . '/vendor/autoload.php';

[, $mac, $firmware, $doorUri, $codeFile, $output] = $argv;

try {
    $publicRoot = realpath(dirname(__DIR__) . '/public');
    $secretDirectory = realpath(dirname($codeFile));
    $outputDirectory = realpath(dirname($output));

    if (
        $publicRoot === false || $secretDirectory === false || $outputDirectory === false
        || $secretDirectory === $publicRoot
        || str_starts_with($secretDirectory, $publicRoot . '/')
        || $outputDirectory === $publicRoot
        || str_starts_with($outputDirectory, $publicRoot . '/')
    ) {
        throw new RuntimeException('Secret and output must stay outside the web root.');
    }

    if (
        !is_file($codeFile) || is_link($codeFile)
        || (fileperms($codeFile) & 0077) !== 0
        || filesize($codeFile) > 64
        || is_link($output) || file_exists($output)
    ) {
        throw new RuntimeException('Unsafe laboratory input or output.');
    }

    $code = file_get_contents($codeFile);

    if (!is_string($code)) {
        throw new RuntimeException('Cannot read private door code.');
    }

    $device = new DeviceIdentity('offline-yealink-t54w', 'Yealink', 'SIP-T54W', $mac);
    $artifact = (new YealinkT54wDoorDtmfLabRenderer())->render(
        $device,
        $firmware,
        'T54W Lab',
        $doorUri,
        rtrim($code, "\r\n")
    );

    $handle = @fopen($output, 'x');

    if ($handle === false) {
        throw new RuntimeException('Cannot create a new CFG output.');
    }

    try {
        if (!chmod($output, 0600) || fwrite($handle, $artifact->content) !== strlen($artifact->content)) {
            throw new RuntimeException('Cannot write private CFG output.');
        }
    } catch (Throwable $exception) {
        fclose($handle);
        unlink($output);
        throw $exception;
    }

    fclose($handle);
    fwrite(STDOUT, "Private offline CFG created (laboratory only; not published).\n");
} catch (Throwable) {
    fwrite(STDERR, "Offline T54W laboratory configuration rejected.\n");
    exit(1);
}
