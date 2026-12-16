# 2N IP Verso 2.0 – Vorbereitung ohne Herstellerexport

Diese Funktionen sind Bestandteil der **eigenständigen WEG-Anwendung**. Sie installieren nichts auf echten 2N-Geräten und erzeugen **keine frei erfundene 2N-Konfiguration**.

## Bereits vorbereitet

In der über HTTPS geschützten Verwaltung unter /admin/ erscheint ein read-only Bereich **2N IP Verso 2.0 – Rufplan-Vorbereitung**. Die Anwendung liest die sechs aktiven Wohnungen pro Haus und deren gespeicherte Direkt-SIP-Rufziele aus der installierten SQLite- oder MariaDB-Datenbank. Sie markiert fehlende Ziele, fehlende/doppelte Wohnungscodes oder deaktivierte Häuser/Standorte und zeigt eine Prüfsumme über den Stand des Rufplans.

**Wichtig:** Die angezeigte Reihenfolge der sechs Wohnungen ist nur eine sortierte Liste, **keine Aussage über die reale 2N-Klingeltastenbelegung**. Zieladressen werden nicht automatisch in Hersteller-XML umgesetzt, und die vorhandene fail-closed /provision/-Schnittstelle erhält dadurch keinen 2N-Adapter.

Die offizielle 2N-Dokumentation beschreibt automatische Konfigurationsdateien nach MODEL-common.xml und MODEL-MACADDR.xml; für IP Verso 2.0 ist die Modellkennung verso2 dokumentiert. Die tatsächlich konfigurierte Prefix-/Serverkonfiguration ist beim Hardwaretest zu prüfen:
https://wiki.2n.com/hip/conf/latest/de/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace

## Wenn das Testgerät verfügbar ist

1. Gerät und Firmware dokumentieren. Eine vollständige Original-XML lokal über die 2N-Konfigurationssicherung oder **lesend** über GET /api/config exportieren. Herstellerdoku: https://wiki.2n.com/hip/hapi/latest/en/5-prehled-funkci-http-api/5-3-api-config/5-3-1-api-config
2. **Nur einen Parameter** ändern, z. B. das SIP-Ziel für eine Test-Klingeltaste. Danach erneut exportieren.
3. Beide XML-Dateien **nur lokal** vergleichen:

    php bin/weg-2n-export-diff.php basis.xml geaendert.xml

4. Das Werkzeug gibt ausschließlich geänderte XML-**Feldpfade und Änderungsarten** aus, keine Feldwerte, Passwörter oder SIP-Adressen. Es verweigert DTD/Entities, fremde XML-Wurzeln, übergroße oder ungültige Dateien. Es speichert nichts und sendet nichts zum Türgerät.
5. Die Originalexports **niemals in GitHub/CI, Chats oder öffentliche Tickets laden**: 2N weist darauf hin, dass Konfigurationsbackups Passwörter enthalten können. Originaldateien nach Abschluss des Tests geschützt aufbewahren. Für das Projekt nur bewusst bereinigte, freigegebene Referenzdaten verwenden.

Bis die realen XML-Knoten für SIP, Tastenzuordnung, Kamera und Türöffnung nachgewiesen und am Gerät getestet sind, bleibt die vollständige 2N-Konfigurationsauslieferung **ausgeschaltet**. Ein grüner Rufplan-Status beweist ausschließlich die Vollständigkeit der Datenbankziele.

## Testabfolge

Zunächst Haus 9 oder ein anderes Pilot-Haus mit sechs Wohnungen vollständig im Admin erfassen. Für jede Wohnung mindestens ein SIP-Ziel hinterlegen. Den vollständigen Rufplan prüfen, danach einen echten 2N-Export mit einer einzigen geänderten Klingeltaste vergleichen. Zuordnung, Video und Türöffnung separat prüfen und Firmware erst nach tatsächlichem Test zentral freigeben.
