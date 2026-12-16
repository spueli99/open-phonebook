# Open Phonebook v0.2 — Direct SIP target contracts

**Status:** domain contracts and unit tests only; no device configuration generated, no network changes, no PBX or persisted call-plan table.

## Direct SIP topology

A per-apartment `UnitCallTargets` describes one to four unique, syntactically valid destinations, each represented by `DirectSipDestination`. For example `sip:we08@10.30.8.20:5060` or `sip:we08@indoor.example.local`.

`DirectSipTelephonyAdapter` implements the existing `TelephonyAdapterInterface`, advertises mode `direct_sip` and validates a list of destinations. The destination object accepts only a deliberately small SIP URI subset (`sip:user@host[:port]`); it rejects embedded credentials, header/query parameters, line breaks and invalid ports. These rules restrict inputs to avoid unsafe data and untested vendor extensions; they are not a complete RFC 3261 parser.

The call-plan model does **not** implement simultaneous ringing, sequential calling, direct peer reachability, multicast, media negotiation, video preview, door unlock, or fallback targets. Multiple destinations are model data only; the selected door-station firmware must be tested before claiming that it can call more than one.

## Separation of concerns

- **Core** holds the desired unit → destination relationship, independent of vendors and telephony transport.
- **Direct SIP adapter** checks and interprets destination URIs, without credentials or network calls.
- **PBX adapter** can later resolve the same unit assignments into extensions or PBX-managed call groups.
- **Vendor adapters** serialize supported targets into model- and firmware-verified formats only after hardware tests.

WEG reference: door stations may be in VLAN 330, apartments in VLANs 301–324 and the appliance in VLAN 390. Network firewall rules, SIP signaling, RTP, video codecs and inter-VLAN reachability need a separately reviewed test. Do not equate VLAN adjacency with successful direct SIP calling.

No call targets are yet stored in MariaDB or edited through the v0.2 UI. That future feature needs FK-validated unit associations, audit history, and device-specific capability checks before configuration delivery.

Unit tests exercise allowed SIP URI examples, invalid/secret-bearing input, duplicate targets, empty plans and the direct SIP mode. See [v0.2 admin shell](v2-admin-shell.md) and [foundation](v2-foundation.md).
