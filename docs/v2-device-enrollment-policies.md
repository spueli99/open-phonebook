# v0.2 — Global tested model / firmware approval

There is **one explicit approval policy for each exact device model and firmware profile across the entire appliance**. Buildings and apartments are required only to assign devices, addresses, intercom endpoints and call plans. They are **not approval scopes**.

## Administrator flow

1. On the local appliance over HTTPS, open `/v2/admin/enrollment/`, select a model / firmware profile and set **trusted auto-approval** once.
2. Enabling this policy requires a nonempty firmware profile and a device-tested HTTP or HTTPS provisioning capability. Documentation alone does not count as a device test.
3. Register a pre-known MAC using the admin inventory form, or paste many MACs into `/v2/admin/enrollment/batch/`. All active buildings and their correctly assigned units use the **same model policy**. A matching device advances from `registered` to `approved` automatically, with no second click.
4. Unknown devices, unregistered MACs, mismatched model/firmware, inactive locations and untested capabilities do not gain approval. Existing suspended/retired devices remain unchanged. Administrators may still manually suspend or recover individual devices when necessary.

A new additive migration `202612160007_global_model_enrollment_policy` replaces `v2_device_enrollment_policies` with `v2_model_enrollment_policies`. The old building-scoped grants are **not promoted** to global permissions: policies start disabled and require one deliberate central approval after migration. This avoids silently broadening privileges. Run migrations only during a backed-up, reviewed deployment; no live appliance has been changed by merging code.

Global policy updates require authenticated authorized admin, HTTPS and CSRF. MariaDB persists the policy and a sanitized audit event in one transaction, using the global `system` audit scope and model ID in metadata.

## Operational boundaries

Model approval is an **inventory/lifecycle permission**, not proof of working SIP audio, door release, video, preview, or firmware-specific configuration rendering. The actual vendor configuration and secure authenticated delivery still require a separately hardware-tested adapter and explicit opt-in transport policy. There is no unauthenticated device self-registration, discovery, automatic credential issuance or live auto-provisioning here. MAC alone is not authentication; the batch operation is restricted to known devices submitted by an administrator. VLAN/firewall controls remain independent network policy.

No Raspberry Pi, router, switch, SIP endpoint or running installation was modified.
