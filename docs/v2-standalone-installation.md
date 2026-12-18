# Intercom Manager WEG — fresh standalone installation

The local WEG intercom application has its **own first-run setup and administrator**, separate from the historical Intercom Manager contact/address-book application. It installs **no v0.1 tables, users, contacts, Google Sync, mail, or notification configuration**.

## Database choice during installation

Open **`https://<local-host>/intercom-manager/install/`** on a fresh isolated deployment. The installer offers:

- **SQLite:** recommended for 24 units/4 buildings. Requires PHP `pdo_sqlite`, an existing writable private `storage` directory and HTTPS; creates `storage/intercom-manager/intercom-manager.sqlite` with private folder/file permissions. No database server or SQL credentials.
- **MariaDB:** requires PHP `pdo_mysql` and an **empty, dedicated MariaDB database** created by the operator. Supply host, port, database name, user and password. The installer refuses a populated or old v0.1 database and installs only the independent v0.2 tables.

Select the database, set an administrator username and strong password of at least 16 characters, and complete the wizard once. After success, the app is at **`https://<local-host>/intercom-manager/`**. Both routes require HTTPS. The installer locks itself after installation.

Settings and keys are stored in **`config/intercom-manager.php`**, not `config/local.php`. The installation marker is **`storage/intercom-manager.installed`**, not the legacy `storage/installed.lock`. Neither the legacy `public/setup/` nor `src/Web/WebRuntime` is used. **Never point the new MariaDB setup at the existing phonebook database**; doing so is rejected.

## Initial v0.2 feature set

The local admin supports buildings, apartment codes, manufacturer/model/firmware catalog, global (non-house-specific) model policies, batch registering known MAC addresses with all-or-nothing transaction and SIP targets per apartment. Per-model approval requires a previously recorded hardware-tested provisioning capability. The installation does not yet include a UI for approving test evidence: physical hardware verification remains a separate controlled procedure.

Models and MAC addresses do not authenticate phones by themselves. Actual 2N/Fanvil/Yealink configuration delivery **is not enabled** through this new admin. Vendor firmware must be proven in the lab before deployment.

Security: private SQLite WAL/SHM directory, HTTPS-only admin and installer, CSRF, password hashing, secure PHP session, session renewal, login throttling, explicit device approvals and atomic batch imports. Keep `storage` and `config` outside the web document root, back up databases consistently, and configure firewall/IP access restrictions for local-only deployment.

## Tests / limitations

Run `php tests/Integration/V2StandaloneInstallSqliteSmoke.php` or `php tests/Integration/V2StandaloneInstallMariaDbSmoke.php` (the latter requires dedicated test MariaDB root credentials in `OPENPHONEBOOK_V2_TEST_ROOT_PASSWORD`). CI runs both.

The fresh v0.2 first-run and inventory are now independently supported in code. Remaining production-release gates: real device provisioning endpoint backed by the selected database, firmware-matched vendor adapters, backup/recovery verification, independent administrator password recovery, a complete unattended upgrade path, and physical intercom testing. This is **not** a ready-to-deploy live door intercom system.

No productive Raspberry Pi, router, VLAN or intercom hardware was changed.
