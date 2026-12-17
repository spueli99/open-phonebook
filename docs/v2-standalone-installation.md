# WEG Intercom Manager v0.2 WEG — fresh standalone installation

The local WEG intercom application has its **own first-run setup and administrator**, separate from the historical Open Phonebook contact/address-book application. It installs **no v0.1 tables, users, contacts, Google Sync, mail, or notification configuration**.

## Database choice during installation

Open **`https://<local-host>/install/`** on a fresh isolated deployment. The installer offers:

- **SQLite:** recommended for 24 units/4 buildings. Requires PHP `pdo_sqlite`, an existing writable private `storage` directory and HTTPS; creates `storage/weg-intercom-private/weg-intercom.sqlite` with private folder/file permissions. No database server or SQL credentials.
- **MariaDB:** requires PHP `pdo_mysql` and an **empty, dedicated MariaDB database** created by the operator. Supply host, port, database name, user and password. The installer refuses a populated or old v0.1 database and installs only the independent v0.2 tables.

Select the database, set an administrator username and strong password of at least 16 characters, and complete the wizard once. After success, the app is at **`https://<local-host>/admin/`**. Both routes require HTTPS. The installer locks itself after installation.

Settings and keys are stored in **`config/weg-intercom.php`**, not `config/local.php`. The installation marker is **`storage/weg-intercom.installed`**, not the legacy `storage/installed.lock`. Neither the legacy `public/setup/` nor `src/Web/WebRuntime` is used. **Never point the new MariaDB setup at the existing phonebook database**; doing so is rejected.

## Initial v0.2 feature set

The local admin supports buildings, apartment codes, manufacturer/model/firmware catalog, global (non-house-specific) model policies, registering a known-MAC device directly in its selected house or apartment and SIP targets per apartment. Per-model approval requires a previously recorded hardware-tested provisioning capability. The admin UI can record verified hardware/firmware capability evidence, but an actual vendor-device test must be performed first. No unknown device may self-register merely by presenting a MAC.

Models and MAC addresses do not authenticate phones by themselves. Actual 2N/Fanvil/Yealink configuration delivery **is not enabled** through this new admin. Vendor firmware must be proven in the lab before deployment.

Security: private SQLite WAL/SHM directory, HTTPS-only admin and installer, CSRF, password hashing, secure PHP session, session renewal, login throttling, explicit device approvals and transactional single-device enrollment. Keep `storage` and `config` outside the web document root, back up databases consistently, and configure firewall/IP access restrictions for local-only deployment.

## Tests / limitations

Run `php tests/Integration/V2StandaloneInstallSqliteSmoke.php` or `php tests/Integration/V2StandaloneInstallMariaDbSmoke.php` (the latter requires dedicated test MariaDB root credentials in `OPENPHONEBOOK_V2_TEST_ROOT_PASSWORD`). CI runs both.

The fresh v0.2 first-run and inventory are now independently supported in code. Remaining production-release gates: complete firmware-matched vendor configuration adapters, independent administrator password recovery, a complete unattended upgrade path, and physical intercom tests. The existing policy-gated local provisioning endpoint does not yet deliver full 2N/Fanvil production configurations. This is **not** a ready-to-deploy live door intercom system.

No productive Raspberry Pi, router, VLAN or intercom hardware was changed.

## Generate a clean deployment package (no legacy code)

**Do not deploy the full historical repository** to the WEG Raspberry Pi. On a vetted development checkout build a whitelisted standalone v0.2 application:

```bash
php bin/build-weg-v2.php /tmp/weg-intercom-manager
cd /tmp/weg-intercom-manager
composer dump-autoload --no-interaction
```

Only the new WEG storage, devices, intercom telephony, local administration and required basic shared classes are included. The historic `/setup/`, `/v2/admin/` (historical repository only), contacts, sync, notifications, v0.1 users and their config/data are **not shipped**. Point the web server DocumentRoot only to the clean package's `public/`; `config/` and `storage/` MUST stay outside DocumentRoot. The initial page redirects to `/install/` or `/admin/` after first run. A separate CI job verifies package content and PHP autoload without legacy code. This is a packaging boundary, not a substitute for firewall, backup or verified intercom hardware.

**Clean public URLs in the standalone package:** `/` redirects to `/install/` until installation, then to `/admin/`; the CSS is served at `/assets/admin.css`. The standalone package has **no `/v2/` URL namespace**. Source namespaces and development documentation may retain their version names for compatibility; they are not public routes.

## CI-created standalone WEG lab package

After a successful GitHub Actions develop run, obtain the artifact named **weg-intercom-manager-standalone-lab** from that run. It contains weg-intercom-manager-lab.zip and SHA256SUMS. CI produces the isolated distribution archive **only after PHP 8.3/8.4 quality, SQLite and MariaDB checks are green**, and verifies SHA-256. Install only the contained standalone project with its own public/ web root, never the old source repository document root. Check the checksum again before deployment and explicitly verify private config/storage permissions, HTTPS and database settings.

The archive is labeled **lab**, not production ready, because the complete 2N/Fanvil/Yealink configuration formats, direct SIP calls, video preview and door unlock are not yet hardware-validated.
