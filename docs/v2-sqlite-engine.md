# Open Phonebook v0.2 — Isolated SQLite engine (development milestone)

**Status: isolated domain integration proven by CI; NOT a drop-in replacement for the existing MariaDB-backed web application.**

The application currently stores legacy v0.1 contacts, authentication, sessions, alerts and settings in MariaDB/MySQL. The existing `ConnectionFactory`, `WebRuntime`, `bin/migrate.php`, setup wizard and existing web admin pages remain on MariaDB; do **not** change `database` configuration to an SQLite path. SQLite is **not yet an end-to-end supported appliance deployment**.

This milestone provides an independent SQLite v0.2 data engine, with the same domain interfaces and real end-to-end integration of:
- sites, buildings, apartments and read-only admin overview;
- model+firmware inventory, device lifecycle, capabilities and global auto-approval policies;
- atomic admin-trusted batch registration with rollback and sanitized audit events;
- per-apartment ordered direct-SIP targets and approved-device SIP plan resolution;
- individual hashed device credentials with rotation/revocation, immutable profile revisions and authenticated synthetic-probe delivery.

See the separate `src/V2/Storage/SqliteV2ConnectionFactory.php` and `SqliteV2Schema.php`. SQLite is **not automatically activated**, and existing MariaDB services are not changed.

## Isolated test

Run this development integration check with PHP >=8.3, `pdo_sqlite`, Composer dependencies:

```bash
php tests/Integration/V2SqliteSmoke.php
```

The test uses an in-memory SQLite database and no network device. It is also part of a dedicated GitHub Actions `sqlite-v2-smoke` job. `SqliteV2Schema::initialize($database)` is idempotent on a compatible schema, fails closed on unknown versions, creates foreign keys, and uses an immediate write transaction. The connection factory enables FK checks, a 5-second busy timeout and WAL for file-backed databases. File-backed storage requires an explicit absolute path, an existing writable private directory and no symlink; new database files start with mode 0600. The operator must also secure the directory, WAL and SHM files (directory mode 0700, no web document root), arrange safe backups with SQLite's backup API or `VACUUM INTO`, and test recovery.

## Limits before real local installation

1. Port the **remaining v0.1/auth/user/session/mailer** database repositories and complete cross-backend integration; add SQLite production migrations, setup, upgrade and rollback; support the real admin/provisioning HTTP routes using a backend-neutral repository factory.
2. Run long-lived stress tests (several phones polling simultaneously), multi-process WAL and crash/power-loss recovery, encrypted backup and file permissions tests.
3. Build and validate actual vendor-specific provisioning for Yealink SIP-T54W, Fanvil and 2N. The synthetic provisioning probe is **not a real phone config**.
4. Perform hardware tests with verified firmware and test authentication, audio, video/preview, door release and rollback.

For the first operational deployment, use the currently supported MariaDB/MySQL path. No migration of live data or automatic fallback between DB types is attempted by this change.
