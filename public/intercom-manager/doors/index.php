<?php

declare(strict_types=1);

use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Security\Session;
use OpenPhonebook\V2\Provisioning\TwoNBuildingCallPlan;
use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;
use OpenPhonebook\V2\Provisioning\TwoNEncryptedTemplateVault;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\SqliteProvisioningRepository;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Storage\LocalV2Appliance;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Storage\LocalV2Config;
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
    $service = new TwoNBuildingCallPlan($repos->callTargets());
    $vault = new TwoNEncryptedTemplateVault(
        $root . '/storage/intercom-manager/2n',
        LocalV2Config::load($root)->key()
    );

    if ($method === 'POST') {
        if (!CsrfToken::verify(Request::postString('csrf'))) {
            http_response_code(403);
            exit;
        }

        try {
            $deviceId = Request::postString('device_id');
            // Offline review explicitly allows registered doors, but never changes
            // the actual device or enables any HTTP provisioning endpoint.
            $action = Request::postString('action');
            $door = null;
            foreach ($overview->devices as $device) {
                if ($device->identity->deviceId === $deviceId) {
                    $door = $device;
                    break;
                }
            }
            if ($door === null) {
                throw new InvalidArgumentException('Unknown 2N door.');
            }

            if ($action === 'issue_credentials' || $action === 'revoke_credentials') {
                $repository = LocalV2Config::load($root)->driver() === 'sqlite'
                    ? new SqliteProvisioningRepository($app->database)
                    : new MariaDbProvisioningRepository($app->database);
                $credentialService = new DeviceCredentialService($repository, $repos->catalog());

                if ($action === 'revoke_credentials') {
                    $credentialService->revoke($deviceId);
                    header('Location: /intercom-manager/doors/?result=revoked', true, 303);
                    exit;
                }

                // Credential issuance requires a fully approved door with all apartments ready.
                $service->forDoor($overview, $deviceId);
                $issued = $credentialService->issue($deviceId);
                $esc = static fn (string $value): string => htmlspecialchars(
                    $value,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );
                $filename = (new \\OpenPhonebook\\V2\\Provisioning\\VendorProvisioningFilenameResolver())
                    ->forDevice($door->identity)?->fileName;
                if ($filename === null) {
                    throw new RuntimeException('Unsupported 2N model.');
                }
                echo '<!doctype html><html lang="de"><meta charset="utf-8">'
                    . '<title>2N-Zugangsdaten</title><body><main>'
                    . '<h1>Einmalige 2N-Provisioning-Zugangsdaten</h1>'
                    . '<p>Gerätekennung: <code>' . $esc($issued->username) . '</code></p>'
                    . '<p>Passwort: <code>' . $esc($issued->password) . '</code></p>'
                    . '<p>Konfigurationsdatei: <code>' . $esc($filename) . '</code></p>'
                    . '<p>Verzeichnis: <code>/intercom-manager/provision/</code></p>'
                    . '<p>Passwort jetzt sicher notieren; es wird nicht erneut angezeigt.'
                    . ' Die Aktivierung des Geräteabrufs bleibt separat gesperrt.</p>'
                    . '<a href="/intercom-manager/doors/">Zurück</a></main></body></html>';
                exit;
            }

            $plan = $service->forDoor($overview, $deviceId, true);

            if ($action === 'store_template') {
                $file = $_FILES['reference_xml'] ?? null;
                if (
                    !is_array($file)
                    || ($file['error'] ?? null) !== UPLOAD_ERR_OK
                    || !is_string($file['tmp_name'] ?? null)
                    || !is_uploaded_file($file['tmp_name'])
                    || !is_int($file['size'] ?? null)
                    || $file['size'] < 1 || $file['size'] > 2_000_000
                ) {
                    throw new InvalidArgumentException('Invalid 2N source XML.');
                }

                $original = file_get_contents($file['tmp_name']);
                if (!is_string($original)) {
                    throw new RuntimeException('Unable to read XML.');
                }
                $vault->store($deviceId, $door->displayName, $original);
                header('Location: /intercom-manager/doors/?result=stored', true, 303);
                exit;
            }

            if ($action !== 'download') {
                throw new InvalidArgumentException('Unknown door action.');
            }

            $original = $vault->load($deviceId, $door->displayName);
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
            http_response_code(422);
            echo '<!doctype html><html lang="de"><meta charset="utf-8">'
                . '<title>XML-Export abgebrochen</title>'
                . '<body><main><h1>XML nicht erstellt</h1>'
                . '<p>Bitte Gerät, Vorlage, Hauszuordnung und alle Wohnungsrufziele prüfen.</p>'
                . '<a href="/intercom-manager/doors/">Zurück</a></main></body></html>';
            exit;
        }
    }

    $escape = static fn (string $value): string => htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

    $body = '<h1>2N-Türstationen</h1>'
        . '<p>Alle Rufziele stammen automatisch aus den Wohnungen des jeweiligen Hauses.</p>'
        . '<section><h2>Status der Türstationen</h2><ul>';

    $doorCount = 0;
    foreach ($overview->devices as $device) {
        if ($device->identity->manufacturer !== '2N' || $device->identity->model !== 'IP Verso 2.0') {
            continue;
        }
        $doorCount++;
        try {
            $plan = $service->forDoor($overview, $device->identity->deviceId, true);
            $state = count($plan) . ' Wohnungen bereit';
            $state .= $vault->exists($device->identity->deviceId)
                ? ', geschützte XML-Vorlage vorhanden'
                : ', XML-Vorlage fehlt';
        } catch (Throwable) {
            $state = 'Nicht bereit: Haus, Rufziele oder Gerätezuordnung prüfen';
        }
        $body .= '<li>' . $escape($device->displayName) . ' ('
            . $escape($device->identity->macAddress) . '): ' . $escape($state) . '</li>';
    }

    if ($doorCount === 0) {
        $body .= '<li>Keine 2N IP Verso 2.0 registriert.</li>';
    }

    $body .= '</ul></section>';
    if (Request::getString('result') === 'stored') {
        $body .= '<p role="status">XML-Vorlage verschlüsselt gespeichert.</p>';
    }
    if (Request::getString('result') === 'revoked') {
        $body .= '<p role="status">Geräte-Zugangsdaten widerrufen.</p>';
    }

    $body .= '<section><h2>1. Original-XML einmalig hinterlegen</h2>'
        . '<p>Die Originaldatei wird nach der Prüfung mit dem Geräteschlüssel verschlüsselt.'
        . ' Nur der Administrator kann sie aktualisieren.</p>'
        . '<form method="post" enctype="multipart/form-data" action="/intercom-manager/doors/">'
        . '<input type="hidden" name="csrf" value="' . $escape(CsrfToken::issue()) . '">'
        . '<input type="hidden" name="action" value="store_template">'
        . '<label>Türstation<select name="device_id" required><option value="">Bitte wählen</option>';

    foreach ($overview->devices as $device) {
        if ($device->identity->manufacturer === '2N' && $device->identity->model === 'IP Verso 2.0') {
            $body .= '<option value="' . $escape($device->identity->deviceId) . '">'
                . $escape($device->displayName) . '</option>';
        }
    }

    $body .= '</select></label>'
        . '<label>Original-XML<input type="file" name="reference_xml" '
        . 'accept=".xml,application/xml,text/xml" required></label>'
        . '<button>XML-Vorlage geschützt speichern</button></form></section>'
        . '<section><h2>2. Fertige Konfiguration herunterladen</h2>'
        . '<p>Rufziele werden aus den aktuellen Wohnungsdaten neu eingesetzt.</p>'
        . '<form method="post" action="/intercom-manager/doors/">'
        . '<input type="hidden" name="csrf" value="' . $escape(CsrfToken::issue()) . '">'
        . '<input type="hidden" name="action" value="download">'
        . '<label>Türstation<select name="device_id" required><option value="">Bitte wählen</option>';

    foreach ($overview->devices as $device) {
        if ($device->identity->manufacturer === '2N' && $device->identity->model === 'IP Verso 2.0') {
            $body .= '<option value="' . $escape($device->identity->deviceId) . '">'
                . $escape($device->displayName) . '</option>';
        }
    }

    $body .= '</select></label><button>XML herunterladen</button></form></section>'
        . '<p>Das XML enthält möglicherweise Passwörter und Zugangsdaten. '
        . 'Automatische Provisionierung bleibt bis zum sicheren Gerätetest gesperrt.</p>'
        . '<section><h2>3. Gerätezugang verwalten</h2>'
        . '<p>Nur für vom Administrator zentral freigegebene 2N-Modelle und Geräte.'
        . ' Die Zugangsdaten werden nur einmal angezeigt.</p>'
        . '<form method="post" action="/intercom-manager/doors/">'
        . '<input type="hidden" name="csrf" value="' . $escape(CsrfToken::issue()) . '">'
        . '<label>Türstation<select name="device_id" required><option value="">Bitte wählen</option>';

    foreach ($overview->devices as $device) {
        if ($device->identity->manufacturer === '2N' && $device->identity->model === 'IP Verso 2.0') {
            $body .= '<option value="' . $escape($device->identity->deviceId) . '">'
                . $escape($device->displayName) . '</option>';
        }
    }

    $body .= '</select></label>'
        . '<button name="action" value="issue_credentials">Zugangsdaten erzeugen / ersetzen</button>'
        . '<button name="action" value="revoke_credentials">Zugang widerrufen</button>'
        . '</form></section>'
        . '<p><a href="/intercom-manager/call-targets/">Wohnungsrufziele ändern</a></p>';

    echo '<!doctype html><html lang="de"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>2N-Türstationen – Intercom Manager</title>'
        . '<link rel="stylesheet" href="/intercom-manager/assets/admin.css">'
        . '<style>main{max-width:52rem;margin:auto;padding:2rem 1rem}'
        . 'section{padding:1rem;margin:1.5rem 0;border:1px solid #9995;border-radius:.5rem}'
        . 'label{display:block;margin:1rem 0}input,select{display:block;max-width:100%;width:100%;'
        . 'padding:.7rem;box-sizing:border-box}button{padding:.75rem 1.2rem}</style>'
        . '</head><body><main><p><a href="/intercom-manager/">← Administration</a></p>'
        . $body . '</main></body></html>';
} catch (Throwable) {
    http_response_code(503);
    echo 'Türstationsverwaltung nicht verfügbar.';
}
