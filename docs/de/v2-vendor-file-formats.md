# Open Phonebook v0.2 – Herstellerdateien und erster Yealink-Adapter

**Stand:** Dateinamen für 2N IP Verso 2.0, Fanvil i56A/i506W/i501 und Yealink SIP-T54W berücksichtigt. Ein **minimaler, noch nicht am echten Gerät bestätigter Yealink-CFG-Generator** ist implementiert. Er ist standardmäßig deaktiviert. Konfigurationsgeneratoren für 2N und Fanvil fehlen noch.

## Herstellerabhängige Dateinamen

- **2N IP Verso 2.0:** `verso2-00-87-12-aa-00-11.xml`. Wichtig: Das alte Modell IP Verso nutzt `hipve`, die Verso **2.0** dagegen `verso2`.
- **Fanvil i56A/i506W/i501:** nach herstellerüblicher MAC-CFG-Konvention `001565113af8.cfg`. Die tatsächliche Akzeptanz ist **je Modell und Firmware** noch zu prüfen.
- **Yealink SIP-T54W:** `00156574b150.cfg` (kleingeschriebene MAC ohne Trennzeichen).

**Modellumstellung:** Der bisherige SIP-T42U wird nicht mehr vom Laboradapter unterstützt. Beim SIP-T54W heißt die gemeinsame Modelldatei laut [Yealink-Herstellerdokumentation](https://support.yealink.com/de-de/docs/sip-t54w/konfigurationsdateien-verwalten/17998213bf404fffbc85b0b18e752bfa) `y000000000096.cfg`. Diese gemeinsame Datei und eventuelle Boot-Dateien werden **noch nicht** ausgeliefert; derzeit gibt es nur die individuelle MAC-CFG. Bereits angelegte T42U-Geräte werden aus Sicherheitsgründen nicht automatisch auf T54W umgeschrieben.

Die Zuordnung wird gegen die **authentifizierte Geräte-ID und die hinterlegte MAC-Adresse** kontrolliert. So kann nicht allein durch einen anderen Dateinamen die Konfiguration eines Nachbargeräts abgerufen werden.

## Bereits erstellter Yealink-Inhalt

```ini
#!version:1.0.0.1
account.1.label = WE08
account.1.display_name = WE08
```

Dies ist eine tatsächlich dokumentierte Yealink-Syntax, jedoch nur für die Anzeige der SIP-Leitung. **Direkt-SIP, Türöffnung, Video, SIP-Konten und Passwörter werden damit noch nicht eingerichtet.** Zeilenumbrüche und andere unsichere Namen werden abgewiesen. Für einen isolierten Labortest ist zusätzlich die lokale Einstellung `provisioning.allow_yealink_t54w_lab = true` erforderlich. Standardmäßig ist sie `false`.

## Warum 2N und Fanvil noch gesperrt bleiben

2N erwartet ein herstellerspezifisches XML-Backupformat und kann darin Zugangsdaten speichern. Fanvil nutzt je nach Geräteserie besondere CFG-Modulstrukturen beziehungsweise XML-Dateien. Die korrekten Inhalte dürfen wir nicht erraten.

Benötigt werden **bereinigte Exporte oder verbindliche Vorlagen samt Firmwareangabe** eines echten 2N IP Verso 2.0 und der jeweiligen Fanvil-Geräte. Erst dann implementieren wir die sicheren Konfigurationsparameter und testen die Dateien am Gerät.

Zusätzlich fehlen noch gemeinsame Modellkonfigurationen, bei Bedarf Bootdateien, die endgültige nginx-Route für DietPi, geschützte SIP-Secrets und ein produktiv getesteter Rückfallweg. Der bisherige HTTP-Testabruf bleibt bei Auslieferung deaktiviert.

### Herstellerquellen

- [2N – automatische Konfiguration](https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace)
- [Fanvil – Auto Provision Description](https://www.fanvil.com/upload/files/20220908/14236fj0z8.pdf)
- [Yealink – Auto Provisioning Guide](https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa)

Detaillierte Angaben zu Einschränkungen, Sicherheitsgrenzen und Umsetzung: [englische Spezifikation](../v2-vendor-file-formats.md).
