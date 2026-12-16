# v0.2 — Trusted bulk device inventory registration

This feature addresses repetitive manual inventory work for apartment indoor stations. An authenticated system administrator may register **up to 100 pre-known devices in one transaction** by selecting one active building and one exact manufacturer/model/firmware entry, then pasting a semicolon-separated list or tab-separated rows pasted directly from Excel.

## Input and workflow

Open the independent HTTPS-only appliance v0.2 administrator UI at `/v2/admin/enrollment/batch/`. Paste one row per device, **without a header**:

```text
WE08;AA:BB:CC:DD:EE:01;Indoor WE08
WE09;AA:BB:CC:DD:EE:02;Indoor WE09
-;AA:BB:CC:DD:EE:03;Entrance station
```

Fields are `unit_code;mac_address;display_name`. A hyphen for unit code denotes a building-wide door station. Each unit code must correspond to an active unit in the selected building. The 12-digit MAC is normalized, duplicate MACs within the batch are rejected, and MariaDB rejects duplicates already present in inventory. The input is capped at 100 lines and 24 KiB; unrecognized codes, extra fields, controls, invalid or duplicate MACs cause an error.

The application first validates the **whole batch**, then writes every device in one transaction. Each device uses the existing `TrustedDeviceEnrollmentService`; the centrally configured, **default-off global model/firmware** policy decides whether the new device is also automatically promoted from `registered` to `approved`. A batch with two devices may therefore create two `registered`, two `approved`, or a mix, depending on active policy/verified capability (one selected model per batch).

Any failure—including one duplicate already registered MAC—rolls back the **entire batch**, not just the invalid row. A single sanitized `device.batch_enrolled` audit event stores the building and aggregate registered/approved counts; no MAC addresses, phone numbers, resident names or credentials.

## Limitations and security

This is **trusted admin input only**, not device-originated self-enrollment. No automatic discovery, DHCP bootstrap, provisioning secret issuance, manufacturer file rendering or device configuration happens here. The management application must be HTTPS, appliance profile and `v2.admin_enabled` on, with system-admin permission and CSRF. Policies are set separately in `/v2/admin/enrollment/`, with firmware-specific device-tested provisioning capability.

Enabling a policy does not bypass the hardware verification or authorize unauthenticated device requests. Unknown devices still cannot register by MAC alone. No production Raspberry Pi, router, network, or vendor device was changed.

**Scope:** Building selection on the batch page maps unit codes to their building; it is **not** a separate approval permission. The model/firmware policy is global across all buildings.
