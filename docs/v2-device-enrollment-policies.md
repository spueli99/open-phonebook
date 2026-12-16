# v0.2 — Trusted administrator enrollment policies

This increment removes the repetitive **separate lifecycle approval click** when a system administrator registers known hardware under an explicitly configured, hardware-tested building/model policy.

## Workflow

1. A system administrator opens `/v2/admin/enrollment/` on the **appliance HTTPS-only v0.2 admin shell**.
2. Selects an active building and an exact model+firmware profile and sets one policy: **manual (default)** or **trusted administrator registration**.
3. Auto-approval can be enabled in the admin UI only if the model has a nonempty firmware profile and the catalog explicitly marks `http_provisioning` or `https_provisioning` as `device_tested`. Manufacturer documentation alone is not sufficient.
4. When the same administrator registers a known MAC/device assignment through the existing authenticated `/v2/admin/` inventory form, `TrustedDeviceEnrollmentService` uses that saved policy and performs the usual validated lifecycle transition from `registered` to `approved`. No second per-device approval action is required.
5. The policy does not alter existing devices, suspended or retired identities. Manual approval remains available.

The policy table is indexed by exact `(building_id, model_id)` and defaults to **disabled**. The policy is stored in MariaDB, with a sanitized system-user audit event in the **same transaction** as the policy update; an audit failure rolls back the setting. The one-time policy choice is not a blanket authorization for unknown devices.

## Hard security boundaries

**The entry point is administrator-created inventory**, not a device request. A device merely knowing a MAC address or querying the provisioning endpoint cannot enroll itself or be auto-approved. Existing credential issuance and transport restrictions remain unchanged. The system currently has **no automatic provisioning credential rollout, no DHCP option enrollment, no DNS/HTTP bootstrap auto-discovery, no bulk MAC import and no production manufacturer profile**.

A later opt-in bulk enrollment feature can create many pre-known device assignments at once, under the same policy, without individual approvals. Truly zero-touch discovery requires separate proof of hardware identity or pre-registered MAC inventory (MAC alone is not an authentication credential), device-scope credentials, vendor bootstrap and a safe rotation/revocation design.

For safety, a failed post-registration approval leaves a newly inserted device `registered` (not inadvertently approved). A policy marked enabled becomes effective only for subsequently registered devices whose exact model/firmware and hardware-tested provisioning capability still meet the criteria. No SIP media, video, door unlock, or real vendor configuration is delivered by this feature.

All changes are additive; migration `202612160006_v2_device_enrollment_policies` must run during an ordinary reviewed deployment, with backups. No Raspberry Pi, nginx, router or device was modified.
