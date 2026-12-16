# v0.2 – Eine zentrale Modellfreigabe für die gesamte WEG

Die Freigaberichtlinie gilt **einmal für ein konkretes Gerätemodell samt Firmwareprofil – über alle Häuser hinweg**. Haus und Wohnung dienen ausschließlich der eindeutigen Zuordnung von Innenstationen, Außensprechstellen, IP-/Netzwerkdaten und Rufzielen. Es gibt keine gesonderte Freigabe je Haus.

## Ablauf

1. In der lokalen HTTPS-Administration unter `/v2/admin/enrollment/` das geprüfte Modell/Firmwareprofil auswählen und die **automatische Freigabe für bekannte Geräte** einmal einschalten.
2. Voraussetzung: Firmwareprofil ist angegeben; die Unterstützung von HTTP- oder HTTPS-Provisionierung wurde am jeweiligen Geräteprofil getestet (`device_tested`). Die Herstellerdokumentation allein reicht nicht aus.
3. Geräte über die Administration mit bekannter MAC-Adresse erfassen oder gesammelt unter `/v2/admin/enrollment/batch/` importieren. Für jedes Gerät werden Gebäude und gegebenenfalls Wohnung korrekt zugeordnet. Passt das zentral freigegebene Geräteprofil, wird der Status automatisch auf `approved` gesetzt. Kein zweiter Freigabeklick und keine vier Hausfreigaben.
4. Unbekannte oder nicht erfasste Geräte werden nicht selbstständig aufgenommen; fehlende Hardwareprüfung und ungültige Zuordnungen bleiben gesperrt. Bereits gesperrte bzw. stillgelegte Geräte bleiben unverändert.

**Datenbankänderung:** Migration `202612160007_global_model_enrollment_policy` entfernt die alte gebäudebezogene Freigabetabelle und führt die globale Modellrichtlinie ein. Bestehende Hausfreigaben werden aus Sicherheitsgründen **nicht automatisch global übernommen**. Nach einem späteren Update muss das geprüfte Profil einmal bewusst zentral freigegeben werden. Die neue Regel ist standardmäßig aus. Änderungen werden mit Audit-Eintrag transaktional gespeichert; der Adminzugang benötigt HTTPS, Berechtigung und CSRF-Schutz.

**Bedeutung von „freigegeben“:** Die Freigabe ersetzt unnötige Verwaltungsbestätigungen, ist aber keine Gewähr für einen tatsächlich funktionierenden SIP-Ruf, Video oder Türöffnung. Für echte Provisionierung fehlen bislang die hardwaregeprüften herstellerspezifischen Konfigurationsgeneratoren und die sichere automatische Auslieferung. MAC-Adressen allein authentifizieren kein fremdes Gerät. Firewall/VLAN-Regeln bleiben die separate Zugriffssteuerung.

Keine Änderungen an Raspberry Pi, produktiven Geräten oder Netzwerk.
