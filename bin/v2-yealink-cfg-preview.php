<?php

declare(strict_types=1);

use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\YealinkT54wDirectSipLabRenderer;
use OpenPhonebook\V2\Storage\SqliteV2ConnectionFactory;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\SqliteUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;

if (
    PHP_SAPI !== 'cli'
    || $argc !== 3
    || !in_array($argv[1], ['--mariadb', '--sqlite'], true)
) {
    fwrite(STDERR, "Usage: php bin/v2-yealink-cfg-preview.php --mariadb DEVICE_UUID\n");
    fwrite(STDERR, "   or: php bin/v2-yealink-cfg-preview.php --sqlite /private/path/preview.sqlite:DEVICE_UUID\n");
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
    if ($argv[1] === '--mariadb') {
        $deviceId = $argv[2];
        $config = Config::load($root);

        if ($config->deploymentProfile() !== DeploymentProfile::Appliance) {
            throw new RuntimeException('Not a local appliance.');
        }

        $settings = $config->get('database');

        if (!is_array($settings)) {
            throw new RuntimeException('Database unavailable.');
        }

        $database = ConnectionFactory::create($settings);
        $catalog = new MariaDbDeviceCatalogRepository($database);
        $targets = new MariaDbUnitCallTargetRepository($database);
    } else {
        $delimiter = strrpos($argv[2], ':');

        if ($delimiter === false) {
            throw new RuntimeException('SQLite path and device ID are required.');
        }

        $path = substr($argv[2], 0, $delimiter);
        $deviceId = substr($argv[2], $delimiter + 1);

        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException('Existing private SQLite file is required.');
        }

        $database = SqliteV2ConnectionFactory::file($path);
        $catalog = new SqliteDeviceCatalogRepository($database);
        $targets = new SqliteUnitCallTargetRepository($database);
    }

    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $deviceId) !== 1) {
        throw new RuntimeException('Invalid UUID.');
    }

    $device = $catalog->findDevice($deviceId);
    $plan = (new DeviceCallPlanResolver(
        $catalog,
        new LocationRepository($database),
        $targets,
        new DirectSipTelephonyAdapter()
    ))->resolve($deviceId);

    if ($device === null || $plan === null) {
        throw new RuntimeException('Device call plan not eligible.');
    }

    $model = $catalog->findModel($device->deviceModelId);

    if (
        $model === null
        || $model->manufacturer !== $device->identity->manufacturer
        || $model->model !== $device->identity->model
    ) {
        throw new RuntimeException('Invalid model.');
    }

    $capabilities = $catalog->capabilities($model->id);

    if (
        ($capabilities[DeviceCapability::DirectSip->value] ?? null)
            !== CapabilityVerification::DeviceTested
        || (
            count($plan->destinationUris) > 1
            && ($capabilities[DeviceCapability::MultipleCallTargets->value] ?? null)
                !== CapabilityVerification::DeviceTested
        )
    ) {
        throw new RuntimeException('Unverified device SIP capability.');
    }

    $artifact = (new YealinkT54wDirectSipLabRenderer())->render(
        $plan,
        $model->firmwareProfile,
        $device->displayName
    );
    fwrite(STDERR, "OFFLINE LAB ONLY. Not proven on hardware. Do not serve to phones.\n");
    echo $artifact->content;
} catch (Throwable) {
    fwrite(STDERR, "Yealink offline config preview unavailable.\n");
    exit(1);
}
