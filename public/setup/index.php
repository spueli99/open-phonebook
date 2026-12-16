<?php

declare(strict_types=1);

use libphonenumber\PhoneNumberUtil;
use OpenPhonebook\Config\Config;
use OpenPhonebook\Security\CsrfToken;
use OpenPhonebook\Security\Session;
use OpenPhonebook\Setup\DatabaseTester;
use OpenPhonebook\Setup\EnvironmentChecker;
use OpenPhonebook\Setup\InstallationState;
use OpenPhonebook\Setup\Installer;
use OpenPhonebook\Setup\LocalConfigWriter;
use OpenPhonebook\Setup\SetupRequest;
use OpenPhonebook\Setup\SetupSession;
use OpenPhonebook\Setup\SetupView;
use OpenPhonebook\Setup\SqliteV2Installer;
use RuntimeException;
use Throwable;

$projectRoot = dirname(__DIR__, 2);
$autoload = $projectRoot . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Open Phonebook dependencies are not installed.\n";
    exit;
}

require $autoload;

$https = SetupRequest::isHttps();

if (!$https) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    echo "Open Phonebook setup requires HTTPS.\n";
    exit;
}

Session::start(true);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

$contentSecurityPolicy = "default-src 'none'; "
    . "style-src 'unsafe-inline'; "
    . "form-action 'self'; "
    . "base-uri 'none'; "
    . "frame-ancestors 'none'";
header('Content-Security-Policy: ' . $contentSecurityPolicy);

$installation = new InstallationState($projectRoot . '/storage/installed.lock');
$step = $_GET['step'] ?? 'environment';
$step = is_string($step) ? $step : 'environment';
$errors = [];
$setupSession = new SetupSession();

if ($installation->isInstalled()) {
    if (
        $step === 'complete'
        && $setupSession->consumeCompletionNotice()
    ) {
        $completed = Config::load($projectRoot);
        $destination = $completed->get('v2.sqlite.enabled') === true
            ? '/v2/local/' : '../';
        echo SetupView::page(
            'Installation complete',
            '<p class="ok"><strong>'
            . 'Open Phonebook has been installed successfully.'
            . '</strong></p>'
            . '<p>The setup endpoint is now locked. '
            . 'Continue to the application.</p>'
            . '<p><a href="' . $destination . '">Open Phonebook öffnen</a></p>'
        );
        exit;
    }

    http_response_code(404);
    echo SetupView::page(
        'Setup unavailable',
        '<p>This Open Phonebook installation has already been completed.</p>'
    );
    exit;
}

if ($step === 'environment') {
    $checker = new EnvironmentChecker();
    $checks = $checker->check($projectRoot, $https);
    $body = '<p>Before installation, Open Phonebook verifies the minimum '
        . 'runtime and security requirements.</p>';

    foreach ($checks as $check) {
        $class = $check->passed ? 'ok' : 'fail';
        $symbol = $check->passed ? '✓' : '✗';
        $body .= '<div class="check ' . $class . '"><strong>'
            . $symbol . ' ' . SetupView::escape($check->name)
            . '</strong><br><span class="muted">'
            . SetupView::escape($check->message)
            . '</span></div>';
    }

    if ($checker->allPassed($checks)) {
        $body .= '<form method="get">'
            . '<input type="hidden" name="step" value="database">'
            . '<button type="submit">Continue</button>'
            . '</form>';
    } else {
        $body .= '<p class="fail"><strong>'
            . 'Resolve the failed checks before continuing.'
            . '</strong></p>';
    }

    echo SetupView::page('System check', $body);
    exit;
}

