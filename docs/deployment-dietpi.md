# DietPi Local Appliance Deployment

## Status

This document defines the v0.2 reference deployment target. It is an architecture contract, not yet a production installation procedure.

A tested step-by-step installation runbook will be added when the appliance runtime is implemented.

## Reference platform

Target:

- Raspberry Pi 4 or comparable Debian-compatible host
- current supported DietPi release
- nginx
- PHP-FPM
- MariaDB/MySQL (currently implemented and tested)
- Composer for release installation/update
- systemd

The application remains portable to other Debian-compatible systems.

## Service layout

Reference responsibilities:

### nginx

- TLS termination where HTTPS is used locally
- serves only the `public/` document root
- forwards PHP requests to PHP-FPM
- applies security headers
- may restrict administrative routes to trusted networks

### PHP-FPM

- executes web application requests
- runs under a dedicated unprivileged service identity
- has access only to required runtime/configuration paths

### Database strategy

MariaDB/MySQL remains a first-class, fully supported database backend and is the currently implemented and CI-tested choice. The local appliance must not require SQLite or assume that a USB SSD is present.

SQLite is a future optional alternative for low-write single-host installations, **not an implemented backend today**. Adding it requires database-independent repository/application contracts, a tested SQLite migration/schema path, and equivalent integration tests. MySQL-specific SQL must remain behind infrastructure adapters; it must not leak into domain services.

The installer must explicitly select a supported backend. Never silently migrate databases or switch engines when an operating profile changes.

For MariaDB:

- local persistent relational storage
- bind to localhost/private interfaces as appropriate
- a dedicated database/user with minimum required privileges

### SD-card-first operation and later SSD migration

The initial Raspberry Pi 4 / DietPi deployment may use an SD card as its only persistent medium. This is a supported **planning constraint**, not a reason to run the database purely in RAM.

Design requirements:

- minimize unnecessary writes: avoid per-second database polling, heartbeat rows, and raw network/PoE/time-series data
- leave metrics and high-frequency observations in the Network Monitor
- batch low-priority updates where safe; never defer security-critical credential revocations/audit records merely to save writes
- set bounded retention and purge policies for call events, provisioning history, delivery history, and logs
- use DietPi's RAM-based logging where appropriate, with explicit loss-of-log-on-crash trade-offs
- do not disable database durability, force unsafe filesystem write caching, or place the authoritative database in tmpfs
- create consistent application-aware backups and verify restores on a separate system; backups held only on the same SD card are not disaster recovery
- monitor available storage, filesystem errors, database health, and estimated write pressure
- keep database and mutable-state paths configurable and independent of release directories, so they can be moved to SSD later without changing domain data or device identities

An SD-to-SSD move must have a documented maintenance procedure: stop writers, take and verify a consistent backup, move or restore persistent data, update paths/configuration, check permissions, verify readiness and smoke tests, and retain a tested rollback point.

The eventual storage medium does not determine the database engine. MariaDB may run on SD today and SSD later. A future SQLite option must be independently tested for correctness, concurrency, backup consistency, and durability.

### systemd timers and oneshot services

Used for bounded scheduled tasks such as:

- notification delivery
- retention cleanup
- source synchronization when enabled
- provisioning reconciliation/polling where required
- backup verification
- update/readiness checks where appropriate

A continuously running worker is not a default requirement.

## Filesystem principles

Recommended conceptual layout:

```text
/opt/open-phonebook/releases/<release>/
/opt/open-phonebook/current -> release
/etc/open-phonebook/
/var/lib/open-phonebook/
/var/log/open-phonebook/
```

Exact paths will be finalized with the installer.

Requirements:

- application releases are read-only to the web process where practical
- secrets/configuration are outside the web root
- mutable runtime state is outside release directories
- backups are outside the web root
- service accounts use least privilege

## Network exposure

Default appliance posture:

- management UI available only on trusted LAN/VPN
- provisioning endpoints exposed only to required device networks
- database not publicly exposed
- no public Internet dependency
- outbound Internet access optional and module-dependent

External modules such as Google Contacts, Web Push, or external notification providers may require outbound Internet access when explicitly enabled.

## TLS

HTTPS remains the preferred management transport even on a private network.

The deployment must not depend on public HTTP-01 ACME reachability.

Supported certificate strategies may include:

- existing internal/reverse-proxy certificate management
- DNS-based ACME
- operator-provided certificate
- locally trusted internal CA

The exact certificate automation is deployment-specific and must not be coupled to application business logic.

## Updates

The appliance must preserve the existing safe update sequence:

1. readiness check
2. verified backup
3. install exact release
4. install locked dependencies
5. update-readiness check
6. explicit migrations when required
7. post-update readiness
8. service/application smoke checks

Rollback rules remain schema-aware.

## Backup

A restorable appliance backup must include:

- MariaDB dump
- application runtime configuration
- application key and other required secret material
- installation lock/state
- exact application release identity
- dependency lock
- readiness/fingerprint metadata
- provisioning profile/configuration data stored in the database
- any future appliance-specific persistent state explicitly documented

## Resource use

The appliance design should favor:

- bounded PHP requests
- scheduled oneshot jobs
- small local database workload
- no Node runtime
- no mandatory container runtime
- no unnecessary always-running workers

## Monitoring

Open Phonebook should expose a compact local health/inventory interface to the Network Monitor rather than duplicating full host/network monitoring.

Host resource monitoring remains the Network Monitor's responsibility.
