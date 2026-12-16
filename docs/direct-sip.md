# Direct SIP and Future PBX Integration

## Initial operating model

The local appliance must support installations where compatible intercoms and indoor endpoints communicate directly without a SIP registrar or PBX.

Open Phonebook configures and documents endpoints but does not proxy SIP or media.

Conceptually:

```text
Door station  <---- SIP / media ---->  Indoor endpoint
     |                                  |
     +----------- managed by -----------+
                 Open Phonebook
```

Open Phonebook is outside the call media path.

## Neutral telephony model

A device may have one or more telephony endpoints.

Each endpoint has a mode.

Initial modes:

- `direct_sip`
- `vendor_local`

Future modes:

- `pbx_extension`
- `sip_account`

The core stores neutral intent. Vendor adapters render the appropriate device configuration.

## Direct SIP

Direct SIP may use:

- a direct IP/SIP URI
- a stable DNS name where appropriate
- a vendor-supported local direct-call identifier

The application must not assume that a PBX extension exists.

The application should model:

- caller/source device
- destination endpoint
- destination mode
- direct target
- optional media/call capability metadata

## Future PBX

A later PBX integration must be additive.

A device changing from direct SIP to PBX registration should remain the same device and retain:

- device UUID
- location/unit
- vendor/model
- phonebook assignment
- provisioning history
- audit history

Only its telephony endpoint/profile changes.

Future PBX data may include:

- extension
- registrar
- authentication username
- encrypted password/secret reference
- transport policy
- registration state projection

Open Phonebook still does not become the PBX.

## Security

Direct SIP does not justify broad network access.

Network policy should permit only the required communication paths between endpoints.

Provisioning credentials and future SIP secrets must be:

- scoped
- encrypted at rest where persisted
- excluded from logs
- absent from monitor inventory projections
- rotated independently from human credentials

## Availability

A successful provisioning run should leave endpoints able to communicate independently of Open Phonebook whenever the device/vendor architecture allows it.

Open Phonebook outages may prevent configuration changes and management but should not unnecessarily interrupt already configured direct calls.
