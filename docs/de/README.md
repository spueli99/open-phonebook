# Open Phonebook – deutsche Dokumentation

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

Open Phonebook befindet sich in der Foundation-Phase. Es gibt noch keine stabile Version für den Produktivbetrieb.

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
- MariaDB/MySQL und PHP 8.3+
- eine Codebasis für Shared Hosting und lokale Appliance
- lokale Appliance mit nginx, PHP-FPM, MariaDB und systemd
- Direkt-SIP ohne PBX-Zwang; spätere PBX-Integration bleibt optional
- modulare Provisionierung für 2N, Fanvil, Yealink und weitere Adapter
- dokumentierte Integration mit dem Network Monitor
- Deutsch und Englisch für UI/Anwenderdokumentation
- strikte Trennung von Secrets und öffentlichem Webroot
