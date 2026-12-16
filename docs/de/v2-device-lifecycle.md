# Open Phonebook v0.2 – Gebäudezuordnung und Gerätelebenszyklus

**Status:** Fachlogik, MariaDB-Speicherung und Tests umgesetzt. Eine neue Admin-Oberfläche und produktive Provisionierung existieren noch nicht.

## Zuordnung

Jedes neu verwaltete Gerät bekommt ein **konkretes aktives Gebäude**. Eine 2N-Türstation kann ohne Wohnungszuordnung zu einem Gebäude gehören. Eine Fanvil- oder Yealink-Innenstation kann zusätzlich einer Wohnung zugeordnet werden. Die Wohnung muss tatsächlich im gewählten Gebäude liegen; Standort, Gebäude und Wohnung müssen aktiv sein. Die Referenzanlage WEG 13180 ist nicht fest im Code verankert.

Die neue Migration ergänzt `building_id` und `lifecycle_status` in `v2_managed_devices`. Bereits gespeicherte Wohnungszuordnungen bekommen automatisch ihr übergeordnetes Gebäude zugewiesen.

## Lebenszyklus

| Status | Bedeutung | Erlaubte weitere Schritte |
|---|---|---|
| `registered` | Erfasst, noch nicht freigegeben | Freigeben oder ausmustern |
| `approved` | Administrativ freigegeben | Sperren oder ausmustern |
| `suspended` | Gesperrt | Erneut freigeben oder ausmustern |
| `retired` | Außer Betrieb, Inventarhistorie bleibt | Keine |

Die Übergänge werden fachlich geprüft. Die Datenbank verhindert veraltete gleichzeitige Statusänderungen durch eine Prüfung des bisherigen Zustands.

**Sicherheitsgrenze:** `approved` ist noch **keine** Berechtigung zum Abrufen von Konfigurationen. Ein späterer Provisionierungsdienst muss den Gerätestatus und individuelle, widerrufbare Zugangsdaten prüfen. Ebenso bewirkt `suspended` heute noch keine Sperre einer existierenden Provisionierung, weil der v0.2-Provisionierungsdienst noch gar nicht implementiert ist.

Das bestehende Feld `is_active` bleibt aus Kompatibilitätsgründen erhalten und darf nicht als Berechtigungsprüfung missverstanden werden.

## Test- und Betriebsregeln

Automatisierte Tests prüfen falsche Gebäude-/Wohnungskombinationen, Hersteller/Modell-Zuordnung und Statusübergänge. Ein MariaDB-Smoke-Test überprüft die echte Speicherung. Die Migration ist zusätzlich und MySQL/MariaDB-spezifisch; vorher ist eine Sicherung erforderlich. Keine Änderungen am produktiven Pi 4 oder am WEG Network Monitor.

**Offen:** Gerätebearbeitung, Umzug und Austausch, Admin-Rollen und Audit, Geräte-Credentials, Provisionierungsserver, reale 2N-/Fanvil-/Yealink-Tests, SQLite und PBX.

Siehe [Gerätekatalog](v2-device-catalog.md) und [v0.2-Architektur](v2-foundation.md).
