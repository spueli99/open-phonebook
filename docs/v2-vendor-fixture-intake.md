# v0.2 — Offline vendor-fixture intake (NOT production provisioning)

This increment adds an intentionally conservative **offline** fixture-screening tool for eventual 2N IP Verso 2.0 and Fanvil i56A/i506W/i501 provisioning generators. It does **not** invent undocumented vendor settings or serialize a working device configuration. No 2N/Fanvil adapter is registered in the HTTP provisioning endpoint.

## Required verified evidence

Before implementing vendor renderers, obtain a configuration export from the **exact model and firmware** with original files stored securely outside the public webroot and repository. Record the firmware identifier, device model, source and SHA-256. Remove personal data and passwords from any fixtures intended for tests. The tool rejects DTDs/entities, malformed XML, likely secret-bearing strings, control bytes and oversized files. It cannot detect all secrets; passing does **not** constitute redaction assurance, firmware compatibility or approval.

Run on a secure development machine:

```bash
php bin/v2-inspect-vendor-fixture.php '2N' 'IP Verso 2.0' 'target-firmware' /secure/fixture.xml
php bin/v2-inspect-vendor-fixture.php 'Fanvil' 'i56A' 'target-firmware' /secure/fixture.cfg
```

The command prints only model, supplied firmware label, SHA-256, byte count and status. Never commit original exports, credentials, SIP accounts, customer names or private keys. Obtain sanitized golden fixtures and verify exports independently on the **physical** devices before deciding the set of writable fields. Review the vendor manuals and actual generated-file format, boot/common-file requests and rollback sequence per firmware.

## Yealink SIP-T54W guardrails

The existing isolated Yealink MAC-CFG label-only generator remains disabled by default; it now verifies the provisioning request targets the same device identity and rejects all profile fields other than `display_name`. It does **not** configure a SIP account, direct SIP calls or device credentials. Tests check cross-device rejection, unsupported fields, malformed XML, XML entities, suspected secrets and model restrictions.

Sources: [2N Auto Provisioning](https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace), [Fanvil i56A manual](https://www.fanvil.com/Uploads/Temp/download/20201113/5fae1b7deafec.pdf), [Yealink T54W provisioning guide](https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa).

No changes to DietPi, nginx, ALL-INKL, WEG network, device configuration delivery or runtime flags.
