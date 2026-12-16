# Open Phonebook v0.2 – Eigenständiger SQLite-Datenbankkern

**Stand: SQLite-Integration für den v0.2-Fachkern mit CI-Tests; noch keine vollständige SQLite-Installation der Webanwendung.**

Die laufende Anwendung nutzt derzeit MariaDB/MySQL für ihre Benutzeranmeldung, Kontakte, Web-Sitzungen, Benachrichtigungen und weiteren alten Funktionen. Diese Bereiche, das bisherige Installationsprogramm, `bin/migrate.php` und die Administrationsrouten sind **noch nicht auf SQLite umgestellt**. Deshalb darf in der produktiven Konfiguration **nicht einfach MariaDB durch SQLite ersetzt werden**.

Bereits neu für SQLite implementiert und integriert:
- Standorte, Häuser und Wohnungen;
- Geräteinventar, Geräte-/Firmwareprofile, Modellfähigkeiten, Statusübergänge und eine zentrale Freigaberichtlinie für alle Häuser;
- Sammelerfassung bekannter MAC-Adressen mit einer gemeinsamen Transaktion, vollständigem Rollback und Audit;
- Wohnungs-SIP-Rufziele, sichere Zuordnung zum freigegebenen Gerät;
- Gerätepasswort-Hashes, Passwortwechsel/Sperrung, versionierte Profile und gesicherter Abruf der synthetischen Testdatei;
- Übersichtsabfrage der v0.2-Daten.

Der Test `php tests/Integration/V2SqliteSmoke.php` arbeitet vollständig im Arbeitsspeicher. GitHub Actions prüft diesen Pfad in einem eigenen `sqlite-v2-smoke`-Job; die vorhandenen MariaDB-Tests bleiben erhalten.

Die Datenbankverbindung aktiviert Fremdschlüssel, beschränkte Wartezeiten bei Schreibkonflikten und bei Dateibetrieb das WAL-Journal. Neue Dateien erhalten Modus 0600; das Datenbankverzeichnis muss separat außerhalb des Webroots mit restriktiven Rechten (0700) bereitgestellt werden. Auf Sicherung der Datenbank einschließlich konsistenter WAL-Inhalte und Restore-Prüfung achten. Die SQLite-v0.2-Schemaversion wird geprüft, um veraltete Tabellen nicht stillschweigend mit neuem Code zu öffnen.

**Bis zu einer vollständigen SQLite-Installation fehlen** noch die Umstellung des gesamten Altbestands (insbesondere Login/Benutzer), eine Datenbankauswahl im Installer, alle produktiven Webrouten, Sicherungs-/Updateverfahren und ein belastbarer Mehrgeräte-/Stromausfalltest. Echte Yealink-, Fanvil- und 2N-Provisioningdateien und Geräteprüfungen fehlen ebenfalls.

Für einen unmittelbar funktionsfähigen Installationsweg bleibt MariaDB zunächst nötig. Es wurden weder der Raspberry Pi noch Router, Firewall, Netzwerk oder Geräte verändert.
