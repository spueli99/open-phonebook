<?php

declare(strict_types=1);

use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessService;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;

if (PHP_SAPI !== 'cli' || $argc !== 2) {
    fwrite(STDERR, "Usage: php bin/v2-call-plan-readiness.php <device-uuid>\n");
    exit(2);
}

$deviceId = $argv[1];

if (
    !is_string($deviceId)
    || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $deviceId) !== 1
) {
    fwrite(STDERR, "Invalid device ID.\n");
    exit(2);
}

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Dependencies unavailable.\n");
    exit(2);
}

require $autoload;

try {
    $config = Config::load($root);

    if ($config->deploymentProfile() !== DeploymentProfile::Appliance) {
        throw new RuntimeException('Not an appliance.');
    }

    $databaseConfig = $config->get('database');

    if (!is_array($databaseConfig)) {
        throw new RuntimeException('Database unavailable.');
    }

    $database = ConnectionFactory::create($databaseConfig);
    $catalog = new MariaDbDeviceCatalogRepository($database);
    $resolver = new DeviceCallPlanResolver(
        $catalog,
        new LocationRepository($database),
        new MariaDbUnitCallTargetRepository($database),
        new DirectSipTelephonyAdapter()
    );

    // No production firmware-specific vendor approval has been registered.
    $report = (new CallPlanReadinessService($resolver, $catalog))->inspect($deviceId);

    echo 'Read-only readiness: ' . $report->status->value . PHP_EOL;
    echo 'SIP destination count: ' . $report->destinationCount . PHP_EOL;
    echo 'Desired-state fingerprint: ' . ($report->fingerprint ?? 'unavailable') . PHP_EOL;
    echo "NO vendor file generated; NO device accessed.\n";
} catch (Throwable) {
    fwrite(STDERR, "Readiness inspection unavailable.\n");
    exit(1);
}
