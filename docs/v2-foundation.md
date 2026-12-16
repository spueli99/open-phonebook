# Open Phonebook v0.2 — Greenfield Foundation

Status: **architecture foundation / not deployable**. The production v0.1 application and its active endpoints are unchanged.

## Intent

Version 0.2 is a clean, modular implementation, not a series of fixes to the previous UI. The first foundational types live in `src/V2/` so they can be independently exercised by the existing quality pipeline. No v0.2 web entry point, database schema, administrator interface, or provisioning server exists yet.

## Explicit requirements

- First target: Raspberry Pi 4 / DietPi, SD-card only; SSD migration must be possible without changing device identities.
- One codebase, modular modules; portable beyond WEG 13180. Buildings, apartments and VLANs are configured data, not hardcoded rules.
- Admin-only initial interface, more than one administrator supported. Resident portal is deferred; authorization must support later unit-scoped capabilities without granting provisioning secrets.
- MariaDB/MySQL is mandatory as a supported engine. SQLite is an optional additional engine to implement and test, **not an already supported backend**. Repositories and migrations must be separated by backend while the domain remains independent of SQL.
- Device vendors initially: 2N, Fanvil, Yealink. Vendors implement `VendorProvisioningAdapterInterface`; model profiles describe supported features and firmware caveats. Never claim a device feature without a documented model/firmware test.
- Telephony starts with direct peer-to-peer SIP. A PBX mode is a separate implementation of `TelephonyAdapterInterface`; domain assignments remain stable when changing mode.
- Provisioning is device-initiated (pull). Manually entered server address and device credentials are the default onboarding path; DHCP discovery remains optional.
- HTTP must be an explicitly selectable initial local transport, with a staged transition to HTTPS by device. **HTTP exposes configuration and credentials**; local access restrictions do not encrypt it. No default real SIP secrets via HTTP in automated tests or examples.
- HTTPS CA trust must be verified for each real device/firmware before requiring HTTPS; do not assume working KAS/DNS-01 automation.
- Open Phonebook is authoritative for desired device configuration, identities and provisioning revision; WEG Network Monitor is authoritative for observed network health, switch port, PoE and learned MAC. Do not invent observations for devices behind private routers/NAT.
- Backups, restore verification, bounded retention, secure secrets, clean code, tests, and packaged German/English documentation are release requirements.

## Current code contracts

| Component | Purpose | Implementation status |
|---|---|---|
| `DeviceIdentity` | Immutable device ID, manufacturer, model, normalized MAC | Added with unit tests |
| `ProvisioningRequest` | Device-scoped revision and validated HTTP(S) URL | Added with unit tests |
| `Transport` | HTTP and HTTPS selection | Added |
| `ProvisioningArtifact` | Generated config content with MIME type and revision | Added |
| `VendorProvisioningAdapterInterface` | Independent model-specific serialization | Interface only |
| `TelephonyMode` | Direct SIP / PBX | Added |
| `TelephonyAdapterInterface` | Resolve abstract call destinations | Interface only |

A MAC address is an inventory key, **not an authentication secret**. Future device authentication must verify a separate revocable credential; each device must be authorized for only its own configuration. No secrets in URLs, access logs, or plaintext audit records. Configuration output should default to no-store and be versioned. Never trust vendor-provided filenames without a strict allowlist.

## Module boundaries

- **Core**: sites, buildings, units, contacts, users, roles.
- **Devices**: inventory, owner/unit assignment, vendor/model capabilities, lifecycle.
- **Provisioning**: device authentication, profiles, rendering adapters, revision history, secure delivery.
- **Telephony**: desired call topology, direct SIP adapter, future PBX adapter.
- **Operations**: backup, restore, upgrades, audit and health.
- **Monitor integration**: read-only desired-state API/export, with no network probing or ownership of observed state.
- **Presentation**: new design system and administrator AppShell; no reusable dependency on legacy web UI.

The core must never depend on an individual manufacturer, DHCP server, PBX implementation, SQL driver, or web framework. Adapters depend inward on stable contracts.

## Network and deployment

The WEG reference has door stations in VLAN 330, optional tenant stations in VLANs 301–324 and the appliance in VLAN 390. DHCP reservations are optional and cannot be relied on behind tenant-managed NAT. Inter-VLAN SIP signaling, RTP, media and door access need explicit firewall and physical-device tests. Do not apply firewall changes from the application without a reviewed operator action.

The Pi 4's SD-card write load must remain bounded. High-frequency network observations are never duplicated into the Phonebook DB. The production WEG Monitor remains untouched until a separate reviewed rollout.

## Definition of done for each future module

1. Typed contract and implementation with security boundaries.
2. Unit tests, relevant MariaDB and (once implemented) SQLite integration tests; CI green.
3. Supported models/firmware behavior documented with source and physical verification status.
4. German and English operator documentation shipped in the same versioned package.
5. Rollback, data migration, backup and security impact assessed.
6. No merge or deployment with unresolved CI failures.

## Implementation order

1. Core modules, database-neutral domain objects, explicit persistent repositories; decide the default local database through tests, not assumption.
2. Authentication/authorization and admin AppShell, with documented design tokens and components.
3. Device models, capabilities, profiles and the first actual vendor adapter.
4. Device-authenticated pull provisioning, revision and audit workflows.
5. Direct-SIP topology and inter-VLAN pilot tests, then monitoring integration.
6. Optional DHCP onboarding and PBX adapters after the initial system is proven.

See the legacy v0.1 operation documentation in the parent `docs/` folder for the live service; this v0.2 plan does not supersede production runbooks.
