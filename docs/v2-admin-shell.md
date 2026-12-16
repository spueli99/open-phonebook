# Open Phonebook v0.2 — Independent administrator AppShell

**Status: development pilot, not production release.** This increment introduces a separate responsive interface with live MariaDB inventory and controlled administrative mutations. Existing v0.1 pages and active installations remain untouched.

## Route, access and activation

- URL: `/v2/admin/`.
- **Disabled by default** by `v2.admin_enabled = false` in `config/defaults.php`.
- Only runs for `app.deployment_profile = 'appliance'`, with an already installed application and an authenticated **system administrator** holding `ManageProvisioning`.
- **HTTPS is mandatory for every v0.2 browser admin operation**. The previously added root-only local CLI remains an option for a controlled local HTTP device pilot without exposing administrator credentials in plaintext.
- All mutations use POST, a server-session CSRF token and POST/Redirect/GET. Unsupported methods, unauthenticated sessions and non-appliance hosting deployments fail closed.
- The admin template and stylesheet are entirely new (`src/V2/Admin/AdminDashboardView.php`, `public/v2/assets/admin.css`), independent of the legacy `AppChrome` UI.

In the private `config/local.php` on an isolated test **appliance**, merge the following config values into your existing configuration; do not overwrite database or app keys:

```php
'v2' => [
    'admin_enabled' => true,
],
```

This flag **does not** enable device provisioning (`provisioning.enabled` is separate and remains false). Do not activate on the productive Pi until deployment, isolation, backups and recovery are reviewed.

## What the UI does

- A top-level dashboard with counts of sites, buildings, units and managed devices, based on actual database rows.
- Hierarchical site → building → unit inventory, including empty states and inactive-building markers.
- Device list with manufacturer/model, MAC, building/unit assignment and current lifecycle state.
- Register a device by choosing a catalog model, a valid building and optional unit. `DeviceManagementService` checks the model/identity and active site/building/unit consistency. MAC uniqueness is enforced by MariaDB.
- Add a new manufacturer/model name with optional firmware profile; no hardcoded manufacturer or site list.
- Approve or suspend managed devices using the established lifecycle service. **Retirement is intentionally not exposed in the pilot UI** because it is irreversible.
- Navigation placeholders for provisioning and direct-SIP/PBX. A link goes to the existing independent HTTPS-only provisioning pilot, which has a separate feature gate.

## Security and quality

All dynamic site/unit/device/model/CSRF/message values are HTML-escaped. Names are not interpreted as markup. The view outputs no secrets and makes no live network calls. Prepared statements are used in repositories. Only the exact permitted actions are handled; exceptions are converted to a generic status message and **must not expose SQL details or credentials**.

The UI uses shared existing login/session infrastructure only. It **does not** reuse v0.1 HTML views or hardcode the WEG address, houses, or VLANs. An audited, redesigned login/identity layer and independent v0.2 location repository are future work. The current model list loads even inactive models; the backend validates assignments. A later update should add paginated inventory queries as data volume grows rather than exposing unbounded lists.

### Test coverage

- `AdminDashboardViewTest`: hierarchical rendering, model/status labels, CSRF form, empty states, escaping malicious strings and no actions for retired devices.
- `V2AdminOverviewMariaDbSmoke.php`: creates a real site, building, apartment, Yealink SIP-T54W model and approved device; verifies that the overview read layer retrieves them all.
- Existing CI continues to check PHP 8.3, PHP 8.4, static analysis, lint and all MariaDB migrations.

### Still pending

A fully standalone v0.2 authentication/authorization layer, localization, accessible device editing/reassignment, profile inheritance, direct-SIP call targets, PBX implementation, vendor-tested 2N/Fanvil/Yealink configuration, audited admin actions, encrypted SIP secrets, and a release-grade DietPi installer with nginx routing and backup/restore. This is **not** a claim of a completed v0.2 application.

See [foundation](v2-foundation.md), [device lifecycle](v2-device-lifecycle.md), [provisioning pilot](v2-provisioning-http-pilot.md) and [vendor formats](v2-vendor-file-formats.md).
