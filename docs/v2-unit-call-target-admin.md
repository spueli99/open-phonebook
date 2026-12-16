# v0.2 — Administrator editor for direct SIP call targets

**Development pilot, not installed.** The new `/v2/admin/call-targets/` page builds on the independent v0.2 admin shell. It requires the appliance deployment profile, `v2.admin_enabled=true`, HTTPS, an authenticated system administrator with `ManageProvisioning`, and CSRF validation.

An administrator selects a known active unit, views the current ordered destinations, edits up to four addresses, or explicitly clears the unit plan. The request validates every nonempty address with `DirectSipDestination` and stores a `UnitCallTargets` via the repository introduced in PR #64. Empty save is rejected; clearing must use the dedicated action. Failed POST requests reveal no database errors and use POST/Redirect/GET.

An audit event of type `unit.call_plan_saved` (with count only) or `unit.call_plan_cleared` (without SIP addresses) is inserted into the existing audit table within the same transaction. The new `unit` audit target uses the existing unit numeric ID. Audit write failure rolls back the plan change. No SIP URI, credential, resident name, or other sensitive call data is stored in audit metadata.

**Known limitations:** There is no auto-discovery, device renderer for this data, call delivery, door-unlock control, ringing groups, or PBX integration. The edit form cannot be used over HTTP, even if an isolated HTTP provisioning pilot is enabled. No changes were made to nginx, DietPi, production devices, or Internet-facing hosting. Include this page in appliance deployment routing only after independent verification. Existing backups must include the v0.2 SIP targets table and audit history.
