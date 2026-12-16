# Open Phonebook

Open Phonebook is a self-hosted, local-first phonebook, device-management, telephony-integration, and provisioning platform for IP phones and intercoms.

## Project goals

Open Phonebook is designed to stay vendor-neutral, modular, secure, and extensible while solving practical local deployments first:

- canonical local phonebook and contact data
- optional sites, buildings, units, residents, and service-provider structure
- device inventory with stable device identity and network-placement metadata
- direct SIP / direct IP operation without requiring a PBX
- future PBX/SIP-account integration without replacing the device model
- profile-driven provisioning
- vendor adapters for 2N, Fanvil, Yealink, and future devices
- device-specific phonebook exports
- generic call-event processing and call history
- notifications through replaceable providers
- optional external contact sources such as Google Contacts
- documented integration with external network monitoring
- safe backup, restore, update-readiness, and audit boundaries

The core must remain vendor-neutral. Device vendors, contact providers, notification services, PBX integrations, and provisioning formats are adapters around stable application contracts.

## Deployment profiles

Open Phonebook uses one codebase with deployment profiles rather than long-lived product forks.

### Local appliance

Reference direction:

- DietPi / Debian-compatible Linux
- nginx
- PHP-FPM
- MariaDB
- systemd timers and oneshot services
- local/private management and provisioning networks
- no mandatory Internet dependency

### Shared hosting

Conventional PHP shared hosting with MariaDB/MySQL and cron-compatible scheduled jobs remains supported.

See [Local Appliance Architecture](docs/local-appliance.md).

## Technology direction

- PHP 8.3+ during the current transition
- MariaDB/MySQL
- Composer
- server-rendered PHP with minimal vanilla JavaScript
- API-first integration boundaries
- versioned database migrations
- responsive light/dark web UI
- UI localization: English and German
- source code, API, database schema, and development documentation in English
- no mandatory Node runtime
- no mandatory container runtime
- no mandatory continuously running worker

## Non-goals

Open Phonebook is not a PBX and does not provide SIP registration, SIP routing, RTP/media handling, or media proxying.

It may configure direct SIP endpoints and later integrate with an external PBX or SIP registrar through adapters.

Open Phonebook also does not replace the Network Monitor. It owns desired device/provisioning state; the monitor owns observed network state.

## Status

Pre-release.

The existing 0.1 foundation remains the validated functional baseline. Development is transitioning toward the v0.2 local-appliance architecture while preserving reusable security, contact, device, call-event, notification, audit, backup, and update components.

There is no stable release yet. Production use must follow the documented backup, update-readiness, and security guidance.

## Documentation

See the [docs](docs/) directory.

Key v0.2 documents:

- [Local Appliance Architecture](docs/local-appliance.md)
- [Module Boundaries](docs/module-boundaries.md)
- [UI Design System](docs/ui-design-system.md)
- [Direct SIP and Future PBX Integration](docs/direct-sip.md)
- [Network Monitor Integration](docs/monitor-integration.md)
- [DietPi Local Appliance Deployment](docs/deployment-dietpi.md)

## License

MIT