if ($step === 'database') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!CsrfToken::verify(SetupRequest::postString('_csrf'))) {
            $errors[] = 'The setup form expired. Please try again.';
        }

        $driver = SetupRequest::postString('db_driver');

        if ($driver === 'sqlite') {
            if (!extension_loaded('pdo_sqlite')) {
                $errors[] = 'PDO SQLite extension is unavailable.';
            }

            $storage = realpath($projectRoot . '/storage');

            if ($storage === false || !is_writable($storage)) {
                $errors[] = 'Private SQLite storage directory is unavailable.';
            }

            if (file_exists($projectRoot . '/storage/v2.sqlite')) {
                $errors[] = 'An existing v0.2 database cannot be overwritten.';
            }

            if ($errors === []) {
                $setupSession->setDatabase(['driver' => 'sqlite']);
                CsrfToken::rotate();
                header('Location: ?step=application', true, 303);
                exit;
            }
        } elseif ($driver === 'mysql') {
            if (!extension_loaded('pdo_mysql')) {
                $errors[] = 'PDO MySQL extension is unavailable.';
            }

            $database = [
                'driver' => 'mysql',
                'host' => SetupRequest::postString('db_host'),
                'port' => (int) SetupRequest::postString('db_port'),
                'name' => SetupRequest::postString('db_name'),
                'user' => SetupRequest::postString('db_user'),
                'password' => SetupRequest::postPassword('db_password'),
                'charset' => 'utf8mb4',
            ];

            if ($database['port'] < 1 || $database['port'] > 65535) {
                $errors[] = 'The database port is invalid.';
            }

            if ($errors === []) {
                $connectionError = (new DatabaseTester())->test($database);

                if ($connectionError !== null) {
                    $errors[] = $connectionError;
                } else {
                    $setupSession->setDatabase($database);
                    CsrfToken::rotate();
                    header('Location: ?step=application', true, 303);
                    exit;
                }
            }
        } else {
            $errors[] = 'Select SQLite or MariaDB.';
        }
    }

    $body = '<p>Datenbank wählen: SQLite für die eigenständige lokale '
        . 'v0.2-Türsprechverwaltung ohne Datenbankserver, oder MariaDB/MySQL '
        . 'für die bisherige komplette Anwendung einschließlich v0.1-Funktionen.</p>'
        . '<p class="muted"><strong>SQLite:</strong> Häuser, Wohnungen, Modelle, '
        . 'Geräte-Sammelerfassung und SIP-Rufpläne. Legacy-Kontakte, Google-Sync '
        . 'und bestehende Benachrichtigungen gehören noch nicht dazu.</p>'
        . '<form method="post" autocomplete="off">'
        . '<input type="hidden" name="_csrf" value="'
        . SetupView::escape(CsrfToken::issue()) . '">'
        . '<label>Datenbanktyp<select name="db_driver">'
        . '<option value="sqlite">SQLite (lokale v0.2-Anlage)</option>'
        . '<option value="mysql">MariaDB / MySQL (vollständige bisherige Anwendung)</option>'
        . '</select></label>'
        . '<p>SQLite erzeugt automatisch eine private Datenbankdatei unter '
        . '<code>storage/v2.sqlite</code>. Kein Datenbankbenutzer erforderlich.</p>'
        . '<fieldset><legend>Nur für MariaDB / MySQL</legend>'
        . '<label>Host<input name="db_host" value="127.0.0.1" autocomplete="off"></label>'
        . '<label>Port<input name="db_port" inputmode="numeric" '
        . 'value="3306" autocomplete="off"></label>'
        . '<label>Datenbank<input name="db_name" autocomplete="off"></label>'
        . '<label>Benutzer<input name="db_user" autocomplete="off"></label>'
        . '<label>Passwort<input type="password" name="db_password" '
        . 'autocomplete="new-password"></label></fieldset>'
        . '<button type="submit">Prüfen und weiter</button></form>';

    echo SetupView::page('Database', $body, $errors);
    exit;
}

