# Central model/firmware release for standalone WEG

The standalone installer seeds disabled, unverified templates for 2N IP Verso 2.0, Fanvil i56A/i506W/i501 and Yealink SIP-T54W. The HTTPS /admin/ UI lists every model/firmware and its current verified capabilities and global enrollment state.

An administrator must create a nonempty firmware profile; genuinely perform a hardware check; explicitly attest the tested feature, recording the SHA-256 digest of an evidence reference in the audit; and then activate auto-approval once for the whole WEG. This requires device-tested HTTP or HTTPS provisioning. Known MACs registered and assigned to apartment/door locations by trusted administrative batch import are auto-approved irrespective of building.

An attestation is an administrative statement, not machine-verified evidence. Inventory approval is NOT proof that real manufacturer-specific provisioning, SIP, video or door controls work on physical hardware. Those still need verified firmware-specific adapters and acceptance testing. No existing hardware was changed.
