<?php

declare(strict_types=1);

use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\V2\Admin\DeviceEnrollmentPolicyAdminView;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceEnrollmentPolicyRepository;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use OpenPhonebook\Web\WebRuntime;

$projectRoot = dirname(__DIR__, 4);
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

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

try {
    $overview = (new MariaDbAdminOverviewRepository($runtime->database))->load();
    $catalog = new MariaDbDeviceCatalogRepository($runtime->database);
    $policies = new MariaDbDeviceEnrollmentPolicyRepository($runtime->database);
} catch (Throwable) {
    http_response_code(503);
    exit;
}

$buildingId = $method === 'POST'
    ? Request::postPositiveInt('building_id')
    : Request::getPositiveInt('building_id');
$modelId = $method === 'POST'
    ? Request::postString('model_id')
    : Request::getString('model_id');

$knownBuilding = false;
$knownModel = false;

foreach ($overview->buildings as $building) {
    if ($building->id === $buildingId && $building->isActive) {
        $knownBuilding = true;
        break;
    }
}

foreach ($overview->models as $model) {
    if ($model->id === $modelId) {
        $knownModel = true;
        break;
    }
}

if (($buildingId > 0 && !$knownBuilding) || ($modelId !== '' && !$knownModel)) {
    http_response_code(404);
    exit;
}

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    $status = 'error';
    $mode = Request::postString('mode');

    if (!$knownBuilding || !$knownModel || !in_array($mode, ['manual', 'trusted'], true)) {
        http_response_code(400);
        exit;
    }

    try {
        $enabled = $mode === 'trusted';
        $model = $catalog->findModel($modelId);

        if ($model === null) {
            throw new InvalidArgumentException('Unknown model.');
        }

        if ($enabled) {
            $capabilities = $catalog->capabilities($model->id);

            if (
                $model->firmwareProfile === ''
                || (
                    ($capabilities[DeviceCapability::HttpProvisioning->value] ?? null)
                        !== CapabilityVerification::DeviceTested
                    && ($capabilities[DeviceCapability::HttpsProvisioning->value] ?? null)
                        !== CapabilityVerification::DeviceTested
                )
            ) {
                throw new InvalidArgumentException('Provisioning not hardware verified.');
            }
        }

        $policies->setAutoApproval($buildingId, $modelId, $enabled, $user->id);
        $status = 'saved';
    } catch (Throwable) {
        $status = 'error';
    }

    header(
        'Location: /v2/admin/enrollment/?building_id=' . $buildingId
            . '&model_id=' . rawurlencode($modelId) . '&result=' . $status,
        true,
        303
    );
    exit;
}

$message = match (Request::getString('result')) {
    'saved' => 'Zentrale Freigaberichtlinie gespeichert und protokolliert.',
    'error' => 'Richtlinie nicht gespeichert: Modell, Firmware und getestete Provisionierung prüfen.',
    default => '',
};

try {
    echo DeviceEnrollmentPolicyAdminView::render(
        $overview,
        CsrfToken::issue(),
        $knownBuilding ? $buildingId : 0,
        $knownModel ? $modelId : '',
        $knownBuilding && $knownModel && $policies->allowsAutoApproval($buildingId, $modelId),
        $message
    );
} catch (Throwable) {
    http_response_code(503);
    echo 'Administration temporarily unavailable.';
}
