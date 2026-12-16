# v0.2 — Persisted direct SIP call targets

**Development scope only.** This module stores an ordered unit-to-direct-SIP destination plan in MariaDB. It does not configure phones, make calls, transmit SIP passwords, or open network access.

Migration `202612160005_create_unit_direct_sip_targets` creates `v2_unit_direct_sip_targets` with a foreign key to the existing `units` table, a position range (1–4), and uniqueness checks per unit. `MariaDbUnitCallTargetRepository` reads, atomically replaces, and clears plans using prepared statements. It reuses `UnitCallTargets` and `DirectSipDestination` validation. Plans consist of one to four unique, syntactically valid destinations. The default is **no plan**, not a fabricated endpoint.

**Security boundary:** The repository is an internal data-access component, not an HTTP API. The caller must enforce system-administrator authorization, CSRF, audit logging, and per-site permissions before making edits. URI contents are intended to be non-secret. No direct-sip target is emitted to a 2N/Fanvil/Yealink configuration until a separately verified hardware adapter is available. The feature is not exposed in the v0.2 UI.

**Operations:** run the existing versioned database migration process before using the repository. Back up the database before migration. This development PR does not change installed systems, routing, firewall rules, or product activation flags. The CI MariaDB smoke test covers read-back, ordering, replacement, clearing, and foreign-key rejection.
