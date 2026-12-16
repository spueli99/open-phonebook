# v0.2 Provisioning HTTP pilot and administration

**Development pilot, not production release.** This increment introduces a network-accessible endpoint and a minimal operator page, both deliberately disabled by default. Existing v0.1 endpoints and deployment settings remain unchanged.

## Routing

- `GET /v2/provision/`: HTTP Basic username = device UUID, password = the per-device randomly generated credential. The route uses the request transport (HTTP/HTTPS), checks the configured transport policy, device approval, the current profile revision and the registered adapter.
- `GET/POST /v2/admin/provisioning/`: system administrators only; admin session, CSRF token and **HTTPS are mandatory**. Provides one-time issue/rotation, revoke and publish of a non-secret display-name profile revision. This is a minimal pilot form, **not the future v0.2 AppShell**.

The provisioning endpoint uses the existing per-IP device-request throttle, private/no-store response headers, hides internal errors and does not accept a credential from a URL. Other HTTP methods are rejected. Only the synthetic `Open Phonebook Test / Provisioning Probe` adapter is registered; it returns a tiny, non-secret text response with the active profile revision.

**None of 2N IP Verso 2.0, Fanvil or Yealink are supported by this pilot renderer.** Their real configuration file naming, syntax, feature parameters and firmware behavior still need model-specific verified samples and hardware tests. A request from an unsupported real device fails closed with no configuration. Do not configure production endpoints with this experimental URL.

## Activation (development only)

The two routes are exposed only if `app.deployment_profile = 'appliance'` and `provisioning.enabled = true` in private `config/local.php`. Defaults remain **disabled**, including HTTP. Set `provisioning.allow_http = true` only for isolated lab testing with synthetic credentials. The admin page always requires TLS even when provisioning HTTP is enabled.

Example **configuration fragment** to be merged into existing local configuration (never replace or publish secrets):

```php
return [
    'app' => ['deployment_profile' => 'appliance'],
    'provisioning' => ['enabled' => true, 'allow_http' => true],
];
```

This does not configure nginx, LAN access rules, MariaDB or actual devices; do not activate on the productive Raspberry Pi before release-specific installation, backup and rollback checks. To disable the pilot, set `enabled` to `false` and remove routing/firewall exceptions.

The real device credential is not derived from MAC or IP and is never stored plaintext in MariaDB. Rotate/revoke it from an authorized administrator session. Avoid using live SIP secrets: profiles currently accept only strictly validated non-secret scalar values.

## Local SSH administration before HTTPS

Until a browser-trusted HTTPS admin interface exists, a root-only **local command-line** path can administer pilot credentials over a trusted SSH session (e.g. WireGuard plus SSH). The CLI refuses non-root users and non-appliance profiles. It does not publish an additional network service.

```sh
sudo php bin/v2-provisioning.php issue DEVICE_UUID
sudo php bin/v2-provisioning.php revoke DEVICE_UUID
sudo php bin/v2-provisioning.php show DEVICE_UUID
sudo php bin/v2-provisioning.php publish DEVICE_UUID revision-01 'Test Station'
```

The `issue` command prints a password **exactly once** to the terminal. Do not copy it into shell commands, tickets, terminal session recordings, or logs. Immediately store it in an administrator-controlled password manager. On suspected disclosure, rotate or revoke it. An already-approved, active device is required for `issue`; a real device still needs the proper vendor-specific adapter, which is not yet available.

The CLI does not replace a full authorization/audit interface; root access to the appliance is the authorization boundary. Protect SSH keys and restrict root access. The HTTP device endpoint remains disabled unless explicitly enabled in private configuration.

## Safety and residual risks

1. **HTTP Basic is plaintext over HTTP** (base64 is not encryption). If used, keep the test VLAN isolated; a network observer can steal credentials. Operational HTTPS for each device requires verified certificate trust.
2. The administrative page uses existing system-admin login/session and CSRF verification, but it does not yet include a dedicated audit log or mature v0.2 AppShell. Therefore it is not approved for production credentials.
3. Per-IP throttling is reused from legacy endpoints and adds failure writes; distributed attempts and compromised clients require additional defenses. Never publish this endpoint on the Internet.
4. No automatic hardware onboarding, vendor filenames or DHCP option handling is implemented. No new app-specific REST authorization contract or configurable per-model renderers are implemented.
5. The administrator must create and approve an appropriate inventory device before issuing a credential; this pilot does **not** create devices. Do not use manual SQL bypassing validated management services.
6. For security and SD-card health: do not log Basic authorization headers, secrets, or profile contents; keep DB and access-log writes bounded. Enforce the firewall externally on the RB5009. The Network Monitor remains the source of observed network state.
7. For successful real vendor deployment we still require model/firmware-specific exported configuration fixtures, safe parameter mapping, SIP-secret encryption, negative tests, audit, restore/rollback and live devices.

## Verification

- `BasicDeviceCredentialsTest` verifies native and fallback Basic parsing and invalid user/headers.
- `PilotProbeAdapterTest` rejects real manufacturers and tests the synthetic payload.
- Existing MariaDB integration smoke now covers authenticated delivery of the active synthetic revision, as well as password rotation and suspension.
- CI checks new public PHP syntax, and the original PHP 8.3/8.4/static-analysis/real-MariaDB pipeline remains mandatory.

See [provisioning core](v2-provisioning-core.md) and [lifecycle](v2-device-lifecycle.md).
