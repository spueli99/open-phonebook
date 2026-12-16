# v0.2 – SIP-Rufziele sicher einem Gerät zuordnen

Dieser Entwicklungsschritt verknüpft die gespeicherten **Wohnungs-Rufziele** mit den verwalteten Endgeräten, ohne dabei bereits eine Hersteller-Konfigurationsdatei auszugeben.

## Ablauf

Der `DeviceCallPlanResolver` ermittelt anhand einer **serverseitig bekannten Geräte-ID** die zugehörige Wohnung und deren Rufplan. Ein Ergebnis wird ausschließlich erzeugt, wenn das Gerät aktiv und freigegeben (`approved`) ist, eine Gebäude- und Wohnungszuordnung besitzt, die Wohnung tatsächlich zu diesem Gebäude gehört, Standort/Gebäude/Wohnung aktiv sind und mindestens ein gültiges SIP-Rufziel vorliegt.

Unbekannte, noch nicht freigegebene, gesperrte, stillgelegte oder falsch zugeordnete Geräte erhalten kein Ergebnis. Der ermittelte Rufplan enthält die Geräteidentität einschließlich MAC-Adresse, die Wohnungs-ID, die Reihenfolge der maximal vier SIP-Ziele und einen reproduzierbaren SHA-256-Prüfwert. Der Prüfwert dient nur dem Erkennen von Änderungen – **nicht** der Authentifizierung.

Eine zusätzliche MariaDB-Integrationsprüfung testet Registrierung → Freigabe → Rufplanauflösung → Sperrung mit echten Repository-Klassen.

## Bewusste Grenzen

Es gibt **noch keinen öffentlichen Abruf** dieser Daten und keine automatische Übergabe an 2N, Fanvil oder Yealink. Das Modul darf später erst **nach** Geräteauthentifizierung, Rechte- und Dateinamenprüfung sowie firmwarebezogener Freigabe mit einem Herstelleradapter verbunden werden.

Ein Rufplan mit vier Adressen bedeutet nicht automatisch, dass ein Endgerät vier Stationen parallel klingeln lassen kann. Das muss am jeweiligen Modell geprüft werden. Keine realen SIP-Anrufe, keine PBX-Anbindung, keine Änderungen an produktiven Raspberry Pis oder am Netzwerk.

Keine neuen Datenbankmigrationen oder Betriebsschalter erforderlich.
