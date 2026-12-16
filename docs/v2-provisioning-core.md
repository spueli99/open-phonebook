# Open Phonebook v0.2 — Secure provisioning core

**Status: core and MariaDB storage with tests; no HTTP endpoint or production vendor renderer is exposed.** This increment deliberately does not activate provisioning on an existing ALL-INKL host or DietPi installation.

## Credential lifecycle

An administrator-facing future service can issue a **distinct 256-bit random password per approved, active device**. The device UUID is the username. The secret is returned once in an `IssuedDeviceCredential` result and only a PHP `password_hash` is persisted in `v2_provisioning_credentials`. Issuing again rotates the secret immediately and invalidates the previous one; revocation deletes the credential row. Calling code must never log, cache, or show the plaintext password to unauthenticated users.

`DeviceCredentialService::authenticate` checks the current device state each time. Unknown, inactive, suspended, registered and retired devices are denied, even with a correct password. A MAC address is not proof of identity. The forthcoming HTTP controller must verify admin permissions before calling `issue` or `revoke`.

## Versioned profiles

`v2_provisioning_profiles` stores immutable device-scoped revisions. `v2_provisioning_assignments` points at the current revision, updated transactionally. The profile type accepts a limited, strictly typed non-secret setting map and rejects password/token/credential-like keys. **SIP secrets and vendor-specific sensitive parameters are not yet supported in profiles**; a dedicated encrypted secret reference and per-vendor schema must precede production use.

Revisions are stable configuration identifiers, not guaranteed cryptographic checksums. Published revision identifiers are unique per device; an existing revision cannot silently be overwritten.

## Transport and rendering

The `ProvisioningDeliveryService` verifies device credentials and approved status, loads the current device profile, checks the HTTP(S) transport policy and selects a supporting vendor adapter. An unknown model or missing renderer fails closed. HTTP is off by default at the service-policy level; the installer must explicitly opt in for a controlled local pilot. HTTPS can be used without changes to the profiles.

**No concrete configuration generator for 2N, Fanvil or Yealink has been claimed.** Their model/firmware-specific syntax, authentication schemes, TLS behavior and SIP settings must be validated before enabling live device downloads. There is intentionally no public `/provision/` web endpoint in this change.

## Pending HTTP controller and security gate

Before an endpoint is released, it must implement:

1. Exact device ID and Basic authentication header parsing, with no passwords in URLs or query strings.
2. Uniform deny response for unknown/blocked/wrong-credential devices without leaking inventory presence; authentication rate limiting and conservative timeouts.
3. No-store, nosniff, no-cache headers; no credential/profile bodies in HTTP access logs or diagnostics.
4. Dedicated per-device access controls, restricted VLAN/firewall exposure, optional TLS trust enforcement and no open redirect.
5. Authenticated admin-only issuance, rotation, revocation and profile changes with CSRF protection, audit records and recovery procedures.
6. Encryption/key management for any future SIP credentials before including them in configuration files.
7. Actual 2N/Fanvil/Yealink physical-device acceptance tests, negative-case tests and firmware-specific documentation.

Local HTTP **does not encrypt credentials or profiles**. Do not send production SIP passwords via HTTP; isolate early test devices and migrate to HTTPS when supported and tested. The previously rejected ALL-INKL/KAS ACME workflow is not assumed to be available.

## Persistence and backup

`Version202612160004` adds three new MariaDB tables and is registered in the normal migration runner. The DB holds credential hashes and non-secret settings only. Back up the DB and app configuration before migration; test restore, keep writes event-driven rather than per-poll (SD-card-first), and treat schema rollback as a separate task.

PHP unit tests exercise credential issuance, denial of suspended devices, HTTP opt-in policy, profile validation and adapter dispatch. A real MariaDB smoke test covers history/current revision, hash storage, credential rotation, suspension and revocation. A SQLite implementation is not present.

See [foundation](v2-foundation.md), [device catalog](v2-device-catalog.md), and [device lifecycle](v2-device-lifecycle.md).
