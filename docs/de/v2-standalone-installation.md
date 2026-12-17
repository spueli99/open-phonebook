# WEG Intercom Manager – Eigenständige Neuinstallation

Die WEG-Türsprechverwaltung wird **als eigenständige lokale Anwendung** eingerichtet. Keine Übernahme der bisherigen Kontaktverwaltung und **keine alten Tabellen für Google-Sync, Benutzer, E-Mail oder Benachrichtigungen**.

## Datenbank bei der Erstinstallation wählen

Die neue Installation erreichst du unter **`https://<lokaler-host>/install/`**. Dort gibt es direkt die Auswahl:

- **SQLite** – bevorzugt für die vier Häuser und 24 Wohnungen; kein Datenbankserver notwendig. Benötigt PHP mit `pdo_sqlite`. Datenbank liegt im privaten Verzeichnis `storage/weg-intercom-private/weg-intercom.sqlite`. Verzeichnis- und Datenbankrechte werden restriktiv gesetzt.
- **MariaDB** – alternative Datenbank für die gleiche neue WEG-Anwendung. Benötigt `pdo_mysql` und eine **frisch angelegte, leere, eigene MariaDB-Datenbank**. Host, Port, Name, Benutzer und Passwort im Installer eintragen. Das vorhandene Datenbankschema der alten Open-Phonebook-Anwendung wird ausdrücklich abgewiesen.

Administratornamen und Passwort (mindestens 16 Zeichen) bei der Installation festlegen. Danach erfolgt die Anmeldung über **`https://<lokaler-host>/admin/`**. Einrichtung und Verwaltung sind ausschließlich über HTTPS erreichbar; der Installer wird nach erfolgreicher Installation gesperrt.

Neue Anwendungskonfiguration unter **`config/weg-intercom.php`**, neuer Installationsmarker **`storage/weg-intercom.installed`**. Der alte Assistent `/setup/` und die alten Login-/Kontaktfunktionen werden nicht verwendet.

## Was bereits zur neuen Anwendung gehört

Gebäude und Wohnungen anlegen, Modelle/Firmwareprofile erfassen, einmalige **WEG-weite** Modellfreigabe, einzelne Geräte direkt am jeweiligen Haus beziehungsweise der Wohnung mit ihrer MAC-Adresse anlegen, SIP-Rufziele pro Wohnung verwalten und vorhandene Geräte anzeigen. Eine globale Freigabe greift nur bei zuvor nachweislich am Gerät getesteter Provisionierungsfunktion. Die Freigabe ist bewusst nicht je Haus getrennt. Es gibt keinen zusätzlichen globalen Ein-/Aus-Schalter für die Provisionierung: Abrufe sind ausschließlich für vorab angelegte und freigegebene Geräte mit gültigen Zugangsdaten, vorhandenem Profil und passendem Herstelleradapter möglich. Für das isolierte Labor ist Geräte-HTTP anfangs erlaubt; der Adminbereich bleibt HTTPS-pflichtig.

Die SQLite-Variante benötigt keinen MariaDB-Dienst. Die MariaDB-Variante führt dieselben grundlegenden WEG-Funktionen aus, aber mit einer eigenen leeren Datenbank.

## Backup und Systemumzug

Für **SQLite** steht ein verschlüsselter vollständiger Daten-/Konfigurationsexport per Shell bereit, einschließlich Administrator-, SIP-, Geräte-, Freigabe- und Auditdaten. Der Import ist ausschließlich auf einer **noch nicht installierten** Zielinstanz möglich und ändert den Datenbankpfad für das neue System. Die vorhandenen Provisionierungs-Transportregeln bleiben nach der Wiederherstellung erhalten. Registrierte Geräte und WEG-weite Modellfreigaben müssen nicht erneut angelegt werden; die Erreichbarkeit des neuen Servers ist einmalig zu prüfen.

Siehe [WEG-Systemexport und Umzug Pi 3 → Pi 4](weg-systemexport-und-umzug.md). **MariaDB-Export/Restore und SQLite↔MariaDB-Migration sind noch nicht implementiert.**

