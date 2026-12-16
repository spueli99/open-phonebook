# Clean WEG authenticated device delivery

The standalone package ships /provision/ without reusing the historical phonebook web application. It runs on either the SQLite or MariaDB database selected at initial installation, subject to strict administrative model-release policy.

Default-off configuration in the private config/v2-local.php: provisioning.enabled=false, provisioning.allow_http=false and provisioning.yealink_label_lab=false. The first is a global device-download switch; the second explicitly permits unencrypted HTTP only in a controlled laboratory network; the third permits **only the legacy label-only Yealink T54W lab adapter**. No real SIP/media/door adapter is enabled. Device passwords are issued individually per device by a single bulk admin action; only password hashes are persisted. MAC is only a filename selector, never authentication.

Each GET requires exact model/MAC vendor file match, validated HTTP Basic device credentials, approved active device status, a real firmware profile, still-enabled whole-WEG model approval, documented DEVICE_TESTED capability for the exact HTTP or HTTPS transport and an active versioned profile. Revoking the model approval immediately blocks further downloads. Persistent per-IP request throttling stores HMAC digests, not plaintext addresses. Missing, invalid and unverified devices fail closed; authenticated download output is private and no-store.

This is the secure **delivery foundation**, not proof that 2N IP Verso 2.0, Fanvil i56A/i506W/i501 or Yealink SIP-T54W can use an automatically generated fully working direct SIP configuration. Physical hardware and manufacturer fixtures are required before enabling those adapters. Web server should route /provision/<MAC>.cfg or XML files to the endpoint and must never serve private config/storage files. No running deployment was modified.

### One-shot bulk device credentials

The WEG admin provides a single batch action to issue independent random credentials for **all newly approved devices without credentials**. The protected HTTPS page displays one-time MAC, device UUID, matching config filename and password values for secure transfer to devices. Only password hashes are stored and existing credentials are never silently rotated. These initial credentials still need to reach each real device securely. Knowing a MAC is not enough to bootstrap authenticated provisioning automatically. This action does not claim the manufacturer configuration has been tested or generated.
