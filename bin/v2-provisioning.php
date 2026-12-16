<?php

declare(strict_types=1);

use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;

if (
    PHP_SAPI !== 'cli'
    || !function_exists('posix_geteuid')
    || posix_geteuid() !== 0
) {
    fwrite(STDERR, "Run this command as root from a trusted local shell.\n");
    exit(1);
}

$projectRoot = dirname(__DIR__);
require $projectRoot . '/vendor/autoload.php';

$usage = 'Usage: php bin/v2-provisioning.php '
    . '{issue|revoke|show} DEVICE_UUID'
    . ' OR publish DEVICE_UUID REVISION DISPLAY_NAME' . PHP_EOL;

if ($argc < 3 || $argc > 5) {
    fwrite(STDERR, $usage);
    exit(2);
}

$command = $argv[1] ?? '';
$deviceId = $argv[2] ?? '';

if (
    !is_string($deviceId)
    || preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',
        $deviceId
    ) !== 1
) {
    fwrite(STDERR, "Invalid device UUID.\n");
    exit(2);
}

if (!in_array($command, ['issue', 'revoke', 'show', 'publish'], true)) {
    fwrite(STDERR, $usage);
    exit(2);
}

if (($command === 'publish' && $argc !== 5) || ($command !== 'publish' && $argc !== 3)) {
    fwrite(STDERR, $usage);
    exit(2);
}

try {
    $config = Config::load($projectRoot);

    if ($config->deploymentProfile() !== DeploymentProfile::Appliance) {
        throw new RuntimeException('This administration command is appliance-only.');
    }

    $databaseConfig = $config->get('database');

    if (!is_array($databaseConfig)) {
        throw new RuntimeException('Database configuration is missing.');
    }

    $database = ConnectionFactory::create($databaseConfig);
    $provisioning = new MariaDbProvisioningRepository($database);
    $credentials = new DeviceCredentialService(
        $provisioning,
        new MariaDbDeviceCatalogRepository($database)
    );

    switch ($command) {
        case 'issue':
            $issued = $credentials->issue($deviceId);
            fwrite(STDOUT, "Username: " . $issued->username . PHP_EOL);
            fwrite(STDOUT, "Password (one time only): " . $issued->password . PHP_EOL);
            break;

        case 'revoke':
            $credentials->revoke($deviceId);
            fwrite(STDOUT, "Credential revoked.\n");
            break;

        case 'show':
            $profile = $provisioning->currentProfile($deviceId);
            fwrite(
                STDOUT,
                $profile === null
                    ? "No active configuration revision.\n"
                    : 'Active revision: ' . $profile->revision . PHP_EOL
            );
            break;

        case 'publish':
            $revision = $argv[3];
            $displayName = $argv[4];
            $provisioning->publishProfile(new ProvisioningProfile(
                $deviceId,
                $revision,
                ['display_name' => $displayName]
            ));
            fwrite(STDOUT, "Configuration revision published.\n");
            break;
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Provisioning administration failed. Check device state and inputs.\n");
    exit(1);
}
