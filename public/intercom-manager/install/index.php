<?php

declare(strict_types=1);

use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Security\Session;
use OpenPhonebook\V2\Storage\LocalV2Installer;
use OpenPhonebook\Web\Request;
use OpenPhonebook\Web\SecurityHeaders;

$root = dirname(__DIR__, 3);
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

if (
    is_file($root . '/storage/intercom-manager.installed')
    || is_file($root . '/config/intercom-manager.php')
) {
    http_response_code(404);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

Session::start(true);
$error = '';

if ($method === 'POST') {
    if (!CsrfToken::verify(Request::postString('csrf'))) {
        http_response_code(403);
        exit;
    }

    $driver = Request::postString('driver');
    $username = Request::postString('username');
    $password = Request::postPassword('password');
    $confirm = Request::postPassword('confirm');

    if (
        !in_array($driver, ['sqlite', 'mysql'], true)
        || preg_match('/^[a-zA-Z][a-zA-Z0-9._-]{2,63}$/D', $username) !== 1
        || strlen($password) < 16 || strlen($password) > 1024
        || !hash_equals($password, $confirm)
    ) {
        $error = 'Datenbankauswahl, Benutzername oder Passwort sind ungültig.';
    } else {
        $database = $driver === 'mysql' ? [
            'driver' => 'mysql',
            'host' => Request::postString('db_host'),
            'port' => Request::postPositiveInt('db_port'),
            'name' => Request::postString('db_name'),
            'user' => Request::postString('db_user'),
            'password' => Request::postPassword('db_password'),
            'charset' => 'utf8mb4',
        ] : [];

        try {
            (new LocalV2Installer($root))->install(
                $driver,
                $database,
                $username,
                $password
            );
            CsrfToken::rotate();
            header('Location: /intercom-manager/', true, 303);
            exit;
        } catch (Throwable) {
            $error = 'Installation nicht möglich. Datenbank, Rechte und Serverprotokoll prüfen.';
        }
    }
}

$csrf = htmlspecialchars(CsrfToken::issue(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$notice = $error !== ''
    ? '<p role="alert">' . htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
    : '';
$sqliteInstalled = extension_loaded('pdo_sqlite');
$mysqlInstalled = extension_loaded('pdo_mysql');

echo '<!doctype html><html lang="de"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>Intercom Manager – Neuinstallation</title>'
    . '<link rel="stylesheet" href="/intercom-manager/assets/admin.css">'
    . '<style>main{max-width:38rem;margin:2rem auto;padding:1rem}'
    . 'label{display:block;margin:1rem 0}input,select{width:100%;padding:.65rem;'
    . 'box-sizing:border-box}fieldset{margin:1rem 0;padding:1rem}'
    . 'button{padding:.75rem 1rem}</style></head><body><main>'
    . '<h1>Intercom Manager – WEG</h1>'
    . '<p>Neue, eigenständige Türsprechverwaltung. Keine alte Kontaktverwaltung, '
    . 'kein Google-Sync und keine Übernahme bestehender Datenbanken.</p>'
    . $notice
    . '<form method="post" autocomplete="off">'
    . '<input type="hidden" name="csrf" value="' . $csrf . '">'
    . '<label>Datenbank<select name="driver" required>'
    . '<option value="sqlite"' . ($sqliteInstalled ? '' : ' disabled') . '>'
    . 'SQLite – lokal, ohne Datenbankserver</option>'
    . '<option value="mysql"' . ($mysqlInstalled ? '' : ' disabled') . '>'
    . 'MariaDB – eigener Datenbankserver</option>'
    . '</select></label>'
    . '<p>Für SQLite ist nur das Modul pdo_sqlite erforderlich; '
    . 'für MariaDB wird eine zuvor angelegte <strong>leere</strong> Datenbank benötigt. '
    . 'Beide Varianten verwenden das eigenständige Datenbankschema des Intercom Managers.</p>'
    . '<fieldset><legend>Nur für MariaDB</legend>'
    . '<label>Host<input name="db_host" value="127.0.0.1"></label>'
    . '<label>Port<input name="db_port" value="3306" inputmode="numeric"></label>'
    . '<label>Datenbankname<input name="db_name" value="intercom_manager"></label>'
    . '<label>Datenbankbenutzer<input name="db_user"></label>'
    . '<label>Datenbankpasswort<input type="password" name="db_password"></label>'
    . '</fieldset>'
    . '<fieldset><legend>Erster lokaler Administrator</legend>'
    . '<label>Benutzername<input name="username" value="admin" required '
    . 'pattern="[a-zA-Z][a-zA-Z0-9._-]{2,63}" autocomplete="username"></label>'
    . '<label>Passwort (mind. 16 Zeichen)<input name="password" type="password" '
    . 'required minlength="16" autocomplete="new-password"></label>'
    . '<label>Passwort wiederholen<input name="confirm" type="password" '
    . 'required minlength="16" autocomplete="new-password"></label>'
    . '</fieldset><button type="submit">Intercom Manager installieren</button>'
    . '</form></main></body></html>';
