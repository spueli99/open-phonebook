# Yealink SIP-T54W — Offline SIP target CFG candidate

**Development-only laboratory output. Not a tested phone configuration; no deployment route enabled.**

This increment serializes an **already approved and active device's** stored 1–4 direct-SIP destinations into a MAC-oriented Yealink CFG file, using documented speed-dial keys. It does **not** create an account, configure incoming listening, validate IP dialing without a SIP registration, or enable device-facing transport. That functional behavior must be checked with a real SIP-T54W and the exact firmware before connecting it to the existing provisioning service.

Sources from the manufacturer:
- [Yealink T54W datasheet](https://support.yealink.com/docs/sip-t54w/yealink-sip-t54w-datasheet/58992982bf3248b19951ea1d9afa053c): supports direct IP calling without SIP proxy and HTTP/HTTPS auto-provisioning.
- [Yealink DSS key parameters](https://support.yealink.com/docs/sip-t48u/dss-keys/bbd1a6af0da548589f6f0992e62ca996): `linekey.X.type=13` is Speed Dial; `linekey.X.value` is target; T54W is in the documented key ranges.
- [Yealink auto-provisioning guide](https://support.yealink.com/docs/sip-t74w/yealink-sip-ip-phones-auto-provisioning-guide-v1-5-pdf/70c0dfb291944f078a7cab8673513104): MAC-oriented CFG, first-line version directive, HTTP(S) transport.

The official syntax does **not** independently prove SIP URI speed dial works without registering an account. No static IP, account server, credentials, SIP transport, video or door release parameters are configured. The renderer rejects unknown models, unsafe labels and firmware identifiers; target URIs are validated by the domain object. There is deliberately **no registration in `public/v2/provision/index.php`**.

## CLI (read-only lab)

On an isolated appliance with a MariaDB configuration:

```bash
php bin/v2-yealink-cfg-preview.php --mariadb 123e4567-e89b-42d3-a456-426614174000 > /root/t54w-lab.cfg
```

With a pre-existing, private **isolated v0.2 SQLite** database:

```bash
php bin/v2-yealink-cfg-preview.php --sqlite /srv/private/preview.sqlite:123e4567-e89b-42d3-a456-426614174000 > /root/t54w-lab.cfg
```

The example UUID is a **placeholder**. The device must be approved and assigned to an active building/unit/site with 1–4 stored SIP targets. The exact model/firmware and `direct_sip=device_tested`, plus `multiple_call_targets=device_tested` when needed, must be present. The CLI writes raw SIP URI targets to stdout: restrict and delete review files appropriately. Logs contain only generic errors.

The generated file is intended for comparison against a *sanitized export from the real device*. A physical lab acceptance test must confirm both outbound and inbound calls, correct identification and key routing, no-PBX operation, any account prerequisites and reliable automated downloads. Only after an explicit review should a separate deployment PR wire it to authenticated provisioning.

No WEG live hardware, Raspberry Pi, firewall, DNS, HTTP or HTTPS service was changed.
