# 2N IP Verso 2.0: offline preparation before the first export

The **standalone WEG application** now includes a read-only 2N building planning section in the authenticated HTTPS /admin/ interface. For each building it validates six active apartments, distinct nonempty apartment codes, active location and at least one stored direct-SIP target per apartment. It displays the targets and a deterministic plan fingerprint. This is **desired state, not validated manufacturer configuration**, and the listing order is **not the physical button order**.

There is intentionally **no 2N vendor renderer** wired into /provision/. Unknown firmware XML nodes for SIP, buttons, camera and door unlocking are not fabricated. Hardware must be tested separately.

The official 2N auto-provisioning documentation describes MODEL-common.xml and MODEL-MACADDR.xml, including model code verso2 for IP Verso 2.0:
https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace

## Safe vendor-export intake

Export original configuration locally from the test intercom or read-only GET /api/config. Change one SIP button setting, export again, and run locally:

    php bin/weg-2n-export-diff.php before.xml after.xml

The tool reports **only XML element/attribute paths and added/removed/changed status**, not values or secret hashes. It rejects DTDs/entities, malformed/non-2N-root XML and oversize inputs. No upload, device writes or network calls are made. Original exports may contain passwords; never commit them to the repository, send them to CI or share raw versions. Preserve securely and use manually reviewed redacted fixtures for future test automation.

Official API reference: https://wiki.2n.com/hip/hapi/latest/en/5-prehled-funkci-http-api/5-3-api-config/5-3-1-api-config

Completing a six-unit call plan does not imply hardware provisioning, real SIP calls, door unlock, video preview, or approval of a firmware profile. These are separate acceptance checks.
