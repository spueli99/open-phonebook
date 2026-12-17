<?php

declare(strict_types=1);

use OpenPhonebook\Auth\Authorization;
use OpenPhonebook\Auth\Permission;
use OpenPhonebook\Config\DeploymentProfile;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;
use OpenPhonebook\Web\WebRuntime;

$projectRoot = dirname(__DIR__, 4);
if (!is_file($projectRoot . '/vendor/autoload.php')) {
    http_response_code(503);
    exit;
}
require $projectRoot . '/vendor/autoload.php';

SecurityHeaders::sendHtml();
header('Cache-Control: no-store, private');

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
    $callPlan = new TwoNBuildingCallPlan(new MariaDbUnitCallTargetRepository($runtime->database));
} catch (Throwable) {
    http_response_code(503);
    exit;
}

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    try {
        $deviceId = Request::postString('device_id');
        $plan = $callPlan->forDoor($overview, $deviceId);

        $file = $_FILES['reference_xml'] ?? null;
        if (
            !is_array($file)
            || ($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])
            || !is_int($file['size'] ?? null)
            || $file['size'] < 1
            || $file['size'] > 2_000_000
        ) {
            throw new InvalidArgumentException('Invalid XML source upload.');
        }

        $original = file_get_contents($file['tmp_name']);
        if (!is_string($original)) {
            throw new RuntimeException('Cannot read XML backup.');
        }

        $door = null;
        foreach ($overview->devices as $candidate) {
            if ($candidate->identity->deviceId === $deviceId) {
                $door = $candidate;
                break;
            }
        }
        if ($door === null) {
            throw new InvalidArgumentException('Door not found.');
        }

        // Reject backups from another door, even when apartment names overlap.
        $xml = (new TwoNVerso2OfflineDirectoryEditor())->render(
            $original,
            $plan,
            $door->displayName
        );

        $mac = str_replace(':', '-', $door->identity->macAddress);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="verso2-' . $mac . '.xml"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, private, max-age=0');
        echo $xml;
        exit;
    } catch (Throwable) {
        // Never echo user input, SIP targets or secrets in a response.
        http_response_code(422);
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><title>Export abgebrochen</title>'
            . '<body><main><h1>XML nicht erstellt</h1>'
            . '<p>Bitte Türfreigabe, vollständige Rufziele, Dateigröße und Originalexport prüfen.</p>'
            . '<p><a href="/v2/admin/doors/">Zurück zur Türstationsverwaltung</a></p>'
            . '</main></body></html>';
        exit;
    }
}

$doorSummary = '<section><h2>Türstationsübersicht</h2><ul>';
$doorCount = 0;
foreach ($overview->devices as $device) {
    if ($device->identity->manufacturer !== '2N' || $device->identity->model !== 'IP Verso 2.0') {
        continue;
    }

    $doorCount++;
    try {
        $targets = $callPlan->forDoor($overview, $device->identity->deviceId);
        $status = count($targets) . ' Wohnungen mit Rufzielen · XML-Export möglich';
    } catch (Throwable) {
        $status = 'Nicht bereit: Freigabe, Wohnungszuordnung oder Rufziele fehlen';
    }

    $doorSummary .= '<li><strong>' . $escape($device->displayName) . '</strong> '
        . '<span class="muted">(' . $escape($device->identity->macAddress) . ')</span>'
        . '<p>' . $escape($status) . '</p></li>';
}
if ($doorCount === 0) {
    $doorSummary .= '<li>Noch keine 2N IP Verso 2.0 angelegt.</li>';
}
$doorSummary .= '</ul></section>';

echo '<!doctype html><html lang="de"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>Türstationen – Open Phonebook</title>'
    . '<link rel="stylesheet" href="/v2/assets/admin.css">'
    . '<style>main{max-width:52rem;margin:auto;padding:2rem 1rem}'
    . 'section{border:1px solid #9995;border-radius:.75rem;padding:1.2rem;margin:1rem 0}'
    . 'label{display:block;margin:1rem 0}input,select{display:block;width:100%;padding:.7rem;'
    . 'max-width:100%;box-sizing:border-box}button{padding:.75rem 1.2rem}'
    . '.muted{opacity:.7}</style></head><body><main>'
    . '<p><a href="/v2/admin/">← Zur Administration</a></p>'
    . '<h1>Türstationen – 2N IP Verso 2.0</h1>'
    . '<p>Die Rufziele stammen ausschließlich aus den Wohnungen des zugeordneten Hauses.'
    . ' Es sind keine zusätzlichen Klingeltasten-Zuordnungen erforderlich.</p>'
    . $doorSummary
    . '<section><h2>XML für eine Türstation herunterladen</h2>'
    . '<p class="muted">Geschützter Offline-Export: Originaldatei auswählen,'
    . ' Rufziele aus den Wohnungen einsetzen und XML herunterladen.'
    . ' Es erfolgt noch keine automatische Geräteänderung und keine Serverablage.</p>'
    . '<form method="post" enctype="multipart/form-data" action="/v2/admin/doors/">'
    . '<input type="hidden" name="csrf" value="' . $escape(CsrfToken::issue()) . '">'
    . '<label for="door">Türstation</label>'
    . '<select id="door" name="device_id" required>'
    . '<option value="">Bitte Türstation wählen</option>';

foreach ($overview->devices as $device) {
    if ($device->identity->manufacturer !== '2N' || $device->identity->model !== 'IP Verso 2.0') {
        continue;
    }

    $name = $device->displayName . ' (' . $device->identity->macAddress . ')';
    echo '<option value="' . $escape($device->identity->deviceId) . '">'
        . $escape($name) . '</option>';
}

echo '</select><label for="backup">Originaler 2N-XML-Export</label>'
    . '<input id="backup" type="file" name="reference_xml" accept=".xml,application/xml,text/xml" required>'
    . '<p class="muted">Maximal 2 MB. Datei bleibt auf dem Server nicht dauerhaft gespeichert.'
    . ' Nur freigegebene Türstationen mit vollständigen Wohnungsrufzielen sind zulässig.'
    . ' Das Ergebnis enthält sicherheitsrelevante Informationen und muss vertraulich bleiben.</p>'
    . '<button type="submit">XML erzeugen und herunterladen</button></form></section>'
    . '<section><h2>Wohnungsrufziele verwalten</h2>'
    . '<p>Innenstationen und weitere SIP-Ziele werden ausschließlich bei der jeweiligen Wohnung gepflegt.</p>'
    . '<p><a href="/v2/admin/call-targets/">Wohnungsrufziele öffnen</a></p></section>'
    . '<p class="muted">Automatisches HTTP-Provisioning ist noch nicht freigegeben.'
    . ' Ein Dateidownload ist keine Bestätigung der 2N-Kompatibilität.</p>'
    . '</main></body></html>';
