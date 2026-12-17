<?php

declare(strict_types=1);

use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\Security\Session;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlanService;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Storage\LocalV2Config;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessService;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Admin\SqliteLocalAdminActions;
use OpenPhonebook\V2\Admin\SqliteLocalAdminView;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;

$root = dirname(__DIR__, 2);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    exit;
}

require $autoload;
SecurityHeaders::sendHtml();
header('Cache-Control: no-store, private');

if (!Request::isHttps()) {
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
    $app = LocalV2Appliance::boot($root);
    Session::start(true);
    $token = CsrfToken::issue();

    $id = $_SESSION['weg_intercom_admin_id'] ?? null;
    $epoch = $_SESSION['weg_intercom_admin_epoch'] ?? null;
    $authenticated = is_int($id) && is_int($epoch)
        && $app->authentication->sessionValid($id, $epoch);

    if ($method === 'POST' && !CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    if (!$authenticated) {
        unset($_SESSION['weg_intercom_admin_id'], $_SESSION['weg_intercom_admin_epoch']);

        if ($method === 'POST' && Request::postString('action') === 'login') {
            $login = $app->authentication->authenticate(
                Request::postString('username'),
                Request::postPassword('password'),
                Request::clientIp()
            );

            if ($login !== null) {
                Session::regenerate();
                $_SESSION['weg_intercom_admin_id'] = $login['id'];
                $_SESSION['weg_intercom_admin_epoch'] = $login['epoch'];
                CsrfToken::rotate();
                header('Location: /admin/', true, 303);
                exit;
            }

            http_response_code(401);
        }

        $error = $method === 'POST' ? '<p role="alert">Anmeldung fehlgeschlagen.</p>' : '';

        echo '<!doctype html><html lang="de"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>WEG Intercom Manager – Anmeldung</title>'
            . '<link rel="stylesheet" href="/assets/admin.css"></head><body class="weg-auth">'
            . '<main class="auth-panel"><div class="eyebrow">WEG 13180 · ADMINISTRATION</div>'
            . '<h1>WEG Intercom Manager</h1>'
            . '<p>Lokale Geräteverwaltung und Provisionierung</p>'
            . $error
            . '<form class="auth-form" method="post" action="/admin/">'
            . '<input type="hidden" name="action" value="login">'
            . '<input type="hidden" name="csrf" value="' . $token . '">'
            . '<label>Benutzername<input autocomplete="username" name="username" required></label>'
            . '<label>Passwort<input type="password" autocomplete="current-password" '
            . 'name="password" required></label>'
            . '<button type="submit">Anmelden</button></form></main></body></html>';
        exit;
    }

    if ($method === 'POST') {
        if (Request::postString('action') === 'logout') {
            unset($_SESSION['weg_intercom_admin_id'], $_SESSION['weg_intercom_admin_epoch']);
            Session::regenerate();
            CsrfToken::rotate();
            header('Location: /admin/', true, 303);
            exit;
        }

        try {
            $notice = (new SqliteLocalAdminActions($app->database, LocalV2Config::load($root)->key()))->execute(
                Request::postString('action'),
                $id
            );
        } catch (Throwable) {
            $notice = 'Änderung nicht gespeichert. Bitte Eingaben und Freigabe prüfen.';
        }

        $_SESSION['weg_intercom_flash'] = $notice;
        header('Location: /admin/', true, 303);
        exit;
    }

    $flash = $_SESSION['weg_intercom_flash'] ?? '';
    unset($_SESSION['weg_intercom_flash']);

    $repositories = new LocalV2RepositoryFactory($app->database);
    $overview = $repositories->overview()->load();
    $states = [];

    foreach ($overview->models as $model) {
        $verified = [];

        foreach ($repositories->catalog()->capabilities($model->id) as $capability => $status) {
            if ($status === CapabilityVerification::DeviceTested) {
                $verified[] = $capability;
            }
        }

        $states[$model->id] = [
            'approved' => $repositories->policies()->allowsAutoApproval($model->id),
            'tested' => $verified,
        ];
    }

    $twoN = new TwoNBuildingCallPlanService(
        new LocationRepository($app->database),
        $repositories->callTargets()
    );
    $twoNPlans = [];

    foreach ($overview->buildings as $building) {
        $twoNPlans[] = $twoN->forBuilding($building->id);
    }

    $locations = new LocationRepository($app->database);
    $catalog = $repositories->catalog();
    $policies = $repositories->policies();
    $provisioning = $repositories->provisioning();
    $readiness = new CallPlanReadinessService(
        new DeviceCallPlanResolver(
            $catalog,
            $locations,
            $repositories->callTargets(),
            new DirectSipTelephonyAdapter()
        ),
        $catalog
    );
    $fanvil = [];
    $yealink = [];

    foreach ($overview->devices as $device) {
        $isFanvil = $device->identity->manufacturer === 'Fanvil'
            && $device->identity->model === 'i506W';
        $isYealink = $device->identity->manufacturer === 'Yealink'
            && $device->identity->model === 'SIP-T54W';

        if (!$isFanvil && !$isYealink) {
            continue;
        }

        $model = $catalog->findModel($device->deviceModelId);
        $unit = $device->unitId === null ? null : $locations->findUnit($device->unitId);
        $status = $readiness->inspect($device->identity->deviceId);
        $details = [
            'name' => $device->displayName,
            'mac' => $device->identity->macAddress,
            'unit' => $unit?->code ?? $unit?->name ?? 'Keine Wohnung',
            'firmware' => $model?->firmwareProfile ?: 'Noch nicht hinterlegt',
            'call_plan' => $status->status->value,
            'destinations' => $status->destinationCount,
            'approved' => $policies->allowsAutoApproval($device->deviceModelId),
            'credentials' => $provisioning->credentialHash($device->identity->deviceId) !== null,
        ];

        if ($isFanvil) {
            $fanvil[] = $details;
        } else {
            $yealink[] = $details;
        }
    }

    $credentialStatus = [];

    foreach ($overview->devices as $device) {
        $credentialStatus[$device->identity->deviceId] =
            $provisioning->credentialHash($device->identity->deviceId) !== null;
    }

    $doorProfiles = new BuildingDoorProfileRepository(
        $app->database,
        LocalV2Config::load($root)->key()
    );
    $configuredDoors = [];

    foreach ($overview->buildings as $building) {
        $configuredDoors[$building->id] = $doorProfiles->configured($building->id);
    }

    echo SqliteLocalAdminView::render(
        $overview,
        $token,
        is_string($flash) ? $flash : '',
        $states,
        $twoNPlans,
        $fanvil,
        $yealink,
        $credentialStatus,
        $configuredDoors
    );
} catch (Throwable) {
    http_response_code(503);
    echo 'Local administration unavailable.';
}
