# SQLite oder MariaDB – Datenbankwahl für die eigenständige WEG-Anwendung

**Stand: 16.12.2026 – Implementierter Labor-/Entwicklungsstand, noch keine Produktivfreigabe.**

## Wichtige Unterscheidung

Es existieren im Repository zwei getrennte Installationswege:

| | Bereinigtes WEG-Standalone-Paket | Historische Kontaktanwendung |
|---|---|---|
| Installer | `/install/` | `/setup/` |
| SQLite | **Ja**, mit `pdo_sqlite` | **Nein** |
| MariaDB | **Ja**, mit `pdo_mysql` | **Ja** |
| Daten | neue WEG-Benutzer, Standorte, Wohnungen, Gerätemodelle, Richtlinien, MACs, Rufziele | historische Benutzer, Kontakte, Sync, Benachrichtigungen |
| Migration des Altbestands | **Nicht vorgesehen** | bisheriger Weg |

Nur das mit `php bin/build-weg-v2.php` erzeugte, bereinigte Paket besitzt die vereinbarte Datenbankauswahl. Der Entwicklungspfad `public/v2/install/` im historischen Repository ist **nicht** der zu installierende öffentliche Webroot. Im Standalone-Paket gibt es keine öffentliche `/v2/`-URL.

## SQLite (Empfehlung für die lokale WEG)

- Kein separater Datenbankserver; `pdo_sqlite` muss installiert sein.
- Private Datei `storage/v2-private/openphonebook.sqlite` außerhalb des Webroots.
- Restriktive Dateisystemrechte, Fremdschlüsselprüfung, Busy-Timeout und WAL-Modus.
- Bei Sicherungen darf eine laufende WAL-Datenbank **nicht** durch unkoordiniertes Kopieren nur der `.sqlite`-Datei gesichert werden. Konsistente SQLite-Backup-API bzw. kontrollierten, dokumentierten Backup-/Restore-Pfad einsetzen.
- Wiederherstellung, Stromausfallverhalten und gleichzeitige Schreibzugriffe müssen vor Produktivfreigabe geprüft werden.

## MariaDB (wahlweise)

- `pdo_mysql` benötigt; Verbindung zu einer **neu angelegten, leeren, exklusiven** Datenbank.
- Host, Port, Datenbankname, Benutzer und Passwort im Installer eintragen.
- Keine bestehende Datenbank des historischen Open Phonebook wiederverwenden.
- Separaten, eingeschränkten Datenbankbenutzer, Datensicherung und Restore-Probe vorsehen.
- Die neue WEG-Anwendung nutzt auch unter MariaDB das eigenständige WEG-Schema.

## Abgrenzung der Tests

Die GitHub-Actions-Konfiguration enthält SQLite- und MariaDB-Installationstests, Integrations-Smokes und die Paketprüfung. Ob ein **konkreter Commit** grün ist, muss am zugehörigen Workflow-Lauf geprüft werden. Die Labortests sind **kein Nachweis** für eine produktive Installation, einen sicheren Restore oder die Funktion realer 2N-/Fanvil-/Yealink-Geräte.

Im Standalone-Paket sind die neue Anmeldung, Standort-/Geräteverwaltung und die Verwaltungsgrundlagen getrennt vom historischen Kontaktprogramm. Die reale Direkt-SIP-Provisionierung und Gerätefreigabe bleiben ausdrücklich von Hardwaretests abhängig.

Siehe [Neuinstallation](v2-standalone-installation.md) und [T54W-Hardwareprüfung](weg-yealink-t54w-vorbereitung.md).
