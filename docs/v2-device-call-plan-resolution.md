# v0.2 — Read-only device-to-unit SIP plan resolution

This increment introduces a **vendor-independent desired-state boundary** for future 2N/Fanvil/Yealink configuration renderers. It does not expose a URL, mutate device settings, or render vendor syntax.

## Resolution path

`DeviceCallPlanResolver` takes a **server-side device ID** and reads the device catalog. It fails closed unless all of the following are true: the device exists; is active; is explicitly in lifecycle status `approved`; has both building and unit assignments; the active unit belongs to the assigned building; the building and site are active; and the unit has a validated, ordered 1–4-item direct SIP destination plan. Missing or inconsistent state resolves to `null` rather than inheriting another unit's plan.

The output `ResolvedDeviceCallPlan` contains the exact stored device identity (including its MAC), unit ID, ordered SIP URIs and a deterministic SHA-256 fingerprint. The fingerprint changes when device identity, unit assignment, destinations or destination order changes. It is an **internal change-detection fingerprint**, not authentication or a secret. The read-only target repository interface enables testing without MariaDB; the MariaDB repository implements that contract. A MariaDB smoke test exercises registration, approval, resolution and suspension using actual database repositories.

## Security and deployment boundaries

The resolver is **not** a public endpoint, authentication service, access token or provisioning artifact. It is deliberately *not wired* into `ProvisioningDeliveryService` or any manufacturer adapter. Never return the resolved plan to a client merely because an arbitrary device ID was supplied: a future caller must authenticate the device, enforce lifecycle and transport policies again and verify the per-device vendor filename before rendering.

This release does not implement outbound SIP, simultaneous ringing, PBX support, firmware-specific provisioning or a persistent applied-state journal. A later adapter must explicitly specify which targets are supported by the tested device and firmware. Do not equate four stored target URIs with guaranteed parallel ringing.

The repository does not modify production DietPi, Raspberry Pis, nginx, routers or intercom devices. No new database migrations or runtime flags are introduced.
