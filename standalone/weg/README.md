# WEG Intercom Manager

Eigenständige, lokal betriebene Anwendung zur Verwaltung von SIP-Türstationen und Wohnungsstationen. **Kein Open-Phonebook-Server, keine Kontaktverwaltung, kein Google-Sync und keine externe PBX vorausgesetzt.**

## Installation und Zugriff

- `/install/`: einmalige Erstinstallation (HTTPS).
- `/admin/`: Verwaltung von Häusern, Wohnungen, Gerätemodellen, Einzelgeräten, Rufzielen und hausbezogenen Türöffnercodes (HTTPS).
- `/provision/`: gerätebezogener Konfigurationsabruf (für das isolierte Intercom-Labor zunächst HTTP möglich; individuelle Zugangsdaten und Modellfreigaben erforderlich).

Bei der Installation zwischen **SQLite** (Standard) und **MariaDB** wählen.

- SQLite-Datenbank: `storage/weg-intercom-private/weg-intercom.sqlite`.
- Private Anwendungskonfiguration: `config/weg-intercom.php`.
- Installationsmarker: `storage/weg-intercom.installed`.
- MariaDB: eine **leere, eigene Datenbank** mit empfohlenem Namen `weg_intercom_manager`; die Anwendung erzeugt darin ausschließlich ihre WEG-Tabellen.
- Die Datenbanktabellen beginnen im Standalone-Paket mit `weg_`; PHP-Klassen verwenden den eigenen Namensraum `WegIntercom\\`.

`public/` muss der einzige Webroot sein. `config/` und `storage/` sind privat und dürfen nicht direkt vom Webserver ausgeliefert werden.

## Geräteablauf

1. Haus und Wohnung anlegen, Türstation dem Haus zuordnen.
2. SIP-Adresse und DTMF-Türcode einmalig am Haus hinterlegen; der Code wird verschlüsselt gespeichert.
3. Wohnungsstation einzeln mit Hersteller, Modell, Firmware und MAC zuordnen.
4. Nach einmalig dokumentierter Hardwareprüfung wird das bekannte Gerätemodell freigegeben. Der T54W-Adapter erzeugt aus der Hauszuordnung die passende Konfiguration und nach bestätigtem Test Kurzwahl- und DTMF-Tasten.
5. Beim ersten Gerät muss die Provisionierungsserver-Adresse samt individuellen Zugangsdaten am Gerät bzw. über einen gesicherten Bootstrap eingerichtet werden. Eine eingetragene MAC allein kann diese Information nicht übermitteln.

**Noch keine Hardwareabnahme.** 2N IP Verso 2.0, Yealink SIP-T54W und Fanvil i506W müssen ihre Protokolle/Funktionen real bestätigen, bevor produktiver Türöffnerbetrieb freigegeben wird.

## Datensicherung und Umzug

Für SQLite ist ein verschlüsselter vollständiger Export/Restore mit Schlüsselmaterial vorgesehen; Restore nur auf einem noch nicht installierten Ziel. Bei einem Umzug bleibt der Hauscode dank mitgeführtem Anwendungsschlüssel entschlüsselbar. Die Details stehen unter `docs/de/weg-systemexport-und-umzug.md`.

Das Paket enthält ausschließlich die für die WEG-Anwendung benötigten Module. Entwicklungsklassen im gemeinsamen Quellrepository werden für das Paket in den **eigenen Namespace und das eigene Schema** übertragen; bestehende Open-Phonebook-Daten werden weder importiert noch benötigt.

Weitere Dokumentation: `docs/de/v2-standalone-installation.md`, `docs/de/intercom-topologie-und-monitor-design.md`.

**Kein automatischer Eingriff in Router, VLANs, Türschlösser oder einen Raspberry Pi.**
