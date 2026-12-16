# Open Phonebook v0.2 – HTTP-Testabruf und Gerätezugänge

**Status: Entwicklungs-Pilot, noch keine produktive Provisionierung.** Der neue Geräteabruf und eine kleine Administratorseite sind implementiert, aber standardmäßig abgeschaltet. Die bestehenden Dienste auf DietPi und ALL-INKL bleiben unverändert.

## Was bereits vorhanden ist

- `GET /v2/provision/`: HTTP-Basic-Anmeldung mit der Geräte-UUID und dem individuellen Passwort. Der Server prüft Freigabe, Profilrevision und Adapter. Falsche Anmeldungen werden begrenzt, sensible Antworten nicht zwischengespeichert.
- `/v2/admin/provisioning/`: einfache Bedienseite nur für Systemadministratoren mit vorhandener Sitzung, CSRF-Schutz und **HTTPS-Pflicht**. Hier lassen sich Gerätepasswörter ausstellen/erneuern/widerrufen und einfache nicht geheime Profilversionen veröffentlichen.
- Ein Testadapter liefert ausschließlich für den künstlichen Hersteller `Open Phonebook Test` und das Modell `Provisioning Probe` eine kurze Bestätigungsdatei aus. Er dient zur Prüfung der kompletten Auslieferungskette.

**Einschränkung:** Echte Konfigurationsdateien für **2N, Fanvil und Yealink** gibt es in diesem PR noch nicht. Die jeweiligen Dateinamen, Formate und Parameter müssen aus konkreten Herstellerunterlagen beziehungsweise Exporten gewonnen und mit einer passenden Firmware getestet werden. Ein echtes Endgerät erhält aktuell vom Piloten keine passende Konfiguration.

## Sicherheit und Aktivierung

Beide Routen werden nur im Appliance-Profil und bei `provisioning.enabled = true` aktiviert. HTTP ist zusätzlich nur erlaubt, wenn `provisioning.allow_http = true` eingestellt ist. Standardmäßig sind beide Werte `false`.

Die Einstellungen gehören in die private `config/local.php`, nicht in ein öffentliches Repository. Die Administratorseite selbst erfordert **immer HTTPS**; die HTTP-Freigabe betrifft nur den Gerätepoll.

HTTP Basic überträgt das Passwort bei HTTP unverschlüsselt. Deshalb zunächst nur in einem getrennten Testnetz und nur mit Testgeräten/Test-Credentials. Keine echten SIP-Passwörter oder Bewohnerdaten über HTTP verschicken. Die Firewall am RB5009 bleibt die externe Schutzgrenze, nicht die Anwendung.

Die Administratorseite ist noch keine vollständige AppShell: Gerät anlegen/freigeben, Audit-Protokoll, dedizierte Berechtigungen für weitere Rollen, Gerätesekret-Verschlüsselung, echte Herstelleradapter und erweiterte Sicherheitsprüfung folgen. Eine Geräte-ID muss vorher über die Fachlogik angelegt und freigegeben sein.

## Tests und Dokumentation

Automatisierte Unit-Tests kontrollieren Basic-Parsing und die Beschränkung auf das synthetische Testgerät. Die MariaDB-Integration prüft die tatsächliche Konfigurationsauslieferung, Profilwechsel, Passwortwechsel, Sperrung und Widerruf. Sämtliche Dokumente sind Teil des Releases.

Details und konkrete Konfigurationsregeln: [englische Spezifikation](../v2-provisioning-http-pilot.md).
