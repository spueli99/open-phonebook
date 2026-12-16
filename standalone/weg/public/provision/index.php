<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\BasicDeviceCredentials;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\DeviceRequestLimiter;
use OpenPhonebook\V2\Provisioning\PolicyGatedProvisioningService;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use OpenPhonebook\V2\Provisioning\YealinkT54wBuildingAdapter;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Config;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;

$root = dirname(__DIR__, 2);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit;
}

require $autoload;
SecurityHeaders::sendPrivate();
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

try {
    $config = LocalV2Config::load($root);

    $https = Request::isHttps();

    if (!$https && !$config->allowHttpProvisioning()) {
        http_response_code(403);
        exit;
    }

    $app = LocalV2Appliance::boot($root);
    $limiter = new DeviceRequestLimiter($app->database, $config->key());
    $ip = Request::clientIp();

    if ($limiter->isBlocked($ip)) {
        http_response_code(429);
        header('Retry-After: 900');
        exit;
    }

    $basic = BasicDeviceCredentials::read($_SERVER);
    $repositories = new LocalV2RepositoryFactory($app->database);
    $catalog = $repositories->catalog();
    $device = $basic === null ? null : $catalog->findDevice($basic['username']);

    if ($device === null) {
        $limiter->fail($ip);
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="WEG Device Provisioning"');
        exit;
    }

    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
    $name = is_string($path) ? basename($path) : '';

    if (!(new VendorProvisioningFilenameResolver())->matches($device->identity, $name)) {
        $limiter->fail($ip);
        http_response_code(404);
        exit;
    }

    // Only the safe label-only Yealink lab adapter exists today. There is NO
    // real 2N/Fanvil/SIP-account/door-release renderer in this delivery route.
    $adapters = [];

    if ($config->allowYealinkLab()) {
        $adapters[] = new YealinkT54wBuildingAdapter(
            $catalog,
            new BuildingDoorProfileRepository($app->database, $config->key())
        );
    }

    $credentials = new DeviceCredentialService($repositories->provisioning(), $catalog);
    $delivery = new PolicyGatedProvisioningService(
        $catalog,
        $repositories->policies(),
        new ProvisioningDeliveryService(
            $credentials,
            $catalog,
            $repositories->provisioning(),
            new ProvisioningTransportPolicy($config->allowHttpProvisioning()),
            $adapters
        )
    );

    try {
        $artifact = $delivery->fetch(
            $basic['username'],
            $basic['password'],
            $https ? 'https://localhost/provision/' : 'http://localhost/provision/'
        );
    } catch (Throwable) {
        $limiter->fail($ip);
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="WEG Device Provisioning"');
        exit;
    }

    $limiter->clear($ip);
    header('Content-Type: ' . $artifact->contentType);
    header('X-Content-Type-Options: nosniff');
    echo $artifact->content;
} catch (Throwable) {
    http_response_code(503);
}
