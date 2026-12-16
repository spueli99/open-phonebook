<?php

declare(strict_types=1);

use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\V2\Admin\DeviceBatchEnrollmentAdminView;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Devices\TrustedDeviceBatchEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use OpenPhonebook\Web\WebRuntime;

$root = dirname(__DIR__, 5);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit;
}

require $autoload;
SecurityHeaders::sendHtml();

if (!(new InstallationState($root . '/storage/installed.lock'))->isInstalled()) {
    http_response_code(503);
    exit;
}

try {
    $runtime = WebRuntime::boot($root);
} catch (Throwable) {
    http_response_code(503);
    exit;
}

if (
    $runtime->config->deploymentProfile() !== DeploymentProfile::Appliance
    || $runtime->config->get('v2.admin_enabled') !== true
) {
    http_response_code(404);
    exit;
}

if (!Request::isHttps()) {
    http_response_code(403);
    exit;
}

$user = $runtime->userSession->user();

if ($user === null) {
    header('Location: /login/', true, 302);
    exit;
}

if (!(new Authorization())->allows($user, Permission::ManageProvisioning)) {
    http_response_code(403);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

try {
    $overview = (new MariaDbAdminOverviewRepository($runtime->database))->load();
} catch (Throwable) {
    http_response_code(503);
    exit;
}

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    $status = 'error';
    $registered = 0;
    $approved = 0;

    try {
        $catalog = new MariaDbDeviceCatalogRepository($runtime->database);
        $locations = new LocationRepository($runtime->database);
        $management = new DeviceManagementService($catalog, $locations);
        $enrollment = new TrustedDeviceEnrollmentService(
            $management,
            $catalog,
            $locations,
            new MariaDbDeviceEnrollmentPolicyRepository($runtime->database)
        );
        $batch = new TrustedDeviceBatchEnrollmentService(
            $runtime->database,
            $catalog,
            $locations,
            $enrollment
        );
        $result = $batch->register(
            Request::postPositiveInt('building_id'),
            Request::postString('model_id'),
            Request::postString('entries'),
            $user->id
        );
        $registered = $result->registered;
        $approved = $result->approved;
        $status = 'imported';
    } catch (Throwable) {
        // Never echo raw rows, MACs, residents, or database exceptions.
        $status = 'error';
    }

    header(
        'Location: /v2/admin/enrollment/batch/?result=' . $status
            . '&registered=' . $registered . '&approved=' . $approved,
        true,
        303
    );
    exit;
}

$message = match (Request::getString('result')) {
    'imported' => sprintf(
        '%d Geräte erfasst, davon %d automatisch freigegeben.',
        min(100, Request::getPositiveInt('registered')),
        min(100, Request::getPositiveInt('approved'))
    ),
    'error' => 'Keine Geräte übernommen. Gebäude, Modell, Wohnungscodes und MAC-Adressen prüfen.',
    default => '',
};

echo DeviceBatchEnrollmentAdminView::render($overview, CsrfToken::issue(), $message);
