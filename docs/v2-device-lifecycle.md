# v0.2 Device lifecycle and building assignment

**Status:** domain validation, MariaDB persistence, unit tests and integration smoke. No admin UI or authenticated provisioning endpoint yet.

## Location rules

Every newly managed device must be explicitly assigned to an existing, active **building**. Door stations may have no apartment assignment; indoor devices may optionally point to an existing, active **unit in that same building**. The parent site must also be active.

The `DeviceManagementService` validates the model/manufacturer pairing and the site/building/unit hierarchy before saving. Raw repository calls remain an infrastructure boundary and must not be exposed as unvalidated API writes. Existing v0.2 records with only an apartment reference are backfilled to their parent building by the migration.

Buildings and units remain configurable data. WEG building numbers and VLANs are not hardcoded into lifecycle services.

## Lifecycle

| Status | Meaning | Permitted next statuses |
|---|---|---|
| `registered` | Inventoried, not yet approved | `approved`, `retired` |
| `approved` | Administratively approved | `suspended`, `retired` |
| `suspended` | Administratively blocked | `approved`, `retired` |
| `retired` | Decommissioned, history retained | none |

`DeviceLifecycleStatus` contains transition rules. `DeviceManagementService` validates transitions and checks active location hierarchy again before approval. The MariaDB repository uses a compare-and-swap update (`WHERE lifecycle_status = :expected_status`) to reject stale state changes.

**Important security boundary:** `approved` is an *inventory state*, not a provisioning authorization. Future provisioning must check both a valid device credential, approved state and explicit per-device access policy. This increment does not expose a provisioning endpoint, rotate secrets, or revoke a live session. Disabling access must be implemented and integration-tested in the future provisioning layer; do not assume setting `suspended` presently blocks any existing service.

The legacy `is_active` column remains for schema compatibility. It must not be mistaken for the lifecycle status or a permission grant. The planned dedicated administration API must enforce authenticated administrator permissions, CSRF for browser mutations, device credential authorization, and audit trails. No REST routes are introduced here.

## Migration and rollback

`Version202612160003` alters only the new `v2_managed_devices` table by adding `building_id` (foreign key to `buildings`) and `lifecycle_status` (default `registered`). It backfills `building_id` from existing linked units.

The SQL DDL is MariaDB-specific and additive, but `ALTER TABLE` may take an exclusive metadata lock. Back up first, use maintenance/update-readiness workflow and do not run this migration against an unreviewed production installation. Schema-aware rollback and restore verification are required. No SQLite migration is claimed.

## Coverage and open tasks

Unit tests cover transition rules, building-only device registration, cross-building rejection and manufacturer/model mismatch. The MariaDB smoke checks persisted building assignment, approval/suspension/retirement and optimistic concurrency. Further work: secure admin interface, authenticated provisioning, audit events, location reassignment, replacement workflows, model templates, device credentials and real hardware tests.

See [device catalog](v2-device-catalog.md) and [v0.2 architecture](v2-foundation.md).
