# Open Phonebook

Open Phonebook has a historical multi-user contact-management application and a **separately packaged, new WEG intercom application**. These are **not interchangeable installations**.

## Standalone WEG application (development / lab)

For the clean WEG application, build the **whitelist-only** standalone package:

```bash
php bin/build-weg-v2.php /tmp/open-phonebook-weg
cd /tmp/open-phonebook-weg
composer dump-autoload --no-interaction
```

On this package, and **only on this package**, the public routes are `/install/`, `/admin/` and `/provision/` (plus its static assets). Set the web-server document root to the packaged `public/` directory, never to the historical repository's `public/`. The standalone distribution deliberately excludes the historical users, contacts, Google sync, notifications and `/setup/` routes.

At first installation, select **SQLite** (`pdo_sqlite`, preferred for a small local WEG deployment) **or MariaDB** (`pdo_mysql`, dedicated empty database). Both use the new WEG data model. This choice is made in the standalone installer, **not** the historical `/setup/` installer. There is no supported in-place conversion of an existing legacy database.

Supported model catalog includes 2N IP Verso 2.0, Fanvil i501/i506W/i56A and **Yealink SIP-T54W**. Model availability in the catalog is **not** production approval. Hardware-/firmware-specific validation, whole-WEG approval and device credentials are separate controls. The T54W has a limited display-name provisioning adapter and an **offline-only** direct-SIP/DSS configuration candidate; no automatic live direct-SIP rollout is approved without real hardware tests.

**Status: lab/pre-release, not a fully validated door-intercom system.** The CI workflow checks PHP quality, SQLite and MariaDB standalone smoke paths, and builds a checksum-verified lab artifact if its prerequisites pass. This does not substitute for testing direct calls, video, door release, recovery, backups and the devices' real authentication and provisioning requests.

- [Standalone installation (English)](docs/v2-standalone-installation.md)
- [Standalone installation (Deutsch)](docs/de/v2-standalone-installation.md)
- [T54W lab procedure (Deutsch)](docs/de/weg-yealink-t54w-vorbereitung.md)
- [SQLite vs. MariaDB status (Deutsch)](docs/de/v2-sqlite-engine.md)

## Historical contact application (separate)

The historical application includes multi-user address books, imports, Google Contacts sync, call-event notifications and Yealink phonebook exports. It uses PHP 8.3+, Composer and **MariaDB/MySQL**; its original `/setup/` installation does **not** offer SQLite. Historical routes and legacy migrations remain in this source repository for compatibility but are excluded from the standalone WEG distribution.

Open Phonebook is not a PBX: it does not operate a SIP registrar, proxy or RTP/media server. Direct SIP and optional future PBX integration remain separate integration concerns.

See [documentation](docs/README.md) and [German documentation](docs/de/README.md).

License: MIT.