## Noch nicht einsatzbereit

**Die vollständige automatische Konfigurationsauslieferung an echte 2N-, Fanvil- und Yealink-Geräte ist noch offen.** Auch direkte SIP-Rufe, Videobild, Türöffnung und Provisoning-Verhalten müssen auf realer Hardware geprüft werden. Der Installer allein macht die Türsprechanlage noch nicht betriebsfähig.

Sicherheitsmaßnahmen: HTTPS, CSRF-Schutz, Passwort-Hashes, sichere Sitzung mit Erneuerung, Login-Drosselung, private SQLite-WAL-/SHM-Dateien, transaktionale Einzelgeräte-Registrierung. Für den Produktivbetrieb sind außerdem Backup-/Restore-Tests, Administratorpasswort-Wiederherstellung, Upgradeverfahren und Hardwaretests erforderlich.

**Keine Veränderungen** an Raspberry Pi, VLAN, Firewall, vorhandener Open-Phonebook-Installation oder echten SIP-Geräten.

## Eigenständiges Installationspaket ohne alte Anwendung

Für die WEG soll **nicht das gesamte bisherige Repository** auf den Raspberry Pi kopiert werden. Stattdessen aus einer geprüften Entwicklerausgabe ein **bereinigtes v0.2-Paket** erzeugen:

```bash
php bin/build-weg-v2.php /tmp/weg-intercom-manager
cd /tmp/weg-intercom-manager
composer dump-autoload --no-interaction
```

Das Paket enthält die neuen v0.2-Quellklassen, eigene SQLite-/MariaDB-Auswahl, WEG-Anmeldung und die erforderlichen gemeinsamen Basisbausteine. **Nicht enthalten:** `/setup/`, bisherige Webrouten `/v2/admin/` (historical repository only), Kontaktverwaltung, Google-Sync, Benachrichtigungsverwaltung, alte Benutzerklassen und vorhandene Konfigurationsdateien. Die neue Anwendung verwendet nur `/install/` und `/admin/` sowie ihre CSS-Datei. Der Webserver muss als DocumentRoot ausschließlich das **`public/` des bereinigten Pakets** verwenden. `config/` und `storage/` müssen außerhalb des Webroots bleiben.

Die Bereinigung ist durch den separaten CI-Test abgesichert. Vor tatsächlichem Einsatz weiterhin Backup-, Geräte- und Firmwaretests durchführen.

**Clean public URLs in the standalone package:** `/` redirects to `/install/` until installation, then to `/admin/`; the CSS is served at `/assets/admin.css`. The standalone package has **no `/v2/` URL namespace**. Source namespaces and development documentation may retain their version names for compatibility; they are not public routes.

## Geprüftes WEG-Laborinstallationspaket herunterladen

Nach erfolgreichem GitHub-Actions-Lauf auf develop ist im betreffenden Lauf das Artefakt **weg-intercom-manager-standalone-lab** verfügbar. Es enthält weg-intercom-manager-lab.zip sowie SHA256SUMS. Das Archiv wird **erst nach erfolgreichen Prüfungen** für PHP 8.3, PHP 8.4, SQLite und MariaDB erzeugt und die Prüfsumme im CI kontrolliert. Für die spätere DietPi-Installation ausschließlich den Paketinhalt (mit eigenem public/-Webroot) verwenden, niemals den historischen Repository-Webroot. Nach dem Entpacken Verzeichnisrechte für config/ und storage/ sowie die Datenbankverbindung und HTTPS prüfen. Die Prüfsumme vor der Installation erneut kontrollieren.

**Achtung:** Das veröffentlichte ZIP heißt bewusst Laborpaket, solange die vollständigen 2N-, Fanvil- und Yealink-Konfigurationen noch nicht auf realer Hardware geprüft sind. Der funktionierende Installer ist kein Nachweis einer betriebsbereiten Türsprechanlage.
