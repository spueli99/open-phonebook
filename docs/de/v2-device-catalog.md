# Open Phonebook v0.2 – Gerätekatalog und Datenmodell

**Stand:** Datenmodelle, MariaDB-Speicherung und Tests umgesetzt. Noch kein installierbares v0.2-Komplettpaket und keine produktive Provisionierung.

## Standorte und Wohnungen

Die bestehenden zusätzlichen Tabellen `sites`, `buildings` und `units` speichern Standorte, Gebäude und Wohnungen mit stabilen öffentlichen UUIDs. Der neue Gerätekatalog verknüpft Innenstationen über einen Fremdschlüssel mit Wohnungen. Diese Anbindung an die bestehenden Standorttabellen ist ein erster Integrationsschritt; die eigenständige v0.2-Standortschicht und eine saubere Migrationsstrategie folgen noch.

Beispiel WEG 13180: vier Häuser und 24 Wohnungen. Hausnummern und Wohnungsnetze werden nicht im Programmcode fest vorgegeben. Türstationen können jetzt ausdrücklich einem Gebäude ohne Wohnung zugeordnet werden; Innenstationen optional zusätzlich der richtigen Wohnung. Siehe [Gebäudezuordnung und Lebenszyklus](v2-device-lifecycle.md).

## Neue MariaDB-Tabellen

- `v2_device_models`: Hersteller, Typ, optionales Firmwareprofil, stabile Modell-ID.
- `v2_device_model_capabilities`: nach Modell dokumentierte Funktionen und Prüfstatus.
- `v2_managed_devices`: Gerätestammdaten, normalisierte eindeutige MAC, Modell und optionale Wohnung.

Hersteller sind **nicht** auf 2N, Fanvil und Yealink beschränkt. Weitere Hersteller und Modelle lassen sich im Katalog ergänzen. Unbekannte Eigenschaften werden nicht automatisch als unterstützt angenommen. Die Kennzeichnungen `documented` und `device_tested` unterscheiden Herstellerangaben von echten Gerätetests.

## Architektur und Sicherheit

Fachmodelle und Speicherzugriff sind durch das Interface `DeviceCatalogRepositoryInterface` getrennt. MariaDB/MySQL ist implementiert. SQLite bleibt eine spätere Option und wird ausdrücklich **noch nicht** als einsatzfähig bezeichnet.

Eine MAC-Adresse identifiziert ein Gerät im Inventar, ersetzt aber niemals dessen individuelle Authentifizierung. Der Katalog stellt deshalb noch keine öffentlich zugänglichen Provisionierungsendpunkte bereit und speichert keine SIP-Zugangsdaten. HTTP/HTTPS-Provisionierung wird erst mit gerätespezifischer Zugriffskontrolle verbunden.

Die neuen Tabellen enthalten keine kontinuierlichen Messwerte. Für Link, PoE, Port und beobachtete Netzwerkdaten bleibt der WEG Network Monitor zuständig.

## Prüfungen und noch offene Arbeit

Unit-Tests prüfen die Modelle. Ein eigener MariaDB-Integrationstest prüft Speichern/Laden, Wohnungszuordnung, Fähigkeitsstatus und doppelte MAC-Adressen. Die CI prüft weiterhin beide PHP-Versionen und Datenbankmigrationen.

Noch offen: eigene v0.2-Standortschicht, Bearbeitung und Gerätewechsel, vollständige Verwaltungs-API, Benutzerrechte im Admin-UI, konkrete 2N-/Fanvil-/Yealink-Provisionierung, Geräteauthentifizierung, SQLite, Direkt-SIP-Praxistests sowie PBX.

Siehe [v0.2-Architektur](v2-foundation.md) und die [ausführliche englische Spezifikation](../v2-device-catalog.md).
