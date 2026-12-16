# Open Phonebook v0.2 – Entwicklungsgrundlage

**Status: Architektur und erste Schnittstellen, noch keine installierbare v0.2-Anwendung.** Die bestehende Produktivversion bleibt unberührt.

## Vereinbarte Ziele

- Neue, modulare Anwendung mit eigenständiger Administratoroberfläche und Designsystem; keine Bewohnerkonten im ersten Release. Mehrere Administratoren sind möglich.
- Raspberry Pi 4 mit DietPi und SD-Karte, ohne SSD-Pflicht. Späterer Umzug auf SSD muss ohne Änderung der Geräteidentitäten möglich sein.
- MariaDB/MySQL als verpflichtend unterstützte Datenbank; SQLite optional als zusätzlich zu entwickelndes und zu testendes Backend. SQLite ist noch **nicht** implementiert.
- Erste Gerätehersteller: **2N, Fanvil und Yealink**. Jeder Hersteller erhält einen Adapter; Modelle/Firmware und Fähigkeiten werden separat dokumentiert.
- **Direkt-SIP zuerst**, spätere PBX als unabhängiger Telefonieadapter. Wohnungen, Kontakte und Geräte bleiben erhalten.
- Geräte rufen die Konfiguration selbst ab. Erste Einrichtung per manueller Provisionierungsadresse und individuellen Geräte-Zugangsdaten; DHCP-Erkennung optional.
- **HTTP anfangs möglich, HTTPS später pro Gerät umstellbar.** HTTP überträgt sensible Inhalte unverschlüsselt; VLAN-/Firewall-Schutz ersetzt keine Transportverschlüsselung. Die praktische Zertifikatsprüfung ist modellabhängig zu testen.
- Der WEG Network Monitor liefert beobachtete Netzwerkdaten; Open Phonebook verwaltet Sollkonfigurationen. Keine abgeleiteten Fantasiedaten hinter privaten Routern.
- Vollständige Dokumentation auf Deutsch und Englisch gehört zu **jedem** Paket. Code, Tests, Sicherheitsbetrachtung, Backup und Rollback müssen jeweils dazugehören.

## Erster Entwicklungsstand

In `src/V2/` liegen unveränderliche Geräte-/Provisionierungsdatenmodelle und Schnittstellen für Hersteller- sowie Telefonieadapter. Erste Tests liegen in `tests/V2/`. Es gibt **noch keine** v0.2-Weboberfläche, keine gerätespezifische Konfiguration, keine neue Datenbankimplementation und keine produktiv nutzbare API.

Details, Modulgrenzen, Sicherheitsregeln und Reihenfolge der Implementierung: [English architecture specification](../v2-foundation.md).

## Referenzinstallation WEG

Vier Häuser, 24 Wohnungen, 2N-Türstationen im VLAN 330, Innenstationen in den Wohnungs-VLANs 301–324, DietPi in VLAN 390. Diese Werte werden später als Installationsdaten gepflegt und niemals im Programmcode fest vorgegeben.

**Regel:** Ein Modul ist erst fertig, wenn Implementierung, automatisierte Tests und Dokumentation im selben Release enthalten sind.
