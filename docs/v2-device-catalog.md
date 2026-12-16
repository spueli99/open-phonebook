# Open Phonebook v0.2 — Device catalog and persistence

**Status:** domain model and MariaDB repository implemented; this is not yet a complete v0.2 application or a production-ready provisioning service.

## Location hierarchy

The repository already includes the additive `sites`, `buildings`, and `units` tables (migration `Version202612160001`), with public UUIDs, names, per-parent optional codes, and activity flags. They are currently used through the existing `LocationRepositoryInterface`. The v0.2 catalog links devices to existing units by foreign key; this is a **temporary persistence integration**, not a requirement for future domain services to depend on legacy location models. A separate v0.2 location repository boundary and migration/upgrade plan are still outstanding.

Reference installation data (not hardcoded): WEG 13180 has four buildings, 24 units, and optional indoor devices per unit. Door stations need building-level assignment in a subsequent catalog increment; a null apartment currently means unassigned and does not imply a building assignment.

## Catalog schema

Migration `Version202612160002` adds three *new* MariaDB tables and does not modify existing device or contact records:

| Table | Responsibility |
|---|---|
| `v2_device_models` | Manufacturer, model and optional firmware profile, stable UUID identifier; uniqueness per manufacturer/model/firmware |
| `v2_device_model_capabilities` | Supported capability keys and evidence status (`documented`, `device_tested`) by model |
| `v2_managed_devices` | Stable UUID, model reference, optional unit reference, unique normalized MAC, display name and active flag |

Referential integrity is enforced with foreign keys. A device is not automatically provisioned simply because it appears in the inventory.

Capabilities initially include audio, video, preview, unlock, address book, multiple call targets, HTTP/HTTPS provisioning and direct-/PBX-SIP. **Missing capability does not mean proven unsupported**; it means no supported claim has been recorded. `documented` does not mean tested with an actual device. Model identities can be version-scoped through the firmware profile field; no firmware range matching or verified templates are implemented yet.

## Code contracts

`DeviceModel`, `ManagedDevice`, `DeviceIdentity` and the capability enums are independent of SQL. `DeviceCatalogRepositoryInterface` contains the storage boundary. `MariaDbDeviceCatalogRepository` is one implementation using prepared statements; it refuses a non-MySQL PDO driver. SQLite would receive a separate repository and migration set; claiming SQLite support before full integration tests is prohibited.

Manufacturer/model fields deliberately remain strings, not fixed enums. Future adapters can register additional model profiles without adding new domain enum cases.

## Security and operations

- A MAC address is an inventory key only, **never an authentication factor**.
- Do not expose this repository through a public web route before authorization, validated device credential provisioning, audit and rate limiting exist.
- Unauthenticated devices must never fetch a profile using only a guessed UUID or MAC.
- No credentials are stored in the new tables. Provisioning secrets and templates are not part of this increment.
- The migration is additive. Back up MariaDB and validate update-readiness before running migrations; rolling back application code after schema changes requires schema-aware planning.
- Newly created inventory entries do not generate network observations. The Network Monitor still owns port/link/PoE/IP discovery.
- Writes occur on catalog changes, not periodic monitoring ticks; suitable for SD-card-first planning, subject to future performance/restore tests.

## Tests and limitations

PHP unit tests cover model validation, dynamic vendors, capabilities and assignments. The MariaDB integration smoke verifies a real model/capability/device round-trip, a unit foreign key and unique MAC enforcement. Existing migration idempotency remains in the CI pipeline.

Not implemented: v0.2 location API, building assignment for door stations, device lifecycle mutations, dedicated CRUD service and admin permission checks, UI, DNS/DHCP configuration, vendor renderers, device credentials, firmware detection, SQLite backend, direct-SIP connection tests, PBX adapter and production deployment.

See also [v0.2 foundation](v2-foundation.md).