if ($step === 'application') {
    if ($setupSession->database() === null) {
        header('Location: ?step=database', true, 303);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!CsrfToken::verify(SetupRequest::postString('_csrf'))) {
            $errors[] = 'The setup form expired. Please try again.';
        }

        $baseUrl = rtrim(SetupRequest::postString('base_url'), '/');
        $timezone = SetupRequest::postString('timezone');
        $locale = SetupRequest::postString('locale');
        $defaultPhoneRegion = strtoupper(
            SetupRequest::postString('default_phone_region')
        );
        $mailFrom = SetupRequest::postString('mail_from');
        $adminEmail = SetupRequest::postString('admin_email');
        $adminName = SetupRequest::postString('admin_name');
        $adminPassword = SetupRequest::postPassword('admin_password');
        $adminPasswordConfirm = SetupRequest::postPassword(
            'admin_password_confirm'
        );
        $selectedDatabase = $setupSession->database();
        $isSqlite = ($selectedDatabase['driver'] ?? null) === 'sqlite';

        if (
            !filter_var($baseUrl, FILTER_VALIDATE_URL)
            || !str_starts_with($baseUrl, 'https://')
        ) {
            $errors[] = 'Base URL must be a valid HTTPS URL.';
        }

        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = 'Select a valid timezone.';
        }

        if (!in_array($locale, ['en', 'de'], true)) {
            $errors[] = 'Select a supported language.';
        }

        if (
            $defaultPhoneRegion !== ''
            && !in_array(
                $defaultPhoneRegion,
                PhoneNumberUtil::getInstance()->getSupportedRegions(),
                true
            )
        ) {
            $errors[] = 'Enter a valid ISO country code for phone numbers.';
        }

        if (!$isSqlite && !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'System mail sender must be a valid email address.';
        }

        if ($isSqlite && strlen($adminPassword) < 16) {
            $errors[] = 'SQLite admin passwords must be at least 16 characters.';
        }

        if ($adminPassword !== $adminPasswordConfirm) {
            $errors[] = 'Administrator passwords do not match.';
        }

        if ($errors === []) {
            try {
                $database = $setupSession->database();

                if ($database === null) {
                    throw new RuntimeException(
                        'Database setup data is missing.'
                    );
                }

                $writer = new LocalConfigWriter($projectRoot . '/config/local.php');

                if (($database['driver'] ?? null) === 'sqlite') {
                    (new SqliteV2Installer($writer, $installation))->install(
                        $projectRoot,
                        $baseUrl,
                        $timezone,
                        $locale,
                        $adminName,
                        $adminPassword
                    );
                } else {
                    (new Installer($writer, $installation))->install(
                        $database,
                        $baseUrl,
                        $timezone,
                        $locale,
                        $defaultPhoneRegion === '' ? null : $defaultPhoneRegion,
                        $mailFrom,
                        $adminEmail,
                        $adminName,
                        $adminPassword
                    );
                }

                $setupSession->clear();
                $setupSession->markCompletionNotice();
                Session::regenerate();
                CsrfToken::rotate();

                header('Location: ?step=complete', true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log(
                    'Open Phonebook setup failed: '
                    . $exception::class
                );
                $errors[] = 'Installation failed. '
                    . 'Check the server log for technical details.';
            }
        }
    }

    $config = Config::load($projectRoot);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $host = is_string($host) ? $host : '';
    $suggestedBaseUrl = 'https://' . $host;
    $defaultTimezone = (string) $config->get('app.timezone', 'UTC');

    $timezoneOptions = '';
    $timezoneChoices = [
        'Europe/Berlin',
        'UTC',
        'Europe/London',
        'America/New_York',
    ];

    foreach ($timezoneChoices as $timezoneOption) {
        $selected = $timezoneOption === $defaultTimezone ? ' selected' : '';
        $timezoneOptions .= '<option value="'
            . SetupView::escape($timezoneOption)
            . '"' . $selected . '>'
            . SetupView::escape($timezoneOption)
            . '</option>';
    }

    $selectedDatabase = $setupSession->database();
    $isSqlite = ($selectedDatabase['driver'] ?? null) === 'sqlite';

    if ($isSqlite) {
        $body = '<p>SQLite: eigenständige lokale v0.2-Verwaltung einrichten. '
            . 'Es wird kein MariaDB-Server benötigt. '
            . 'Der Administrator meldet sich später unter /v2/local/ an.</p>'
            . '<form method="post" autocomplete="off">'
            . '<input type="hidden" name="_csrf" value="'
            . SetupView::escape(CsrfToken::issue()) . '">'
            . '<label>HTTPS-Adresse<input name="base_url" required value="'
            . SetupView::escape($suggestedBaseUrl) . '"></label>'
            . '<label>Zeitzone<select name="timezone">' . $timezoneOptions
            . '</select></label>'
            . '<label>Sprache<select name="locale">'
            . '<option value="de">Deutsch</option><option value="en">English</option>'
            . '</select></label>'
            . '<label>Administrator-Benutzername'
            . '<input name="admin_name" value="admin" required '
            . 'pattern="[a-zA-Z][a-zA-Z0-9._-]{2,63}" autocomplete="username"></label>'
            . '<label>Administratorpasswort (mind. 16 Zeichen)'
            . '<input type="password" name="admin_password" required '
            . 'minlength="16" autocomplete="new-password"></label>'
            . '<label>Passwort wiederholen<input type="password" '
            . 'name="admin_password_confirm" required minlength="16" '
            . 'autocomplete="new-password"></label>'
            . '<button type="submit">SQLite v0.2 installieren</button></form>';
    } else {
    $body = '<p>Configure the application and create the first '
            . 'system administrator.</p>'
            . '<form method="post" autocomplete="off">'
            . '<input type="hidden" name="_csrf" value="'
            . SetupView::escape(CsrfToken::issue())
            . '">'
            . '<label>Base URL'
            . '<input name="base_url" required value="'
            . SetupView::escape($suggestedBaseUrl)
            . '"></label>'
            . '<label>Timezone<select name="timezone">'
            . $timezoneOptions
            . '</select></label>'
            . '<label>Language<select name="locale">'
            . '<option value="en">English</option>'
            . '<option value="de">Deutsch</option>'
            . '</select></label>'
            . '<label>Default phone region (optional ISO country code)'
            . '<input name="default_phone_region" maxlength="2" '
            . 'placeholder="DE" autocomplete="country"></label>'
            . '<p class="muted">Leave empty to avoid interpreting local '
            . 'phone numbers without an explicit country context.</p>'
            . '<label>System mail sender'
            . '<input type="email" name="mail_from" required '
            . 'placeholder="phonebook@example.com" autocomplete="email">'
            . '</label>'
            . '<p class="muted">Used for password-reset and other '
            . 'system-generated email.</p>'
            . '<label>Administrator name'
            . '<input name="admin_name" required autocomplete="name">'
            . '</label>'
            . '<label>Administrator email'
            . '<input type="email" name="admin_email" required '
            . 'autocomplete="email">'
            . '</label>'
            . '<label>Administrator password'
            . '<input type="password" name="admin_password" required '
            . 'minlength="12" autocomplete="new-password">'
            . '</label>'
            . '<label>Repeat password'
            . '<input type="password" name="admin_password_confirm" required '
            . 'minlength="12" autocomplete="new-password">'
            . '</label>'
            . '<p class="muted">Use at least 12 characters. '
            . 'A password manager is recommended.</p>'
            . '<button type="submit">Install Open Phonebook</button>'
            . '</form>';

    }

    echo SetupView::page(
        'Application and administrator',
        $body,
        $errors
    );
    exit;
}

if ($step === 'complete') {
    header('Location: ?step=environment', true, 303);
    exit;
}

http_response_code(404);
echo SetupView::page(
    'Not found',
    '<p>The requested setup step does not exist.</p>'
);
