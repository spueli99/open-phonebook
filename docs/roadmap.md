# Roadmap

The roadmap is capability-driven. Version numbers are provisional until development begins.

## v0.2 local-appliance transition

The existing 0.1 foundation remains the reusable security and application baseline. v0.2 reorganizes the product around a local-first appliance without discarding proven components.

Planned sequence:

1. architecture, module, UI, direct-SIP, DietPi, and monitor-integration contracts
2. explicit deployment-profile and module-capability foundation — implemented
3. site/building/unit model — implemented; immutable device UUID/network-placement metadata follows separately
4. new central application shell and reusable UI component system
5. phonebook restructuring for local building/community administration
6. vendor-neutral telephony endpoint model with direct SIP as the initial mode
7. provisioning core with profiles, desired/applied revisions, and secure credentials
8. 2N, Fanvil, and Yealink provisioning adapters
9. versioned read-only Network Monitor inventory/provisioning API
10. tested DietPi/nginx/PHP-FPM/MariaDB/systemd installation and update runbook
11. migration/compatibility path for existing 0.1 installations

Google Contacts and other cloud-backed sources remain optional modules and are not part of the default appliance workflow.

## Foundation

Completed or in active foundation work:

- Composer/autoloading
- configuration layer
- MariaDB/MySQL connection
- versioned migrations
- web installer
- local email/password authentication
- secure browser sessions
- login throttling
- English/German localization foundation
- system-level user administration
- invitation creation and acceptance
- initial explicit permission model
- active invitation management
- guarded platform role management
- email-based password reset/recovery with global session invalidation
- system email delivery for invitations
- persistent security/admin audit events
- authenticated read-only audit log UI

Completed or in active v0.2 foundation work:

- generic site/building/unit persistence with immutable public UUIDs
- MariaDB integration coverage for the location hierarchy

Still planned in the foundation area:

- device UUID and network-placement metadata
- optional organizations
- organization-scoped authorization policies

## Contacts

Completed or in active work:

- local personal address-book persistence
- local contact persistence
- multiple phone numbers
- owner-scoped contact services
- soft deletion
- personal address-book and contact web UI
- owner-scoped contact search
- libphonenumber-based E.164 normalization with explicit default region
- personal address-book sharing with read/write access

Still planned:

- organization-owned/shared address books
- site/building/unit contact assignments
- local shared phonebook optimized for administrator-maintained appliance deployments

## Contact sources and imports

Completed or in active work:

- shared import-preview application boundary
- strict UTF-8 CSV preview with upload/parser limits
- writable-address-book authorization for previews
- explicit CSV confirmation with short-lived session drafts
- transaction-safe CSV persistence
- E.164-based duplicate detection with default skip and explicit force-import
- conservative merge into one unambiguous existing contact
- vCard 2.1/3.0/4.0 preview and confirmed import
- Google Contacts read-only OAuth connection
- Google Contacts full + incremental sync-token synchronization
- cron-compatible scheduled Google Contacts synchronization

For the local appliance, Google Contacts is optional and disabled from the default product flow unless explicitly enabled.

Still planned:

- future CardDAV client/synchronization
- future Microsoft 365 source

## Devices and exports

Completed or in active work:

- device management
- scoped phonebook credentials
- explicit readable address-book assignment
- exporter interface and registry
- sessionless device-facing phonebook endpoint
- JSON exporter
- CSV exporter
- Yealink Remote Phone Book exporter
- credential last-used tracking with owner-visible timestamps

Still planned:

- immutable device UUID and normalized MAC identity
- unit/location and expected network-placement metadata
- provisioning profile assignment and revision tracking
- 2N provisioning adapter
- Fanvil provisioning adapter
- expanded Yealink provisioning adapter
- future Snom, Grandstream and other adapters

## Call events

Completed or in active work:

- independent `call-events:write` device credentials
- generic JSON call-event API
- transactional call-session state machine
- Yealink Action URL normalization adapter
- secure direct Yealink Action URL callback endpoint with dedicated credential scope
- scoped caller lookup through assigned/currently-readable address books
- owner-scoped recent call history web UI with cursor pagination

Still planned:

- provider-neutral telephony endpoint model
- direct SIP/direct IP target configuration
- vendor-local direct-call mode where supported
- future external PBX/SIP-account adapter
- generic endpoint aliases for intercoms and other known callers

## Notifications

Completed or in active work:

- generic notification provider interface and registry
- encrypted user-owned notification channels
- Pushover
- email
- call-event notification rules for incoming, missed, and completed calls
- optional per-device rule scoping
- provider-failure isolation after call-state commit
- per-rule quiet hours in the user's timezone
- persistent cron-driven delivery queue
- bounded retry/backoff and stale-worker recovery
- aggregate delivery diagnostics
- owner-scoped recent delivery history
- manual retry for failed deliveries
- queued test-send action
- Web Push notification provider
- authenticated browser subscription lifecycle
- minimal installable PWA manifest/service worker without private offline caching
- automatic cleanup of expired push subscriptions
- owner-scoped notification history filtering and cursor pagination

Still planned:

- future additional providers

## Operations

Completed or in active work:

- authenticated system-admin health/diagnostics page
- scheduler/cron heartbeat persistence
- configurable stale detection for Google sync and notification delivery
- aggregate notification-queue diagnostics
- database query health check
- configurable call/notification history retention and cron cleanup
- backup/restore recovery documentation
- server-side backup/restore readiness CLI
- application-key fingerprint verification for restores
- explicit release/version identity
- update-readiness CLI and explicit migration CLI
- documented release/update and rollback process
- public device HTTP API reference in English and German

Still planned:

- DietPi local-appliance installer/runtime layout
- nginx/PHP-FPM reference configuration
- systemd timer/oneshot integration
- versioned read-only Network Monitor inventory/provisioning API
- optional Docker deployment option

## Explicit non-goals

- SIP registrar
- call routing
- RTP/media processing
- full PBX replacement
