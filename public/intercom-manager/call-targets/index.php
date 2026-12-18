<?php

declare(strict_types=1);

use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Security\Session;
use OpenPhonebook\V2\Admin\UnitCallPlanAdminView;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Telephony\UnitCallTargetFormParser;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;

$root = dirname(__DIR__, 3);
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    exit;
}
require $root . '/vendor/autoload.php';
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
    $id = $_SESSION['intercom_manager_admin_id'] ?? null;
    $epoch = $_SESSION['intercom_manager_admin_epoch'] ?? null;
    if (
        !is_int($id) || !is_int($epoch)
        || !$app->authentication->sessionValid($id, $epoch)
    ) {
        header('Location: /intercom-manager/', true, 302);
        exit;
    }

    $repos = new LocalV2RepositoryFactory($app->database);
    $overview = $repos->overview()->load();
    $unitId = $method === 'POST'
        ? Request::postPositiveInt('unit_id')
        : Request::getPositiveInt('unit_id');

    $valid = false;
    foreach ($overview->units as $unit) {
        if ($unit->id !== $unitId || !$unit->isActive) {
            continue;
        }
        foreach ($overview->buildings as $building) {
            if ($building->id !== $unit->buildingId || !$building->isActive) {
                continue;
            }
            foreach ($overview->sites as $site) {
                if ($site->id === $building->siteId && $site->isActive) {
                    $valid = true;
                }
            }
        }
    }

    if ($unitId > 0 && !$valid) {
        http_response_code(404);
        exit;
    }

    if ($method === 'POST') {
        if (!CsrfToken::verify(Request::postString('csrf'))) {
            http_response_code(403);
            exit;
        }
        if (!$valid) {
            http_response_code(400);
            exit;
        }

        $result = 'error';
        try {
            $action = Request::postString('action');
            if ($action === 'save') {
                $plan = (new UnitCallTargetFormParser())->parse($unitId, $_POST);
                $repos->callTargets()->save($plan, $id);
                $result = 'saved';
            } elseif ($action === 'clear') {
                $repos->callTargets()->clearForUnit($unitId, $id);
                $result = 'cleared';
            }
        } catch (Throwable) {
            // Do not leak submitted phone numbers or SQL errors in messages.
            $result = 'error';
        }
        header('Location: /intercom-manager/call-targets/?unit_id=' . $unitId . '&result=' . $result, true, 303);
        exit;
    }

    $notice = match (Request::getString('result')) {
        'saved' => 'Rufziele gespeichert.',
        'cleared' => 'Rufziele entfernt.',
        'error' => 'Speichern nicht möglich. Eingaben und Freigabe prüfen.',
        default => '',
    };
    echo UnitCallPlanAdminView::render(
        $overview,
        $valid ? $repos->callTargets()->findForUnit($unitId) : null,
        $valid ? $unitId : 0,
        CsrfToken::issue(),
        $notice
    );
} catch (Throwable) {
    http_response_code(503);
    echo 'Wohnungsverwaltung nicht verfügbar.';
}
