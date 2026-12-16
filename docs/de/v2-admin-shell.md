# Open Phonebook v0.2 – Neue Administratoroberfläche

**Stand: Entwicklungs-Pilot, noch keine produktiv installierbare v0.2-Anwendung.** Eine eigenständige responsive AppShell mit echten MariaDB-Inventardaten ist implementiert. Die bisherige v0.1-Weboberfläche wird dafür nicht wiederverwendet.

## Funktionsumfang

- **Übersicht:** Anzahl der Standorte, Gebäude, Wohnungen und Geräte.
- **Standorte:** Standort → Gebäude → Wohnung als echte Datenstruktur, nicht fest auf die vier WEG-Häuser begrenzt.
- **Geräte:** Hersteller, Modell, MAC-Adresse, Gebäude/Wohnung und Freigabestatus auf einen Blick.
- **Geräte erfassen:** vorhandenes Modell auswählen, Gebäude zuordnen und optional Wohnung wählen. Die Geschäftslogik verhindert unzulässige Kombinationen und doppelte MAC-Adressen.
- **Modelle ergänzen:** beliebiger Hersteller, Typ und optionales Firmwareprofil, ohne den Programmcode zu ändern.
- **Geräte freigeben/sperren:** Änderungen nur nach Login und mit CSRF-Schutz. Außerbetriebnahme ist im Pilot wegen ihrer Endgültigkeit nicht als Schaltfläche verfügbar.
- **Provisionierung und Telefonie:** Menüpunkte als vorbereitete Module, noch keine vollständige Direkt-SIP-Einrichtung.

Die Übersicht enthält keine fingierten Netzwerkzustände. Für PoE, Link, Port und tatsächliche Erreichbarkeit bleibt der WEG Network Monitor zuständig.

## Sicherheit und Aktivierung

Die Oberfläche ist unter `/v2/admin/` vorgesehen, aber **standardmäßig deaktiviert**. Sie ist nur für das Appliance-Profil und angemeldete Systemadministratoren mit entsprechender Berechtigung erreichbar. Sie verlangt **HTTPS**, damit Administrator-Sitzungen und Änderungen nicht unverschlüsselt im Netzwerk übertragen werden.

Eine Freigabe erfordert einen **privaten** Eintrag in der vorhandenen `config/local.php`:

```php
'v2' => [
    'admin_enabled' => true,
],
```

Nur als Ausschnitt zur bestehenden PHP-Konfiguration hinzufügen, nicht die komplette Datei ersetzen. Der Geräteabruf bleibt mit `provisioning.enabled = false` separat abgeschaltet. Für eine erste HTTP-Gerätetestphase kann stattdessen die schon vorhandene lokale, root-geschützte SSH-Verwaltung verwendet werden, ohne eine HTTP-Admin-Anmeldung einzurichten.

**Nicht auf dem produktiven Raspberry Pi 4 aktivieren**, bevor nginx, Rechte, Sicherung und Wiederherstellung sowie Netzwerkzugriff geprüft wurden. ALL-INKL und WEG Network Monitor werden durch diesen Entwicklungsstand nicht verändert.

## Codequalität, Tests und Dokumentation

Das Dashboard ist eine neue v0.2-Komponente mit eigenem CSS und einer separaten MariaDB-Abfrageschicht. Der Anwendungsbereich nutzt für Änderungen weiterhin die validierten Geräte- und Standortdienste. Alle angezeigten Daten werden gegen HTML-Injektionen geschützt. Neue Tests prüfen die Darstellung, den Umgang mit problematischen Namen und die echten MariaDB-Zuordnungen.

Der eigenständige Bereich [SIP-Rufziele](v2-unit-call-target-admin.md) erlaubt jetzt die HTTPS-geschützte Bearbeitung der Rufziele je Wohnung mit Audit-Protokoll. Dies ist weiterhin ein Entwicklungspilot ohne Gerätekonfiguration.

### Was noch fehlt

Vollständige eigenständige v0.2-Authentifizierung und Benutzerverwaltung, Gerätebearbeitung und -ersatz, Rufziele und Profilvererbung, Hersteller-Konfigurationsgeneratoren für den Produktiveinsatz, umfassendes Audit und ein fertiger DietPi-Installer.

Siehe [v0.2-Architektur](v2-foundation.md) und [Gerätelebenszyklus](v2-device-lifecycle.md). Die englische technische Detaildokumentation liegt unter [v2-admin-shell.md](../v2-admin-shell.md).
