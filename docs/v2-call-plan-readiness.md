# v0.2 — Conservative call-plan provisioning readiness preview

This is a **read-only, local operator / internal service** preview, *not* vendor configuration generation or deployment.

`CallPlanReadinessService` uses the approved-device resolver from PR #67 to assess prerequisites for converting a unit SIP plan into a future vendor artifact. The result is a non-secret `CallPlanReadinessReport` with a status, destination count and desired-state fingerprint only. **No SIP URI or password is printed by the CLI**, and no network request or device delivery is performed.

| Result | Meaning |
| --- | --- |
| `no_eligible_plan` | Device not approved/active, invalid association, or no unit targets |
| `model_unverified` | Missing exact matching manufacturer/model or firmware profile |
| `capability_unverified` | `direct_sip` not marked `device_tested`; for 2–4 targets, `multiple_call_targets` also must be device tested |
| `vendor_renderer_unavailable` | Verified prerequisites but no explicitly approved, model+firmware-specific vendor declaration |
| `ready_for_offline_review` | An explicit future vendor declaration matches; **still not authorized for device delivery** |

No vendor declaration ships in the production service. Even the existing, opt-in Yealink SIP-T54W label-only CFG adapter cannot qualify as a verified SIP call-plan renderer.

## Local read-only inspection

On an isolated appliance development instance with its own configured MariaDB and existing v0.2 data:

```bash
php bin/v2-call-plan-readiness.php '123e4567-e89b-42d3-a456-426614174000'
```

Supply a **real existing v4 UUID** for the selected device. The command accepts CLI use only and the appliance deployment profile; it does not depend on activating `provisioning.enabled`, nor does it enable provisioning. Protect shell access and terminal histories. Nothing is written to the database.

## Future implementation gate

Manufacturer-specific reviewers will need firmware-identical, scrubbed 2N / Fanvil / Yealink exports, live device acceptance, known rollback, and verified SIP capability tests. The `VendorCallPlanReadinessInterface` is a declaration contract only, not a way to bypass authentication or manufacture config. Real provisioning must additionally enforce per-device authentication, isolated credentials, transport policy, exact filename binding, device lifecycle, secrets, audit and configuration revision tracking.

This change does **not** create an HTTP route, a PBX integration, SIP calling, video/preview or door release. No network, DietPi, nginx or production device changes are made.
