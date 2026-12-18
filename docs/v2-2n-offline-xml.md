# Standalone Intercom Manager – 2N IP Verso 2.0

Development status: hardware test pending; live auto-provisioning is disabled by default.

## Operator workflow

1. Install the independent v0.2 application with SQLite or an empty dedicated MariaDB database.
2. Add the site, four houses and apartment codes (WE01–WE24). Add the required manufacturer/model combinations. Register only known physical devices, individually, with their real MAC addresses and apartment or house assignment. No automatic discovery enrollment.
3. Edit each apartment through the Wohnungsrufziele page. Store its local SIP identifier plus IP/host (the apartment-specific .10 is only a placeholder), optional further local devices, and optional external telephone numbers with an outgoing 2N SIP account. A maximum of four total destinations is supported.
4. The 2N-Türstationen page selects apartments automatically by the door's house. Upload the real original XML configuration once; a device-name check prevents use of the wrong door backup. The original XML is AES-256-GCM encrypted per registered device, mode 0600, outside the web root.
5. The XML download uses the encrypted original and applies only apartment Calling/Position/Peer edits. Existing buttons, access permissions and other settings remain unchanged. Review generated XML before manual import.
6. For approved, active doors with completed apartment plans, issue or revoke their individual password from the administrator's door page. The password appears only once. The Basic username is the registered UUID; the requested filename uses the device MAC.
7. Once the physical device and network configuration has been tested, manually enable the private local configuration keys two_n_provisioning_enabled = true and, only if plain HTTP is intentionally accepted on an isolated network, two_n_allow_http = true. Default for both is false. Use HTTPS whenever possible.

## Provisioning behavior

Path: /intercom-manager/provision/verso2-aa-bb-cc-dd-ee-ff.xml

The endpoint requires a matching authenticated registered device, a currently approved lifecycle status, a valid password, an allowed transport, all apartment plans and a matching encrypted 2N template. It does not expose firmware or model-common configuration files, does not deliver arbitrary MAC files, and does not permit unauthenticated reads. If the device requests verso2-common.xml the endpoint intentionally returns 404; hardware testing must establish how this affects the auto-provision sequence.

Apache: public/intercom-manager/provision/.htaccess routes only MAC-specific filenames.

Nginx must route that filename pattern to public/intercom-manager/provision/index.php via PHP-FPM, forward the Authorization header, and restrict the source IPs to the intercom VLAN. For the WEG, intended source subnet is 10.30.30.0/24 and the private server is 10.30.90.10. Review the actual nginx/FPM socket before installing. A broad wildcard PHP rule or public directory listing must not be used.

## Remaining release gates

- Actual 2N firmware 4.0.0.85.1 acceptance, including SIP URI syntax, multiple target ringing, video, door opening, outbound landline/mobile calls and rollback.
- Test automatic HTTP/HTTPS fetch including missing common file, credential revocation and changed apartment targets.
- Confirm firewall and nginx allowlists. Plain HTTP Basic exposes credentials on the wire and must be explicitly opted into only on an isolated network.
- Fresh standalone installations use schema version 2. Existing schema-version-1 pre-releases need a tested migration or restore procedure; never reinstall onto a populated database.
- Backup the database, the encrypted storage/intercom-manager/2n directory and config/intercom-manager.php together: the vault cannot be decrypted without the original application key.
- Do not merge or deploy before CI and security checks pass. No real 2N credentials or original exports have been committed to GitHub.
