# Local Appliance Architecture

## Purpose

Open Phonebook v0.2 introduces a first-class local-appliance operating model for small buildings, residential communities, offices, and other installations that require a local phonebook, device inventory, direct SIP endpoints, and vendor-neutral provisioning without depending on a cloud service or PBX.

The appliance profile is local-first. Existing shared-hosting support remains a supported deployment profile, but local appliance requirements drive the v0.2 architecture.

## Product responsibilities

Open Phonebook is responsible for:

- canonical phonebook and contact data
- locations, buildings, units, and resident/contact assignments
- device inventory
- device-to-unit and device-to-network-placement metadata
- vendor-neutral telephony endpoint configuration
- direct SIP target definitions
- optional future PBX/SIP account configuration
- device phonebook exports
- provisioning profiles and generated device configuration
- provisioning state and revision tracking
- call-event ingestion and call history
- notification rules and delivery
- administration, audit, backup, restore, and update readiness
- a documented local integration API for external monitoring

Open Phonebook is not responsible for:

- SIP registration
- SIP routing
- RTP/media forwarding
- acting as a PBX
- network switching or routing
- replacing the Network Monitor

## Deployment profiles

The codebase must support deployment profiles rather than long-lived product forks.

### Shared hosting

Configuration profile: `shared_hosting` (current backward-compatible default).

Typical stack:

- Apache or provider-managed web server
- PHP runtime
- MariaDB/MySQL
- cron-compatible scheduled jobs
- no privileged local network access required

### Local appliance

Configuration profile: `appliance`.

Reference stack:

- DietPi
- nginx
- PHP-FPM
- MariaDB
- systemd timers and oneshot services
- optional local-only provisioning endpoints
- restricted management access from trusted LAN/VPN networks

The same domain and application code is used for both profiles. Modules may be enabled or disabled by deployment/profile configuration.

## Local-first behavior

The local appliance must remain useful without Internet access.

The following functions must not require external connectivity:

- authentication
- phonebook maintenance
- device inventory
- direct SIP configuration
- provisioning
- local call-event ingestion
- local monitoring integration
- backup/restore
- administration

Cloud-backed contact sources and external notification providers are optional modules.

## Availability principle

Open Phonebook must not become a media-path dependency.

After compatible devices are provisioned, direct SIP/IP communication between an intercom and an indoor endpoint should continue even when the Open Phonebook appliance is unavailable.

Provisioning and management may temporarily be unavailable during an appliance outage, but already configured endpoints must remain able to communicate where the vendor/device architecture permits it.

## Canonical local model

The local appliance introduces the following conceptual hierarchy:

```text
Site
├── Building
│   └── Unit
│       ├── Residents / contacts
│       └── Devices
├── Shared contacts
├── Service providers
├── Devices
├── Telephony endpoints
├── Provisioning profiles
└── Network placement references
```

These concepts must remain generic. A deployment may choose to use only a subset.

The first v0.2 persistence foundation implements `Site → Building → Unit` as generic records with immutable UUID v4 public identifiers. Deployment-specific names and numbering are stored as data rather than encoded in application logic.

## Device identity

A device receives an immutable application identifier.

Network and vendor identities are attributes, not the primary key:

- device UUID
- MAC address
- vendor
- model
- serial/vendor identifier where available
- current/expected IP address
- unit/location assignment
- expected VLAN
- expected switch/port reference
- telephony mode
- provisioning profile
- desired provisioning revision
- reported/applied provisioning revision

MAC addresses are useful integration keys but must not replace the immutable internal device ID.

## Telephony modes

Telephony configuration must use a provider-neutral model.

Initial modes:

- direct SIP / direct IP
- vendor-local direct calling where supported

Future modes:

- PBX extension
- SIP registrar/account
- external SIP provider

The data model must not require migration from one device entity to another merely because a device changes telephony mode.

## Provisioning

Provisioning is profile-driven.

Shared values belong to a profile, for example:

- SIP behavior
- phonebook endpoint
- NTP
- language
- VLAN behavior
- ring/display settings
- programmable keys
- camera/door-control behavior
- firmware/update policy

Per-device values are separate, for example:

- unit
- MAC
- IP
- SIP target or extension
- device name
- door station relation

Vendor-specific rendering belongs behind provisioning adapters.

Initial target adapters:

- 2N
- Fanvil
- Yealink

The core must not contain vendor-specific configuration keys.

## Modules

The default appliance product navigation is:

- Dashboard
- Phonebook
- Devices
- Telephony
- Provisioning
- Notifications
- Administration

Optional modules such as Google Contacts, Web Push, or future PBX integrations must not be required for the local appliance.

See [Module Boundaries](module-boundaries.md).

## Monitoring relationship

Open Phonebook owns desired state and provisioning state.

The Network Monitor owns observed network state.

The two systems integrate through a documented local API and stable identifiers. Neither application should duplicate the other's primary responsibility.

See [Network Monitor Integration](monitor-integration.md).

## Security baseline

Local-only deployment does not mean trusted deployment.

The appliance must retain the existing security boundaries:

- authenticated administrative UI
- explicit authorization
- CSRF protection
- scoped device credentials
- encrypted secrets at rest
- prepared database statements
- output escaping
- auditable privileged changes
- rate limiting where endpoints are exposed
- backup/readiness verification
- no secrets in logs
- least-privilege system services

Provisioning credentials require additional separation from human authentication and from phonebook/call-event credentials.

See [Security](security.md).

## Evolution rules

New features must follow these rules:

1. Business rules do not live in views, templates, vendor adapters, or shell scripts.
2. Vendor-specific behavior is isolated behind interfaces/adapters.
3. Deployment-specific behavior is isolated behind deployment/runtime abstractions.
4. Optional modules must be removable without breaking unrelated core modules.
5. The local appliance must remain operable without cloud dependencies.
6. Monitor integration uses documented contracts, not direct database coupling.
7. Database migrations must be additive and versioned.
8. Security controls are part of feature acceptance, not post-release cleanup.
