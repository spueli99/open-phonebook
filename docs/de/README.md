# Open Phonebook – deutsche Dokumentation

## Eigenständige WEG-Anwendung (neu, ohne Altlasten)

- [Installation mit SQLite-/MariaDB-Auswahl](v2-standalone-installation.md)
- [SQLite und MariaDB: Unterschiede und Prüfstand](v2-sqlite-engine.md)
- [Yealink SIP-T54W – vorhandenes Testtelefon](weg-yealink-t54w-vorbereitung.md)
- [Fanvil i506W – Vorbereitung](weg-fanvil-i506w-vorbereitung.md)

**Achtung:** Die weiter unten aufgeführten alten Kontakt-/Google-/Setup-Anleitungen gelten für die separate historische Anwendung, nicht für das bereinigte WEG-Paket.


- [v0.2 Neuentwicklung – Architekturgrundlage](v2-foundation.md)
- [v0.2 Gerätekatalog und Datenmodell](v2-device-catalog.md)
- [v0.2 Gebäudezuordnung und Gerätelebenszyklus](v2-device-lifecycle.md)
- [v0.2 Gerätezugänge und Provisionierungsgrundlage](v2-provisioning-core.md)
- [v0.2 HTTP-Provisionierungstest](v2-provisioning-http-pilot.md)
- [v0.2 Herstellerdateien und Yealink-CFG-Prototyp](v2-vendor-file-formats.md)
- [v0.2 neue Administratoroberfläche](v2-admin-shell.md)
- [v0.2 Direkt-SIP-Rufziele](v2-direct-sip-targets.md)

Die Entwicklungs- und Architektur-Dokumentation des Projekts wird grundsätzlich auf Englisch geführt. Die Benutzeroberfläche und die Anwenderdokumentation sollen mindestens Deutsch und Englisch unterstützen.

## Aktueller Stand

Die bereinigte WEG-Neuentwicklung liegt als Labor-/Entwicklungsstand vor. Es gibt noch keine produktiv freigegebene Türsprechanlagen-Version.

## Dokumentation

- [Einrichtung](setup.md)
- [DietPi – lokale Appliance](deployment-dietpi.md)
- [Anmeldung und Sitzungen](authentication.md)
- [Benutzerverwaltung](user-management.md)
- [Adressbücher und Kontakte](contacts.md)
- [Kontaktimporte](imports.md)
- [Google Kontakte](google-contacts.md)
- [Geräte](devices.md)
- [Anrufereignisse](call-events.md)
- [Benachrichtigungen](notifications.md)
- [Betrieb und Systemdiagnose](operations.md)
- [Backup und Wiederherstellung](backup-restore.md)
- [Release und Updates](update-release.md)
- [Audit-Ereignisse](audit.md)
- [HTTP-API-Referenz](api.md)

## Grundprinzipien

- universeller, herstellerneutraler Kern
- mehrere Benutzer und optionale Organisationen
- private und gemeinsam nutzbare Adressbücher
- lokale Kontakte sowie externe Quellen
- Yealink zunächst als erster Geräteadapter
- SIP-/Call-Events ohne PBX-Zwang
- Benachrichtigungen als austauschbare Provider
- Historische Kontaktanwendung: MariaDB/MySQL und PHP 8.3+; bereinigte WEG-App: SQLite oder MariaDB im Erstinstaller
- eine Codebasis für Shared Hosting und lokale Appliance
- WEG-Appliance mit nginx, PHP-FPM, wahlweise SQLite oder MariaDB und systemd
- Direkt-SIP ohne PBX-Zwang; spätere PBX-Integration bleibt optional
- modulare Provisionierung für 2N, Fanvil, Yealink und weitere Adapter
- dokumentierte Integration mit dem Network Monitor
- Deutsch und Englisch für UI/Anwenderdokumentation
- strikte Trennung von Secrets und öffentlichem Webroot
