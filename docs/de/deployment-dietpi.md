# DietPi – lokale Appliance

## Status

Dieses Dokument beschreibt das Zielbild für Open Phonebook v0.2. Es ist noch keine fertige Installationsanleitung.

Eine vollständig getestete Schritt-für-Schritt-Anleitung wird zusammen mit der Appliance-Implementierung ergänzt.

## Referenz-Stack

Vorgesehen sind:

- Raspberry Pi 4 oder vergleichbarer Debian-kompatibler Rechner
- aktuelle unterstützte DietPi-Version
- nginx
- PHP-FPM
- MariaDB
- Composer für Installation/Updates
- systemd

## Grundprinzipien

Die lokale Appliance soll:

- vollständig ohne Cloud funktionieren können
- keine PBX voraussetzen
- Direkt-SIP zwischen kompatiblen Endgeräten ermöglichen
- Kontakte, Geräte und Provisionierung zentral verwalten
- keine unnötigen Dauerprozesse benötigen
- keine Node-/React-/Vue-Laufzeit voraussetzen
- keine Container-Laufzeit voraussetzen
- über LAN oder VPN administriert werden können

## Dienste

nginx stellt ausschließlich das Verzeichnis `public/` bereit und leitet PHP an PHP-FPM weiter.

MariaDB speichert die persistenten Anwendungsdaten.

Zeitgesteuerte Aufgaben laufen bevorzugt als systemd-Timer mit kurzen Oneshot-Services, zum Beispiel:

- Benachrichtigungszustellung
- Aufbewahrungs-/Bereinigungsjobs
- optionale Quellensynchronisation
- spätere Provisionierungsabgleiche
- Backup-/Readiness-Prüfungen

## Sicherheit

Auch im lokalen Netz gelten weiterhin:

- HTTPS für die Verwaltungsoberfläche, soweit praktikabel
- authentifizierte Benutzer
- CSRF-Schutz
- explizite Rechte
- getrennte Geräte-/Provisionierungs-Credentials
- verschlüsselte Secrets
- keine Secrets in Logs
- Least-Privilege für Systemdienste
- Datenbank nicht öffentlich erreichbar

Provisionierungsendpunkte werden nur den tatsächlich benötigten Geräten/Netzen zugänglich gemacht.

## Updates

Der bestehende sichere Ablauf bleibt erhalten:

1. Readiness prüfen
2. verifiziertes Backup erstellen
3. exakten Release installieren
4. gesperrte Composer-Abhängigkeiten installieren
5. Update-Readiness prüfen
6. Migrationen nur bei Bedarf explizit ausführen
7. Readiness erneut prüfen
8. Smoke-Test durchführen

## Backup

Ein vollständiges Backup umfasst mindestens:

- MariaDB-Dump
- Laufzeitkonfiguration
- Application Key und notwendige Secrets
- Installationsstatus/-Lock
- exakten Release/Commit
- Composer-Lock
- Readiness-/Fingerprint-Metadaten
- Provisionierungsprofile und weitere persistente Appliance-Daten

Backups liegen außerhalb des Webroots.
