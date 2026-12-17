<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\BasicDeviceCredentials;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\SqliteProvisioningRepository;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use OpenPhonebook\V2\Provisioning\TwoNEncryptedTemplateVault;
use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2Config;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;

$root = dirname(__DIR__, 4);
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    exit;
}
require $root . '/vendor/autoload.php';

SecurityHeaders::sendPrivate();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

try {
    $settings = LocalV2Config::load($root);

    if (!$settings->twoNProvisioningEnabled()) {
        http_response_code(404);
        exit;
    }

    if (!Request::isHttps() && !$settings->twoNAllowHttp()) {
        http_response_code(403);
        exit;
    }

    $app = LocalV2Appliance::boot($root);
    $repos = new LocalV2RepositoryFactory($app->database);
    $credentials = BasicDeviceCredentials::read($_SERVER);
    $catalog = $repos->catalog();
    $provisioning = $settings->driver() === 'sqlite'
        ? new SqliteProvisioningRepository($app->database)
        : new MariaDbProvisioningRepository($app->database);
    $service = new DeviceCredentialService($provisioning, $catalog);

    if (
        $credentials === null
        || !$service->authenticate($credentials['username'], $credentials['password'])
    ) {
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="Open Phonebook 2N"');
        exit;
    }

    $device = $catalog->findDevice($credentials['username']);
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;

    if (
        $device === null
        || $device->identity->manufacturer !== '2N'
        || $device->identity->model !== 'IP Verso 2.0'
        || !is_string($path)
        || !(new VendorProvisioningFilenameResolver())->matches(
            $device->identity,
            basename($path)
        )
    ) {
        http_response_code(404);
        exit;
    }

    // Only the authenticated device's MAC-specific file is delivered.
    // Common/firmware requests intentionally return 404 until validated on hardware.
    $plan = (new TwoNBuildingCallPlan($repos->callTargets()))->forDoor(
        $repos->overview()->load(),
        $device->identity->deviceId
    );
    $vault = new TwoNEncryptedTemplateVault(
        $root . '/storage/v2-private/2n',
        $settings->key()
    );
    $original = $vault->load($device->identity->deviceId, $device->displayName);
    $output = (new TwoNVerso2OfflineDirectoryEditor())->render(
        $original,
        $plan,
        $device->displayName
    );

    header('Content-Type: application/xml; charset=utf-8');
    echo $output;
} catch (Throwable) {
    // No errors, XML, credentials, identifiers or private configuration in output.
    http_response_code(404);
}
