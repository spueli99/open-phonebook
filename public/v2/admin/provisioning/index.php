<?php

declare(strict_types=1);

use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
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

try {
    $runtime = WebRuntime::boot($projectRoot);
} catch (Throwable) {
    http_response_code(503);
    exit;
}

$user = $runtime->userSession->user();

if ($user === null) {
    http_response_code(401);
    exit;
}

if (
    $runtime->config->deploymentProfile() !== DeploymentProfile::Appliance
    || $runtime->config->get('provisioning.enabled') !== true
) {
    http_response_code(404);
    exit;
}

if (!(new Authorization())->allows($user, Permission::ManageProvisioning)) {
    http_response_code(403);
    exit;
}

if (!Request::isHttps()) {
    http_response_code(403);
    exit;
}

if (!in_array(($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

$repository = new MariaDbProvisioningRepository($runtime->database);
$credentials = new DeviceCredentialService(
    $repository,
    new MariaDbDeviceCatalogRepository($runtime->database)
);
$issued = null;
$message = '';
$deviceId = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    $deviceId = Request::postString('device_id');
    $action = Request::postString('action');

    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $deviceId) !== 1) {
        http_response_code(400);
        exit;
    }

    try {
        switch ($action) {
            case 'issue':
                $issued = $credentials->issue($deviceId);
                $message = 'New credential issued. Store the password now; it will not be shown again.';
                break;

            case 'revoke':
                $credentials->revoke($deviceId);
                $message = 'Device credential revoked.';
                break;

            case 'publish':
                $profile = new ProvisioningProfile(
                    $deviceId,
                    Request::postString('revision'),
                    ['display_name' => Request::postString('display_name')]
                );
                $repository->publishProfile($profile);
                $message = 'New configuration revision published.';
                break;

            default:
                http_response_code(400);
                exit;
        }
    } catch (Throwable) {
        http_response_code(400);
        $message = 'Action failed. Verify device approval, revision and input.';
    }
}

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$csrf = $escape(CsrfToken::issue());
$deviceId = $escape($deviceId);

echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>v0.2 Provisioning Administration</title>'
    . '<style>body{font-family:system-ui;margin:2rem auto;max-width:45rem;padding:0 1rem}'
    . 'label{display:block;margin:1rem 0}input{width:100%;padding:.55rem;box-sizing:border-box}'
    . 'button{padding:.55rem .9rem;margin:.25rem}section{border:1px solid #999;padding:1rem;margin:1rem 0}'
    . '.secret{overflow-wrap:anywhere;background:#eee;color:#111;padding:1rem}</style></head><body>'
    . '<h1>Provisioning administration · v0.2 pilot</h1>'
    . '<p>System administrator only. HTTPS required. No production vendor templates yet.</p>'
    . '<p role="status">' . $escape($message) . '</p>'
    . '<form method="post"><input type="hidden" name="csrf" value="' . $csrf . '">'
    . '<label>Device ID<input required name="device_id" value="' . $deviceId . '"></label>'
    . '<section><h2>Device credential</h2>'
    . '<button name="action" value="issue" type="submit">Issue / rotate credential</button>'
    . '<button name="action" value="revoke" type="submit">Revoke credential</button>'
    . '</section><section><h2>Configuration revision</h2>'
    . '<label>Revision<input name="revision" maxlength="64" placeholder="rev-001"></label>'
    . '<label>Display name<input name="display_name" maxlength="160" placeholder="WE08"></label>'
    . '<button name="action" value="publish" type="submit">Publish revision</button>'
    . '</section></form>';

if ($issued !== null) {
    echo '<section class="secret"><h2>One-time device credential</h2>'
        . '<p>Username: <code>' . $escape($issued->username) . '</code></p>'
        . '<p>Password: <code>' . $escape($issued->password) . '</code></p>'
        . '<p>Save securely. Refreshing this page will not reproduce the credential.</p></section>';
}

echo '</body></html>';
