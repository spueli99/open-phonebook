# v0.2 — Vendor filename contracts and Yealink CFG prototype

**Development status:** Vendor filename resolution is implemented for 2N IP Verso 2.0, Fanvil i56A/i506W/i501, and Yealink SIP-T54W. **Only a limited Yealink SIP-T54W non-secret CFG generator is implemented; it is disabled by default and is not certified on physical hardware.** No production-ready SIP account provisioning, 2N XML generator or Fanvil CFG/XML generator exists yet.

## Source-backed filename conventions

| Manufacturer | Model | Per-device filename | Source |
|---|---|---|---|
| 2N | IP Verso 2.0 | `verso2-xx-xx-xx-xx-xx-xx.xml`, lower-case, dashed MAC | [2N Configuration Manual: 5.6.6 Auto Provisioning](https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace) |
| Fanvil | i56A, i506W, i501 | `xxxxxxxxxxxx.cfg`, 12-digit lower-case MAC; **the convention is vendor-general, model acceptance pending** | [Fanvil Auto Provision Description, §4.1/4.2](https://www.fanvil.com/upload/files/20220908/14236fj0z8.pdf), [i56A manual](https://www.fanvil.co.uk/downloads/pdf/fanvil-i56a-user-manual.pdf) |
| Yealink | SIP-T54W | `xxxxxxxxxxxx.cfg`, 12-digit lower-case MAC | [Yealink Auto Provisioning Guide, Managing Configuration Files](https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa) |

**Yealink model switch:** SIP-T54W is the selected model; SIP-T42U is no longer supported by the pilot generator. The T54W model-wide common file is `y000000000096.cfg` according to [Yealink T54W configuration file management](https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa). This app currently serves only the per-device MAC CFG, **not** that common CFG or a boot file. No existing T42U inventory is automatically changed.

**Do not confuse 2N IP Verso 2.0 (`verso2`) with original 2N IP Verso (`hipve`).** Model prefix and MAC separators matter. Not all devices fetch a single file: 2N also requests model-common XML, and some Fanvil/Yealink models request additional common/boot files. This increment supports **only exact per-device requests**; common files and firmware downloads remain unavailable.

## Runtime protection

`VendorProvisioningFilenameResolver` matches a requested vendor filename only to the **authenticated device's stored identity and MAC**. The PHP controller requires device Basic authentication before resolving the filename, then selects the adapter. Requests do not query devices by MAC or trust arbitrary filename strings. The Apache `public/v2/provision/.htaccess` rewrite routes `*.cfg` / `*.xml` to the authenticated controller; nginx deployments need an explicit equivalent rule (not yet bundled). No new public database migrations are needed.

For the Yealink SIP-T54W, `YealinkT54wProvisioningAdapter` emits:

```ini
#!version:1.0.0.1
account.1.label = WE08
account.1.display_name = WE08
```

Only `display_name` is read from the validated, non-secret profile. The adapter rejects multi-line/control-character input and unknown models. **This changes the visible account label/display name but does not configure direct SIP, registration, audio/video, door-opening, or a PBX.** A firmware-specific acceptance test is required before application to any real device.

The renderer is off by default. In a **separate isolated lab only**, enable `provisioning.allow_yealink_t54w_lab = true` together with existing `provisioning.enabled` and an explicitly chosen HTTP(S) transport. It remains inappropriate for productive devices because neither hardware acceptance nor configuration rollback has been confirmed.

## Required next vendor work

- **2N:** obtain a non-secret backup exported by an IP Verso **2.0** running the actual target firmware, inspect schema and component variants, document exact keys, implement XML serializer and regression fixtures. Manufacturer explicitly warns that login passwords can appear in exported configuration.
- **Fanvil:** obtain official model-specific XML/CFG template or a scrubbed configuration export for **i56A, i506W and i501**, including hardware/firmware version. Fanvil CFG uses specialized internal module markers and file headers; do **not** substitute a made-up INI-like CFG.
- **Yealink:** confirm SIP-T54W model/firmware against the target, then add safe direct-SIP settings with full negative and end-to-end tests, and common/boot file behavior as needed.
- **All:** add secure SIP-secret references with encryption at rest, separate template scope/merge rules, revised access controls and hardware-tested provisioning/rollback. No shared secrets in HTTP profile content or logs. Add an nginx routing example after validating the DietPi setup.

Current vendor code is only an architecture/format increment; the WEG Network Monitor, production Raspberry Pi and ALL-INKL remain untouched.
