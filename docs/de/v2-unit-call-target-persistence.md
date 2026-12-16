# v0.2 – Speicherung direkter SIP-Rufziele

**Nur Entwicklungsstand.** Die Erweiterung speichert die gewünschten, geordneten SIP-Rufziele einer Wohnung in MariaDB. Sie ruft keine Geräte an, provisioniert keine SIP-Konten und verändert keine Netzwerkregeln.

Die Migration `202612160005_create_unit_direct_sip_targets` legt eine Tabelle mit Fremdschlüssel auf `units`, Positionen 1–4 und Eindeutigkeitsprüfung an. `MariaDbUnitCallTargetRepository` liest, ersetzt transaktionssicher und löscht Rufzielpläne. Verwendet werden die bereits validierten Modelle `UnitCallTargets` und `DirectSipDestination`. Ohne Zuordnung bleibt der Rufplan leer.

**Sicherheit:** Noch kein Web-Endpunkt und keine Bearbeitung in der Admin-Oberfläche. Vor einer späteren Freigabe müssen Administratorrechte, CSRF, Audit-Protokollierung und Standortberechtigungen umgesetzt werden. Es dürfen keine Kennwörter in SIP-URIs stehen. Die Speicherung bedeutet ausdrücklich **keine nachgewiesene Hardware-Kompatibilität** zu 2N, Fanvil oder Yealink.

Vor einer Migration die Datenbank sichern und den bestehenden Migrationsmechanismus verwenden. Änderungen an Raspberry Pi, ALL-INKL, Routern, Firewall oder Live-Geräten erfolgen nicht. Der MariaDB-Integrationstest prüft Reihenfolge, Änderungen, Löschung sowie ungültige Wohnungszuordnung.
