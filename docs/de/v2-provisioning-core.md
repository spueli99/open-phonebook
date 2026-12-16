# Open Phonebook v0.2 – Provisionierungsgrundlage

**Stand:** Geräte-Zugangsdaten, Profilversionen, MariaDB-Speicherung und Tests umgesetzt. Es gibt noch **keinen öffentlich nutzbaren Provisionierungs-Endpunkt und keine fertigen 2N-/Fanvil-/Yealink-Konfigurationsgeneratoren**. Weder der Pi 4 noch ALL-INKL wurden verändert.

## Individuelle Gerätezugänge

Freigegebene, aktive Geräte bekommen ein eigenes, zufälliges 256-Bit-Passwort. Als Benutzername dient die interne Geräte-ID. Das Passwort wird nur bei der Ausstellung zurückgegeben; MariaDB speichert ausschließlich den Passwort-Hash.

Ein erneutes Ausstellen ersetzt das vorherige Passwort, ein Widerruf entfernt dessen Hash. Gesperrte, ausgemusterte, inaktive oder nicht freigegebene Geräte dürfen sich nicht authentifizieren. Die MAC-Adresse allein ist keine sichere Authentifizierung.

Eine spätere Admin-Oberfläche muss die Ausstellung, Erneuerung und den Widerruf mit Benutzerrechten, CSRF-Schutz und Änderungsprotokoll absichern. Diese Bedienoberfläche ist **noch nicht** implementiert.

## Konfigurationsprofile

Pro Gerät sind mehrere unveränderliche Revisionen möglich. In der Datenbank wird gesondert gespeichert, welche Revision aktiv ist. Die Aktivierung erfolgt innerhalb einer Transaktion. Unbeabsichtigtes Überschreiben bereits veröffentlichter Revisionen wird verhindert.

Die Profile erlauben aktuell nur einfache, validierte **nicht geheime** Parameter. SIP-Passwörter und andere Zugangsdaten gehören künftig in eine separate verschlüsselte Secret-Verwaltung und sind ausdrücklich noch nicht Teil des Profilmodells.

## HTTP und HTTPS

Die fachliche Auslieferung überprüft Geräte-ID, Passwort, Freigabestatus, aktuelles Profil und passenden Herstelleradapter. HTTP muss explizit aktiviert werden; HTTPS bleibt ohne Änderung der Profile möglich. Für unbekannte Hersteller und Modelle wird keine Konfiguration generiert.

**HTTP überträgt Zugangsdaten unverschlüsselt.** Für echte SIP-Passwörter ist das keine sichere Transportlösung. Vor einer produktiven Inbetriebnahme brauchen wir eine abgesicherte Schnittstelle mit Rate-Limiting, gleichförmigen Fehlern, passenden HTTP-Headern, eingeschränktem Netzwerkzugriff sowie real getesteten Geräteformaten. Die früher gescheiterte KAS-/Let's-Encrypt-Automatik wird nicht vorausgesetzt.

## Datenbank, Tests, Betrieb

Neue MariaDB-Tabellen: `v2_provisioning_credentials`, `v2_provisioning_profiles`, `v2_provisioning_assignments`. Integrierte Tests prüfen Ausstellen, Rotieren und Widerrufen, Sperrstatus, Profilversionen und HTTP-Freigabe. MariaDB bleibt unterstützt, SQLite ist noch offen.

Schreibzugriffe erfolgen bei Änderungen, nicht bei jedem Netzwerk-Poll. Das berücksichtigt die SD-Karte im DietPi-Pi4. Datenbanksicherung und Wiederherstellung müssen vor dem produktiven Einsatz geprüft werden.

Ausführliche Sicherheitsregeln und offene Arbeiten: [englische Spezifikation](../v2-provisioning-core.md).
