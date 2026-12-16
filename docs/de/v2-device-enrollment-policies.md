# v0.2 – Zentrale Freigaberichtlinien für bekannte Endgeräte

Ziel ist, **nicht jedes Gerät mehrfach einzeln freigeben zu müssen**. Für bereits bekannte Geräte, die ein Administrator in der Geräteverwaltung erfasst, kann die Freigabe über eine einmalig festgelegte Richtlinie automatisch erfolgen.

## Bedienung

1. Auf der lokalen Appliance im HTTPS-geschützten Adminbereich `/v2/admin/enrollment/` das Gebäude und ein exaktes Geräte-/Firmwareprofil auswählen.
2. Einmalig einstellen: **manuelle Freigabe (Standard)** oder **automatische Freigabe bei vertrauenswürdiger Administrator-Erfassung**.
3. Die automatische Variante wird nur akzeptiert, wenn die Firmwareangabe hinterlegt und HTTP- oder HTTPS-Provisionierung für dieses Profil als `device_tested` nachgewiesen ist. Eine Herstellerbeschreibung genügt nicht.
4. Neue, dem Gebäude und ggf. der Wohnung eindeutig zugeordnete Geräte werden in der bisherigen Inventarseite mit bekannter MAC-Adresse erfasst. Wenn die Richtlinie passt, erfolgt anschließend die normale Statusfreigabe ohne weiteren Klick.
5. Bestehende Geräte und Sperren bleiben unverändert. Eine einzelne manuelle Freigabe ist weiterhin möglich.

Die Einstellung wird je **Gebäude und Geräte-/Firmwareprofil** in MariaDB gespeichert. Standard ist gesperrt. Änderungen erfolgen nur nach Admin-Anmeldung mit Berechtigung und CSRF-Schutz; Richtlinienänderung und Audit-Eintrag gehören zu derselben Transaktion.

## Wichtig für spätere Vollautomatik

**Eine unbekannte MAC-Adresse wird dadurch nicht selbstständig freigeschaltet.** MAC-Adressen sind keine sicheren Authentifizierungsnachweise. Das System akzeptiert im aktuellen Stand nur eine vertrauenswürdige Erfassung durch einen angemeldeten Administrator. Neue Geräte müssen bislang noch im Inventar angelegt werden; die gesonderte Freigabeklickfolge fällt bei passenden Richtlinien weg.

Später kann eine **Sammelerfassung** bekannter MAC-Adressen (z. B. aus einer Tabelle) die manuelle Geräteeingabe ersetzen. Für wirklich automatisches Anschließen sind zusätzlich geräteseitige Bootstrap-Unterstützung, Hardware-Identitätsprüfung beziehungsweise vorab bekanntes Inventar, sichere Zugangsdaten, Richtlinien zur Rotation und ein geprüfter Herstelleradapter erforderlich.

HTTP-Provisionierung bleibt ein isolierter Testweg und HTTPS für die Administration zwingend. Keine automatische Gerätebereitstellung oder Türöffnung. Die neue Datenbankmigration ist `202612160006_v2_device_enrollment_policies`. Vor einer späteren Installation: Datensicherung und kontrolliertes Update.

Die Produktivgeräte, der Raspberry Pi und das Netzwerk wurden nicht verändert.
