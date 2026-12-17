# WEG Intercom Manager – verschlüsselter Systemexport und Wiederherstellung

**Stand: Laborfunktion. Nicht ohne Restore-Test auf einem Produktivsystem einsetzen.**

## Zweck und Umfang

Für den geplanten Umzug **Raspberry Pi 3 → Raspberry Pi 4** kann die vollständige eigenständige **SQLite-Installation** in ein verschlüsseltes Archiv exportiert und auf einem **noch nicht eingerichteten** Zielsystem wiederhergestellt werden.

Das Archiv enthält einen transaktionskonsistenten SQLite-Snapshot einschließlich Standorten, Häusern, Wohnungen, Gerätemodellen, Firmwaretests, globalen Freigaben, Geräteinventar, SIP-Zielen, Provisionierungsprofilen, Passwort-Hashes, Auditprotokoll und Administratorkonten. Zusätzlich wird der **ursprüngliche Anwendungsschlüssel** gesichert, damit Anmeldungen und gespeicherte Zuordnungen erhalten bleiben. **Hausbezogene Türprofile einschließlich AES-256-GCM-verschlüsselter DTMF-Codes** werden vollständig in der SQLite-Datenbank übernommen und bleiben mit diesem Schlüssel entschlüsselbar. Das Archiv enthält **keinen Anwendungscode**, keine PHP-Dateien und keine alten Open-Phonebook-Daten.

Die Verschlüsselung erfolgt lokal mit **AES-256-GCM**, zufälligem Salz/Nonce und **PBKDF2-HMAC-SHA256 (310.000 Iterationen)**. Datenbankinhalt und Format werden nach dem Entschlüsseln anhand von Checksummen und SQLite-Integritäts-/Fremdschlüsselprüfungen kontrolliert.

**Wichtig:** Das Archiv enthält hochsensible Daten. Sein Schutz hängt von der Stärke der Passphrase ab. Archiv und Passphrase niemals gemeinsam öffentlich speichern.

## Export – Quelle (Pi 3)

Nur über eine lokale Shell, **nicht über einen Web-Endpunkt**. Für den Export wird das bereinigte Standalone-Paket vorausgesetzt; der Befehl läuft im Verzeichnis der Anwendung (mit `bin/weg-migrate.php`). Ein konsistenter SQLite-Snapshot wird per `VACUUM INTO` erstellt, ohne den Betrieb dauerhaft anzuhalten.

Passphrase ohne Shell-History erzeugen und nur temporär als Datei mit Berechtigung `0600` verwenden:

```bash
umask 077
read -rs -p 'Migrations-Passphrase (mindestens 16 Zeichen): ' WEG_SECRET
printf '\n'
printf '%s' "$WEG_SECRET" > /root/weg-migration.key
unset WEG_SECRET
chmod 600 /root/weg-migration.key

cd /opt/weg-intercom-manager
WEG_MIGRATION_PASSPHRASE_FILE=/root/weg-migration.key \
  php bin/weg-migrate.php export /root/weg-pi3-export.weg
sha256sum /root/weg-pi3-export.weg
```

Der Export **überschreibt keine bestehende Datei**. Der Archivpfad muss außerhalb des öffentlichen Web-Verzeichnisses liegen. Export nur von einer vollständig installierten **SQLite**-Instanz.

Datei über einen kontrollierten Weg auf den Pi 4 übertragen, SHA256 vergleichen und verschlüsseltes Archiv zusätzlich extern sichern. Die Passphrase separat und sicher verwahren.

## Import – leeres Ziel (Pi 4)

1. **Denselben freigegebenen Standalone-Release** auf den Pi 4 kopieren, PHP/Extensions einrichten, `composer dump-autoload` ausführen und Web-DocumentRoot ausschließlich auf `public/` setzen.
2. **Nicht** den Web-Installer ausführen. `config/weg-intercom.php`, `storage/weg-intercom.installed` und die Zieldatenbank dürfen noch nicht existieren.
3. Das Archiv außerhalb von `public/` ablegen, die Archivpassphrase wieder als `0600`-Datei bereitstellen und danach lokal ausführen:

```bash
cd /opt/weg-intercom-manager
WEG_MIGRATION_PASSPHRASE_FILE=/root/weg-migration.key \
  php bin/weg-migrate.php restore /root/weg-pi3-export.weg
```

4. Die Anwendung erzeugt `storage/weg-intercom-private/weg-intercom.sqlite`, schreibt die Konfiguration **mit neuem lokalen Datenbankpfad** und aktiviert erst nach erfolgreicher Integritätskontrolle den Installationsmarker.
5. Die bisherigen **HTTP-/HTTPS-Provisionierungsregeln und optionalen Adaptereinstellungen bleiben beim Restore erhalten**. Registrierte MACs, Gerätestatus und WEG-weite Modellfreigaben bleiben ebenfalls erhalten. Auf dem Ziel einmalig Erreichbarkeit, neue Serveradresse und Firewall prüfen; keine erneute Freigabe sämtlicher Geräte erforderlich.
6. Mit dem **bestehenden Admin-Konto** anmelden, alle 4 Häuser, 24 WE, Geräte, Rufziele, Freigaben und Auditprotokolle abgleichen; separaten Testabruf durchführen, erst danach Quellbetrieb geordnet abschalten.
7. Temporäre Passphrasedatei auf beiden Systemen entfernen. Das verschlüsselte Archiv im gesicherten Backup aufbewahren.

Eine **bereits installierte** Zielinstanz wird ausdrücklich abgewiesen. Es gibt keinen Datenbank-Merge und keine automatisierte Überschreibung; für einen Restore einer produktiven Zielinstanz sind zunächst vollständiger Backup, dokumentierte Deinstallation/Rollback und Wartungsfenster notwendig.

## Grenzen

- **Nur SQLite → SQLite**. MariaDB → MariaDB oder SQLite ↔ MariaDB ist **noch nicht implementiert oder freigegeben**.
- Die Anwendungsdateien, nginx, PHP-FPM, Systemdienste, Zertifikate, DNS, Firewall und Netzwerkadressen müssen separat bereitgestellt werden. Sie gehören bewusst nicht in das Datenarchiv.
- Das Archiv enthält die Anwendungsidentität/Anmeldedaten und darf nur vertrauenswürdig übertragen werden. Der Umzug muss auf einem isolierten Testziel erprobt werden.
- Ein erfolgreiches Restore bestätigt keine 2N-/Fanvil-/Yealink-Provisionierung oder Türöffnungsfunktion. Unbekannte, nicht angelegte MAC-Adressen dürfen niemals allein durch einen Geräteabruf in die Datenbank übernommen werden.

## Test- und Freigabegrenzen

Automatisierte Tests prüfen verschlüsselte SQLite-Exporte, Daten-/Schlüsselerhalt, falsche Passphrase, Webroot-Sperre und abgewiesene bestehende Installation. Zusätzlich ist vor Livebetrieb ein **echter Restore-Test auf dem Pi 4** mit anschließender Datensichtung notwendig.
