# 2N IP Verso 2.0 — Offline XML directory prototype

**Status: draft feature with apartment editor and guarded admin XML download; no HTTP auto-provisioning or production-device change.**

The real Haus 5 backup (firmware 4.0.0.85.1; DeviceDatabase 48) confirms:
- the existing unit entries WE07–WE12 and button indices 1–6;
- SIP account 0 for local/direct calls, SIP account 1 for external calls through an existing provider;
- `AutoUpdate/Configuration` exists but is currently disabled;
- multiple call targets are represented by ordered `Calling/Position At="N"/Peer` nodes.

The backup contains hashed/encrypted account credentials, access PINs and pairing keys. **Do not commit the backup to Git or put the generated full XML under nginx/apache public document root.** Treat every exported XML as a secret, use private storage, access control, and backups. Never print its contents in logs.

## Scope of this increment

`TwoNVerso2OfflineDirectoryEditor` updates **only existing named unit entries** in a user-supplied 2N XML backup and preserves all other XML nodes and original button assignments. It refuses to invent new units, duplicate destinations, malformed peers, and XML external entities. A standalone CLI can write a mode-0600 output file for offline review and manual upload.

Example `targets.json` (illustrative addresses, **not** discovered station IPs):

```json
{
  "WE07": ["sip:we07@10.30.7.10"],
  "WE08": ["sip:we08@10.30.8.10", "015200000000/S2"]
}
```

Generate offline:

```sh
php bin/v2-2n-directory-xml.php backup.xml targets.json generated.xml
php tests/V2/TwoNVerso2OfflineDirectoryEditorTest.php
```

The example phone number must be replaced with a real, authorized destination, and `/S2` requires a tested outgoing SIP account on the 2N. Generating an XML file **does not** establish that the call targets, video preview, simultaneous/sequential ringing, door opening, or the vendor's automatic HTTP retrieval work on the physical device.

## Implemented admin workflow (draft)

1. Under **Wohnungsrufziele**, select an apartment. Enter local SIP ID + IP/host for the indoor station. The per-apartment `.10` address is shown as a placeholder, not auto-assigned or assumed to exist. Up to four local SIP destinations may be entered.
2. Add up to two optional external landline/mobile numbers. Choose the physically configured outbound 2N SIP account 2, 3 or 4 for each. The combined total of local + external destinations must not exceed four. External targets use the verified firmware-export pattern `number/S2` etc. The application cannot create a provider account or PSTN connection.
3. Save. The local and external destinations are transactionally stored in the apartment's call plan, with administrative audit entries. No device is reconfigured merely by saving.
4. Under **Türstationen / 2N-XML**, select a registered, approved 2N IP Verso 2.0 assigned to a building without a unit. The status overview reports whether all active apartments in that building have call targets.
5. Upload the matching original 2N XML backup. The editor checks the backup's device name against the registered door, changes only the existing apartment `Calling` nodes, and returns a private no-store XML download named for the registered device MAC. Other settings, access rights and existing button assignments remain intact.
6. Only after manual review, import the generated XML into the corresponding physical 2N. **No automatic HTTP provisioning exists yet.**

The apartment editor and door XML download use existing v0.2 MariaDB-based admin infrastructure and require HTTPS + administrator permission. **SQLite standalone integration is not yet included in this branch.**

## Future work / remaining gates

- One-time secure storage of a trusted per-device 2N reference template (currently the admin supplies a backup for each export).
- Automatic HTTP provisioning with authenticated MAC-scoped filename delivery, 2N model-common file handling, TLS transition and rollback; never serve an XML containing secrets without explicit authorization.
- Device IP/host editing on registered inventory entries and automatic assignment of station IPs based on individually configured apartment network ranges (only a `.10` placeholder is currently provided).
- A verified choice of parallel, sequential and fallback ring semantics; the four ordered positions currently use local SIP first and then external phone numbers.
- Compatibility checks on actual firmware/hardware, including video preview, SIP/PSTN calls and door opening.
- Integration with the clean standalone SQLite installation line, security audit resolution, and complete passing CI before production rollout.

## Design decisions needing hardware verification

- The XML is an existing exported database, not a fully validated standalone vendor provisioning schema. Test manual import on an isolated device/backed-up configuration first.
- A device can have multiple local SIP endpoints, and separate external targets; choose and document **parallel vs sequential** ringing, timeout, prioritization and fallback. The XML `Position` order alone does not establish ring semantics.
- For local SIP, reserve `.10` only as a **suggested address** inside that unit's own subnet, never blindly use a door-VLAN address; the real address must be editable.
- Cross-VLAN firewall: SIP signaling and negotiated RTP/video in both directions as needed; HTTP provisioning is separate. Authorize only the intended access, do not open all apartment subnets to one another.
- A complete user interface, database migration, secure download route, device adapter and automatic provisioning endpoint remain future work; do not mark this prototype as deployed.

## Safety regression

The synthetic test verifies ordered multi-target replacement, rejection of bad targets, unchanged network, unchanged door PINs, unchanged delivery users, and preserved button assignments.
