# Existing Yealink SIP-T54W – firmware-specific bench preparation

The Yealink SIP-T54W is already available for testing, unlike the newly ordered Fanvil i506W. The standalone WEG /admin/ UI now lists each T54W's MAC, assigned unit, firmware, direct-SIP readiness, whole-WEG model approval and whether device credentials are issued.

Official Yealink documentation describes direct IP calls without a SIP proxy, authenticated HTTP/HTTPS auto-provisioning and model-common versus MAC-specific CFG requests:

- https://support.yealink.com/docs/sip-t54w/yealink-sip-t54w-datasheet/58992982bf3248b19951ea1d9afa053c
- https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa
- https://support.yealink.com/docs/sip-t54w/trigger-the-ip-phone-to-perform-auto-provisioning/df8e31b6e14b49bc9be5d1d3d6d75c

The T54W model common filename is **y000000000096.cfg**. Its per-device filename is **<MAC>.cfg**, without separators. The current WEG provisioning endpoint requires per-device Basic credentials and exact MAC-specific filenames; it intentionally does **not** make a shared common CFG available. Observe actual device requests and security behavior before enabling delivery.

Bench sequence: read MAC, actual firmware and IP without changing the existing phone; make a secure local backup using Settings > Configuration > Export CFG (firmware menu wording may vary); change just one *nonproduction* DSS speed dial setting; export again; compare local text-based exports with

    php bin/weg-yealink-t54w-export-diff.php before.cfg after.cfg

The tool reports only changed key names and status, never SIP/password values. It rejects duplicate keys, XML, binary and ambiguous exports. Original configs can contain account credentials; never share them unredacted or commit them. Verify real direct-IP calling on isolated hardware with no PBX. The existing offline speed-dial candidate and the label-only HTTP adapter are not verified real SIP profiles. Do not enable auto-delivery until physical firmware-specific tests and explicit global approval.

Do not change any production Raspberry Pi, firewall or actual SIP device without express permission.
