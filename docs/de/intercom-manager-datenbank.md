# Intercom Manager – eigenständige Datenbank (Schema 1)

**Geltungsbereich:** Neue, lokale Anwendung „Intercom Manager“. Nicht das bisherige Open Phonebook. Keine Migration und keine gemeinsame Datenbank mit der Altanwendung.

## Installation

- **SQLite (Standard):** `storage/intercom-manager/intercom-manager.sqlite`. Verzeichnis außerhalb des Webroots, Modus 0700, Datenbankdatei 0600. SQLite WAL und Fremdschlüssel sind aktiviert.
- **MariaDB (alternativ):** Bei Installation frei wählbare, vorher angelegte, **leere und ausschließlich dieser Anwendung gehörende** Datenbank. Vorgeschlagener Name: `intercom_manager`.
- **Schema-Marker:** `im_schema_info`, Schema-Version `1` für beide Treiber. Ein vorhandenes, fremdes SQLite-Schema ohne Marker wird abgewiesen; MariaDB muss bei Erstinstallation leer sein.
- **Konfiguration:** `config/intercom-manager.php`. **Installationsmarker:** `storage/intercom-manager.installed`.
- **Keine** Verbindung zur bisherigen produktiven Kontakt-/Google-Sync-Datenbank. `Open Phonebook` wird nicht überschrieben.

## Einheitliche Tabellen in SQLite und MariaDB

| Tabelle | Zweck |
|---|---|
| `im_schema_info` | Schema-Version |
| `im_sites` | Standorte/WEG |
| `im_buildings` | Gebäude/Häuser |
| `im_units` | Wohnungen |
| `im_device_models` | Hersteller-/Gerätemodelle und Firmwareprofile |
| `im_device_model_capabilities` | Geprüfte Modellfunktionen |
| `im_devices` | Registrierte konkrete Geräte inkl. MAC und Zuordnung |
| `im_model_enrollment_policies` | Zentrale Modellfreigabe |
| `im_unit_sip_targets` | Lokale SIP-Rufziele je Wohnung |
| `im_unit_phone_targets` | Festnetz-/Mobilrufziele und SIP-Ausgangskonto |
| `im_provisioning_credentials` | Nur Passwort-Hashes je Gerät |
| `im_provisioning_profiles` | Versionierte Geräteprofile |
| `im_provisioning_assignments` | Aktuelle Profilversion je Gerät |
| `im_audit_events` | Änderungsprotokoll |
| `im_admins` | Lokale Administratorkonten |
| `im_admin_login_failures` | Login-Drosselung |

Alle von der Neuinstallation erzeugten Anwendungstabellen beginnen mit `im_`. Keine Tabellen `v2_*`, `users`, `contacts` oder Google-Sync-Tabellen.

## Sichere Datenmigration und Backup

Eine frühere Prototyp-Datenbank mit `v2_*`-Tabellen ist **nicht** kompatibel und wird **nicht** stillschweigend aktualisiert. Der saubere Pfad für einen frischen Beginn: alte Vorabinstallation vorab separat archivieren, Intercom Manager in einer *neuen* Datenbank installieren und autorisierte Sach-/Gerätedaten kontrolliert neu erfassen. Das ist keine implementierte automatische Migration.

Ein vollständiges Backup muss **zusammen** enthalten: (1) konsistent gesicherte SQLite-Datenbank **oder** MariaDB-Dump, (2) die Datei `config/intercom-manager.php` mit dem geheimen Anwendungsschlüssel und (3) `storage/intercom-manager/2n/` mit den verschlüsselten 2N-Originalvorlagen. Bei SQLite unbedingt WAL-Checkpoint/Online-Backup verwenden, nicht nur die laufende Hauptdatei kopieren. Backups verschlüsseln, Berechtigungen beschränken, Restore in isolierter Testinstanz prüfen.

**Wichtig:** Ohne ursprünglichen Anwendungsschlüssel können 2N-Vorlagen nicht entschlüsselt werden. Ein erfolgreiches DB-Backup allein ist daher keine vollständige Wiederherstellung.

## Abnahme und Rollout

Die CI muss SQLite-Neuinstallation, MariaDB-Neuinstallation, SQL-Integrität, 2N-XML-Export, PHP 8.3/8.4 und Composer-Audit bestehen. Vor Live-Installation sind Hardwaretest an der 2N, Prüfung der Provisioning-URL und Freigabe über nginx/MikroTik erforderlich. Das bestehende WEG-Monitoring auf dem Pi 4 darf nicht gestört werden.
