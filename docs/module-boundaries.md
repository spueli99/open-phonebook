# Module Boundaries

## Goal

Open Phonebook is developed as one codebase with explicit module boundaries. Modules may depend on stable application contracts but must not reach into unrelated persistence tables or vendor implementations.

The objective is modularity without creating unnecessary microservices.

## Core modules

### Identity and Access

Responsibilities:

- users
- authentication
- sessions
- roles and permissions
- invitations
- password recovery

Must not depend on device vendors or telephony configuration.

### Phonebook

Responsibilities:

- address books
- contacts
- phone numbers
- local WEG/building contacts
- service providers
- residents/contact assignments
- CSV/vCard import

External contact sources are optional adapters.

Google Contacts remains an optional source module and is disabled by default for the local appliance profile.

### Property / Location

Responsibilities:

- site
- building
- unit
- unit labels/numbers
- contact-to-unit association

This module represents physical/logical placement without containing switch configuration.

### Devices

Responsibilities:

- immutable device identity
- vendor/model metadata
- MAC/serial identifiers
- activation state
- unit/location assignment
- references to expected network placement
- capabilities

It must not contain vendor-specific provisioning rendering.

### Telephony

Responsibilities:

- telephony endpoint abstraction
- direct SIP target
- vendor-local direct-call identity
- future PBX extension/account
- future registrar/provider metadata
- call-event normalization

Open Phonebook does not become a SIP registrar or media server.

### Provisioning

Responsibilities:

- provisioning profiles
- device/profile assignment
- desired revision
- applied/reported revision
- configuration generation
- vendor adapter registry
- secure provisioning endpoint/authentication
- provisioning audit events

Vendor adapters translate the neutral model to vendor-specific formats or APIs.

### Notifications

Responsibilities:

- channels
- rules
- quiet hours
- queue
- delivery status/history

Providers remain adapters.

### Operations

Responsibilities:

- health/readiness
- scheduled task state
- backup/restore readiness
- update readiness
- retention
- local appliance runtime diagnostics

### Monitoring Integration

Responsibilities:

- exposing desired/inventory/provisioning state
- accepting or reading allowed monitor correlation data where explicitly designed
- stable API contracts
- no direct database sharing

The Network Monitor remains authoritative for observed switch/port/link/MAC state.

## Dependency direction

Preferred dependency direction:

```text
Web / CLI / systemd entry points
            |
            v
       Application
            |
            v
    Domain contracts/models
            ^
            |
 Infrastructure / persistence / vendor adapters
```

Vendor adapters depend on core contracts. Core contracts never depend on vendor adapters.

## Forbidden coupling

Examples of forbidden design:

- a view executing SQL directly
- a Fanvil class writing to a contacts table
- a 2N adapter containing authorization rules
- the Network Monitor reading Open Phonebook tables directly
- Open Phonebook reading switch databases/files directly
- a provisioning endpoint reusing a human session password
- Google Contacts being required to create a local contact
- a systemd unit containing application business logic

## Optional modules

Optional modules must be feature-gated through explicit capability/module configuration.

Examples:

- Google Contacts
- Web Push
- external notification providers
- future PBX adapter
- future CardDAV/Microsoft 365 sources

Disabled modules must disappear from navigation and scheduled work and must not create runtime failures.

## Module acceptance checklist

A new module is not complete until it has:

- documented purpose and boundary
- domain/application interface
- authorization model
- persistence/migration plan
- secret handling plan
- audit/logging classification
- tests
- operational/readiness behavior
- backup/restore implications
- UI placement
- API contract where external integration exists
