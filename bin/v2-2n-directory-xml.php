<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/V2/Provisioning/TwoNVerso2OfflineDirectoryEditor.php';

use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;

// Deliberately offline. Never install this script under the web document root.
if (PHP_SAPI !== 'cli' || $argc !== 4) {
    fwrite(STDERR, "Usage: php bin/v2-2n-directory-xml.php backup.xml targets.json output.xml\n");
    exit(2);
}

[$unused, $sourcePath, $targetPath, $outputPath] = $argv;
if (realpath($sourcePath) === false || realpath($targetPath) === false) {
    fwrite(STDERR, "Input file not found.\n");
    exit(2);
}
if (file_exists($outputPath)) {
    fwrite(STDERR, "Refusing to overwrite an existing output.\n");
    exit(2);
}

try {
    $source = file_get_contents($sourcePath);
    $targetJson = file_get_contents($targetPath);
    if (!is_string($source) || !is_string($targetJson)) {
        throw new RuntimeException('Failed to read input.');
    }

    $targets = json_decode($targetJson, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($targets)) {
        throw new InvalidArgumentException('Expected object with apartment keys.');
    }

    $output = (new TwoNVerso2OfflineDirectoryEditor())->render($source, $targets);

    // Contains password hashes, account tokens, and access credentials!
    $oldMask = umask(0077);
    try {
        $handle = fopen($outputPath, 'x');
        if ($handle === false) {
            throw new RuntimeException('Unable to create output.');
        }
        try {
            if (fwrite($handle, $output) !== strlen($output)) {
                throw new RuntimeException('Incomplete write.');
            }
        } finally {
            fclose($handle);
        }
        chmod($outputPath, 0600);
    } finally {
        umask($oldMask);
    }

    fwrite(STDOUT, "2N configuration created (private file, mode 0600).\n");
} catch (Throwable $exception) {
    // No configuration content, paths or sensitive tokens in error output.
    fwrite(STDERR, "2N configuration generation failed: invalid input or output.\n");
    exit(1);
}
