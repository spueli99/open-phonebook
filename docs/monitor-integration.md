# Network Monitor Integration

## Responsibility split

Open Phonebook and Network Monitor remain separate applications with separate responsibilities.

### Open Phonebook is authoritative for desired state

Examples:

- device identity
- assigned unit/location
- expected MAC address
- expected VLAN
- expected switch/port reference
- vendor/model
- telephony mode
- provisioning profile
- desired provisioning revision
- applied/reported provisioning revision

### Network Monitor is authoritative for observed state

Examples:

- switch
- physical port
- link state
- negotiated speed
- PoE state
- learned MAC addresses
- observed IP addresses
- VLAN observation
- ping/HTTP/SNMP reachability
- counters and history

Neither application should duplicate the other's authoritative state.

## Correlation keys

Primary cross-application identifier:

- Open Phonebook device UUID

Important correlation attributes:

- normalized MAC address
- expected switch identifier
- expected port identifier
- unit/location reference

IP address alone must not be used as the durable identity key.

## API boundary

Integration must use a documented local HTTP API or another explicitly versioned contract.

Direct database access between applications is forbidden.

The first useful read-only Open Phonebook integration endpoint should expose an inventory projection suitable for monitor correlation.

Conceptual response:

```json
{
  "version": "v1",
  "devices": [
    {
      "device_id": "uuid",
      "name": "Indoor WE08",
      "role": "indoor_station",
      "vendor": "fanvil",
      "model": "i56a",
      "mac": "AA:BB:CC:DD:EE:FF",
      "unit": "WE08",
      "expected_vlan": 308,
      "expected_switch": "css610-h05",
      "expected_port": "ether2",
      "telephony_mode": "direct_sip",
      "provisioning": {
        "profile": "weg-fanvil-indoor",
        "desired_revision": 18,
        "applied_revision": 18,
        "state": "current"
      }
    }
  ]
}
```

The concrete contract will be versioned separately before implementation.

## Monitor presentation

The Network Monitor can combine desired and observed state.

Example:

```text
H5 / Port 2 · WE08
Online · 1 Gbit/s · PoE

Fanvil i56A
AA:BB:CC:DD:EE:FF
10.30.8.21

Expected device: OK
Expected VLAN: OK
Provisioning: current
Telephony: direct SIP
```

## Expected-device classification

Useful monitor states:

- expected device present
- expected device missing
- unexpected MAC present
- unknown device present
- expected VLAN mismatch
- provisioning stale
- provisioning failed
- device offline
- network state unknown

These states are derived by the monitor from both systems' authoritative data.

## Direct device versus downstream router

The monitor must distinguish what it can actually observe.

If the switch learns the configured endpoint MAC directly on the expected port, the device may be classified as directly attached.

If a router/gateway MAC is learned instead, the monitor should identify the edge device as a router where known and must not claim visibility of downstream endpoints that are hidden behind routing/NAT.

Open Phonebook may still know that a unit contains an indoor station, but the monitor must present that as planned/inventory information rather than directly observed switch attachment.

## Security

The monitor API must be:

- local/private by default
- authenticated
- read-only for inventory projection in the first version
- scope-limited
- no-store
- rate-limited as appropriate
- free of provisioning secrets and human authentication material

The monitor does not need:

- device provisioning passwords
- SIP passwords
- human user data beyond the minimum display metadata
- contact phone numbers
- notification credentials

## Future extensions

Possible later contracts:

- monitor-to-Open-Phonebook observed-state hints
- provisioning health checks
- firmware inventory comparison
- controlled discovery suggestions

Any write-capable integration requires a separate permission model and audit trail.
