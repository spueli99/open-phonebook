# 2N IP Verso 2.0 — Offline XML directory prototype

**Status: development prototype; no HTTP delivery, no production device change.**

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

## Desired administration workflow (not implemented by this prototype)

1. In a unit, maintain an ordered list of endpoints: local indoor SIP station (default suggested `.10`, editable), other local stations, optionally external landline/mobile with an explicit outgoing SIP account. Never assume a phone number can be dialed without SIP/PBX/PSTN service.
2. Assign a physical device to a unit, with unique MAC, actual IP and model; never add unknown devices merely by MAC observation.
3. Assign each door station to a building; resolve its apartments and preserved call-button assignments from the appropriate 2N template.
4. Produce a **preview/diff**, check existing access permissions and SIP account configuration, and allow secure download.
5. For automatic delivery, implement exact authenticated per-device MAC filename matching, a tested model-common XML strategy, explicit administrator approval and rollback. Restrict HTTP transport to trusted WEG VLANs, otherwise prefer verified TLS. Never publicly serve the credential-bearing full backup.

## Design decisions needing hardware verification

- The XML is an existing exported database, not a fully validated standalone vendor provisioning schema. Test manual import on an isolated device/backed-up configuration first.
- A device can have multiple local SIP endpoints, and separate external targets; choose and document **parallel vs sequential** ringing, timeout, prioritization and fallback. The XML `Position` order alone does not establish ring semantics.
- For local SIP, reserve `.10` only as a **suggested address** inside that unit's own subnet, never blindly use a door-VLAN address; the real address must be editable.
- Cross-VLAN firewall: SIP signaling and negotiated RTP/video in both directions as needed; HTTP provisioning is separate. Authorize only the intended access, do not open all apartment subnets to one another.
- A complete user interface, database migration, secure download route, device adapter and automatic provisioning endpoint remain future work; do not mark this prototype as deployed.

## Safety regression

The synthetic test verifies ordered multi-target replacement, rejection of bad targets, unchanged network, unchanged door PINs, unchanged delivery users, and preserved button assignments.
