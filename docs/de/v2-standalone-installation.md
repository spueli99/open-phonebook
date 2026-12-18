# Intercom Manager – Neuinstallation nur für die WEG

Die WEG-Türsprechverwaltung wird **als eigenständige lokale Anwendung** eingerichtet. Keine Übernahme der bisherigen Kontaktverwaltung und **keine alten Tabellen für Google-Sync, Benutzer, E-Mail oder Benachrichtigungen**.

## Datenbank bei der Erstinstallation wählen

Die neue Installation erreichst du unter **`https://<lokaler-host>/intercom-manager/install/`**. Dort gibt es direkt die Auswahl:

- **SQLite** – bevorzugt für die vier Häuser und 24 Wohnungen; kein Datenbankserver notwendig. Benötigt PHP mit `pdo_sqlite`. Datenbank liegt im privaten Verzeichnis `storage/intercom-manager/intercom-manager.sqlite`. Verzeichnis- und Datenbankrechte werden restriktiv gesetzt.
- **MariaDB** – alternative Datenbank für die gleiche neue WEG-Anwendung. Benötigt `pdo_mysql` und eine **frisch angelegte, leere, eigene MariaDB-Datenbank**. Host, Port, Name, Benutzer und Passwort im Installer eintragen. Das vorhandene Datenbankschema der alten Open-Phonebook-Anwendung wird ausdrücklich abgewiesen.

Administratornamen und Passwort (mindestens 16 Zeichen) bei der Installation festlegen. Danach erfolgt die Anmeldung über **`https://<lokaler-host>/intercom-manager/`**. Einrichtung und Verwaltung sind ausschließlich über HTTPS erreichbar; der Installer wird nach erfolgreicher Installation gesperrt.

Neue Anwendungskonfiguration unter **`config/intercom-manager.php`**, neuer Installationsmarker **`storage/intercom-manager.installed`**. Der alte Assistent `/setup/` und die alten Login-/Kontaktfunktionen werden nicht verwendet.

## Was bereits zur neuen Anwendung gehört

Gebäude und Wohnungen anlegen, Modelle/Firmwareprofile erfassen, einmalige **WEG-weite** Modellfreigabe, bekannte Geräte einzeln anhand ihrer MAC-Adresse anlegen, SIP-Rufziele pro Wohnung verwalten und vorhandene Geräte anzeigen. Eine globale Freigabe greift nur bei zuvor nachweislich am Gerät getesteter Provisionierungsfunktion. Die Freigabe ist bewusst nicht je Haus getrennt.

Die SQLite-Variante benötigt keinen MariaDB-Dienst. Die MariaDB-Variante führt dieselben grundlegenden WEG-Funktionen aus, aber mit einer eigenen leeren Datenbank.

## Noch nicht einsatzbereit

**Die vollständige automatische Konfigurationsauslieferung an echte 2N-, Fanvil- und Yealink-Geräte ist noch offen.** Auch direkte SIP-Rufe, Videobild, Türöffnung und Provisoning-Verhalten müssen auf realer Hardware geprüft werden. Der Installer allein macht die Türsprechanlage noch nicht betriebsfähig.

Sicherheitsmaßnahmen: HTTPS, CSRF-Schutz, Passwort-Hashes, sichere Sitzung mit Erneuerung, Login-Drosselung, private SQLite-WAL-/SHM-Dateien, atomare Sammelimporte. Für den Produktivbetrieb sind außerdem Backup-/Restore-Tests, Administratorpasswort-Wiederherstellung, Upgradeverfahren und Hardwaretests erforderlich.

**Keine Veränderungen** an Raspberry Pi, VLAN, Firewall, vorhandener Open-Phonebook-Installation oder echten SIP-Geräten.

## Eigenständiges Datenbankschema

SQLite und MariaDB verwenden ausschließlich Tabellen mit dem Präfix `im_`; beide starten bei Schema-Version 1. Der vorgeschlagene MariaDB-Datenbankname ist `intercom_manager`.

Die vollständige Tabellenübersicht, Sicherheitsregeln sowie Anforderungen an Backup/Restore stehen in [Intercom Manager – Datenbank](intercom-manager-datenbank.md).
