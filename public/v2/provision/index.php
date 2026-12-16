<?php

declare(strict_types=1);

use OpenPhonebook\Clock\SystemClock;
use OpenPhonebook\Config\Config;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Devices\DeviceRequestAttemptRepository;
use OpenPhonebook\Devices\DeviceRequestThrottle;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\BasicDeviceCredentials;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\PilotProbeAdapter;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use OpenPhonebook\V2\Provisioning\YealinkT42uProvisioningAdapter;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use Throwable;

SecurityHeaders::sendPrivate();
header('X-Frame-Options: DENY');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$projectRoot = dirname(__DIR__, 3);
$autoload = $projectRoot . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit;
}

require $autoload;

try {
    $config = Config::load($projectRoot);

    if (
        $config->deploymentProfile() !== DeploymentProfile::Appliance
        || $config->get('provisioning.enabled') !== true
    ) {
        http_response_code(404);
        exit;
    }

    $isHttps = Request::isHttps();

    if (!$isHttps && $config->get('provisioning.allow_http') !== true) {
        http_response_code(403);
        exit;
    }

    $key = $config->get('app.key');
    $databaseConfig = $config->get('database');

    if (!is_string($key) || strlen($key) < 32 || !is_array($databaseConfig)) {
        throw new RuntimeException('Invalid appliance configuration.');
    }

    $database = ConnectionFactory::create($databaseConfig);
    $throttle = new DeviceRequestThrottle(
        new DeviceRequestAttemptRepository($database),
        $key,
        new SystemClock()
    );
    $ip = Request::clientIp();
    $endpoint = 'v2-provision';

    if ($throttle->isBlocked($endpoint, $ip)) {
        http_response_code(429);
        header('Retry-After: 900');
        exit;
    }

    $basic = BasicDeviceCredentials::read($_SERVER);
    $devices = new MariaDbDeviceCatalogRepository($database);
    $repository = new MariaDbProvisioningRepository($database);
    $credentials = new DeviceCredentialService($repository, $devices);

    if (
        $basic === null
        || !$credentials->authenticate($basic['username'], $basic['password'])
    ) {
        $throttle->registerFailure($endpoint, $ip);
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="Open Phonebook Provisioning"');
        exit;
    }

    $identity = $devices->findDevice($basic['username'])?->identity;
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;

    if ($identity === null || !is_string($path)) {
        http_response_code(404);
        exit;
    }

    $requestedFile = basename($path);
    $probeRequest = $requestedFile === 'provision' || $requestedFile === 'index.php';

    if (
        $probeRequest
            ? ($identity->manufacturer !== 'Open Phonebook Test'
                || $identity->model !== 'Provisioning Probe')
            : !(new VendorProvisioningFilenameResolver())->matches($identity, $requestedFile)
    ) {
        http_response_code(404);
        exit;
    }

    $adapters = [new PilotProbeAdapter()];

    if ($config->get('provisioning.allow_yealink_t42u_lab') === true) {
        $adapters[] = new YealinkT42uProvisioningAdapter();
    }

    $service = new ProvisioningDeliveryService(
        $credentials,
        $devices,
        $repository,
        new ProvisioningTransportPolicy($config->get('provisioning.allow_http') === true),
        $adapters
    );

    try {
        $artifact = $service->fetch(
            $basic['username'],
            $basic['password'],
            $isHttps ? 'https://localhost/v2/provision/' : 'http://localhost/v2/provision/'
        );
    } catch (Throwable) {
        http_response_code(404);
        exit;
    }

    $throttle->clear($endpoint, $ip);
    header('Content-Type: ' . $artifact->contentType);
    echo $artifact->content;
} catch (Throwable) {
    http_response_code(503);
}
