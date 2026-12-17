<?php

declare(strict_types=1);

use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Admin\UnitCallPlanAdminView;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
use OpenPhonebook\V2\Telephony\PhoneDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use OpenPhonebook\Web\WebRuntime;
use Throwable;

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
    $repository = new MariaDbUnitCallTargetRepository($runtime->database);
} catch (Throwable) {
    http_response_code(503);
    exit;
}

$unitId = $method === 'POST'
    ? Request::postPositiveInt('unit_id')
    : Request::getPositiveInt('unit_id');
$unitIsActive = false;

foreach ($overview->units as $unit) {
    if ($unit->id === $unitId && $unit->isActive) {
        $unitIsActive = true;
        break;
    }
}

if ($unitId > 0 && !$unitIsActive) {
    http_response_code(404);
    exit;
}

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    if (!$unitIsActive) {
        http_response_code(400);
        exit;
    }

    $status = 'error';

    try {
        $action = Request::postString('action');

        if ($action === 'save') {
            $users = $_POST['sip_users'] ?? null;
            $hosts = $_POST['sip_hosts'] ?? null;

            if (!is_array($users) || !is_array($hosts) || count($users) !== 4 || count($hosts) !== 4) {
                throw new InvalidArgumentException('Invalid SIP endpoint form.');
            }

            $destinations = [];

            for ($index = 0; $index < 4; $index++) {
                $userPart = $users[$index] ?? null;
                $hostPart = $hosts[$index] ?? null;
                if (
                    !is_string($userPart) || !is_string($hostPart)
                    || strlen($userPart) > 64 || strlen($hostPart) > 259
                ) {
                    throw new InvalidArgumentException('Invalid endpoint.');
                }

                $userPart = trim($userPart);
                $hostPart = trim($hostPart);
                if ($userPart === '' && $hostPart === '') {
                    continue;
                }

                if ($userPart === '' || $hostPart === '') {
                    throw new InvalidArgumentException('SIP ID and host are both required.');
                }

                $destinations[] = new DirectSipDestination('sip:' . $userPart . '@' . $hostPart);
            }

            $numbers = $_POST['phone_numbers'] ?? null;
            $accounts = $_POST['phone_accounts'] ?? null;

            if (!is_array($numbers) || !is_array($accounts) || count($numbers) !== 2 || count($accounts) !== 2) {
                throw new InvalidArgumentException('Invalid external phone form.');
            }

            $phoneDestinations = [];
            for ($index = 0; $index < 2; $index++) {
                $number = $numbers[$index] ?? null;
                $account = $accounts[$index] ?? null;
                if (
                    !is_string($number)
                    || strlen($number) > 25
                    || !is_string($account)
                    || !in_array($account, ['2', '3', '4'], true)
                ) {
                    throw new InvalidArgumentException('Invalid phone number or SIP account.');
                }

                $number = trim($number);
                if ($number === '') {
                    continue;
                }

                $phoneDestinations[] = new PhoneDestination($number, (int) $account);
            }

            $repository->save(new UnitCallTargets($unitId, $destinations, $phoneDestinations), $user->id);
            $status = 'saved';
        } elseif ($action === 'clear') {
            $repository->clearForUnit($unitId, $user->id);
            $status = 'cleared';
        }
    } catch (Throwable) {
        // Do not leak database data or invalid input back into the response.
        $status = 'error';
    }

    header(
        'Location: /v2/admin/call-targets/?unit_id=' . $unitId . '&result=' . $status,
        true,
        303
    );
    exit;
}

$message = match (Request::getString('result')) {
    'saved' => 'Rufziele gespeichert und Änderung protokolliert.',
    'cleared' => 'Rufziele entfernt und Änderung protokolliert.',
    'error' => 'Änderung fehlgeschlagen. Rufziele und Berechtigung prüfen.',
    default => '',
};

try {
    $targets = $unitIsActive ? $repository->findForUnit($unitId) : null;
    echo UnitCallPlanAdminView::render(
        $overview,
        $targets,
        $unitIsActive ? $unitId : 0,
        CsrfToken::issue(),
        $message
    );
} catch (Throwable) {
    http_response_code(503);
    echo 'Administration temporarily unavailable.';
}
