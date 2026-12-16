# Fanvil i506W – standalone WEG preparation

The independent app's authenticated HTTPS **/admin/** page includes a **Fanvil i506W – Vorbereitung und Firmwareprüfung** panel listing every i506W device, MAC, unit, firmware profile, direct SIP plan status, centrally approved model and whether an individual password hash exists. These read-only summaries work with either initial-install SQLite or MariaDB. There is no per-building model release.

**Not yet a real device configuration:** No Fanvil i506W vendor adapter is enabled in the fail-closed /provision/ route. Model approval, valid SIP targets and credentials do **not** make actual SIP/video/door-control configuration functional. Never claim video-before-answer or DTMF door release works without a 2N hardware test.

Manufacturer resources:
- https://www.fanvil.com/service/doc/file/p0/sipsnj/i506w/index.html
- https://www.fanvil.com/service/doc/soft/p2/sip%20shineiji/i506w/index.html
- https://fanvil.com/service/help/faq/auto%20provision/index.html
- https://fanvil.com/service/security/index.html

The official manual documents System > Auto Provision, HTTP/HTTPS transfer, server credentials, optional filenames and MAC-named CFG requests. Confirm the concrete installed firmware and priorities (PnP, DHCP, TR069, static provision) on hardware; do not assume common-file requests are supported by the current authenticated endpoint. As of the current manufacturer Security Center page the i506/i506W family lists security support only through **2026-12-31**. Confirm support extension before long-term deployment.

## Before/after export workflow

Export the i506W's real current configuration locally, change just one setting (such as one SIP target), export again. For **plain-text line-based key=value CFG only**, compare two local files:

    php bin/weg-fanvil-i506w-export-diff.php before.cfg after.cfg

Output includes key names and added/removed/changed labels only, not original values or passwords. It rejects XML, binary, malformed and ambiguous files. It makes no device requests, no uploads and no changes. Original exports may contain credentials; do not commit or share them without review. If firmware uses XML or proprietary CFG syntax, preserve it securely and adjust the adapter after inspecting a redacted manufacturer fixture instead of guessing.

Bench acceptance: direct SIP without a PBX, audio, video-before-answer, DTMF door release, recurring provisioning GET and credential verification are distinct tests, not inferred capabilities. After verified export fixture and hardware acceptance, the same firmware model profile can be enabled globally for all WEG buildings. The standalone app remains in lab status until then.
