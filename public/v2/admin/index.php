<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\V2\Admin\AdminDashboardView;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use OpenPhonebook\Web\WebRuntime;
use Throwable;

$projectRoot = dirname(__DIR__, 3);
$autoload = $projectRoot . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit;
}

require $autoload;
SecurityHeaders::sendHtml();

if (!(new InstallationState($projectRoot . '/storage/installed.lock'))->isInstalled()) {
    http_response_code(503);
    exit;
}

try {
    $runtime = WebRuntime::boot($projectRoot);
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

if ($method !== 'GET' && $method !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

$catalog = new MariaDbDeviceCatalogRepository($runtime->database);
$management = new DeviceManagementService($catalog, new LocationRepository($runtime->database));

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    $status = 'error';

    try {
        $action = Request::postString('action');

        if ($action === 'add_model') {
            $catalog->addModel(new DeviceModel(
                UuidV4::generate(),
                Request::postString('manufacturer'),
                Request::postString('model'),
                Request::postString('firmware_profile')
            ));
            $status = 'model-added';
        } elseif ($action === 'register') {
            $model = $catalog->findModel(Request::postString('model_id'));
            $building = Request::postPositiveInt('building_id');
            $unit = Request::postPositiveInt('unit_id');
            $name = Request::postString('display_name');

            if ($model === null || $building < 1 || mb_strlen($name) > 160) {
                throw new InvalidArgumentException('Invalid device or location.');
            }

            $device = new ManagedDevice(
                new DeviceIdentity(
                    UuidV4::generate(),
                    $model->manufacturer,
                    $model->model,
                    Request::postString('mac_address')
                ),
                $model->id,
                $unit > 0 ? $unit : null,
                $name,
                true,
                $building
            );
            $registered = (new TrustedDeviceEnrollmentService(
                $management,
                $catalog,
                new LocationRepository($runtime->database),
                new MariaDbDeviceEnrollmentPolicyRepository($runtime->database)
            ))->register($device);
            $status = $registered->status === DeviceLifecycleStatus::Approved
                ? 'device-auto-approved' : 'device-added';
        } elseif ($action === 'transition') {
            $next = DeviceLifecycleStatus::tryFrom(Request::postString('status'));

            if ($next === null || $next === DeviceLifecycleStatus::Retired) {
                throw new InvalidArgumentException('Invalid lifecycle action.');
            }

            $management->transition(Request::postString('device_id'), $next);
            $status = 'status-updated';
        }
    } catch (Throwable) {
        // Never leak database errors, inventory identifiers or credentials to the browser.
        $status = 'error';
    }

    header('Location: /v2/admin/?result=' . $status, true, 303);
    exit;
}

$result = Request::getString('result');
$message = match ($result) {
    'model-added' => 'Gerätemodell hinzugefügt.',
    'device-added' => 'Gerät erfasst. Eine manuelle Freigabe ist weiterhin möglich.',
    'device-auto-approved' => 'Gerät anhand der zentralen Richtlinie automatisch freigegeben.',
    'status-updated' => 'Gerätestatus aktualisiert.',
    'error' => 'Änderung nicht durchgeführt. Bitte Eingaben und Berechtigung prüfen.',
    default => '',
};

try {
    $overview = (new MariaDbAdminOverviewRepository($runtime->database))->load();
    echo AdminDashboardView::render($overview, CsrfToken::issue(), $message);
} catch (Throwable) {
    http_response_code(503);
    echo 'Administration temporarily unavailable.';
}
