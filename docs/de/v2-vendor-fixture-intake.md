# v0.2 – Sichere Prüfung von Hersteller-Konfigurationsdateien

Diese Erweiterung enthält ein **lokales Prüfwerkzeug** für spätere Provisioning-Generatoren der 2N IP Verso 2.0 sowie Fanvil i56A, i506W und i501. **Noch keine** produktiv geeigneten 2N-/Fanvil-Konfigurationen. Der HTTP-Geräteabruf bleibt für diese Geräte gesperrt.

Für jedes Modell wird ein echter, firmwarepassender Konfigurationsexport benötigt. Die Originaldatei muss außerhalb des öffentlichen Webverzeichnisses und des Repositories geschützt aufbewahrt werden. Vor dem Einsatz als Testvorlage müssen Passwörter, Kontaktdaten und andere sensible Informationen entfernt und die freigegebenen Felder am Gerät geprüft werden.

Beispiel für die Offline-Prüfung:

```bash
php bin/v2-inspect-vendor-fixture.php '2N' 'IP Verso 2.0' 'Firmwareversion' /geschuetzt/verso2.xml
php bin/v2-inspect-vendor-fixture.php 'Fanvil' 'i56A' 'Firmwareversion' /geschuetzt/fanvil.cfg
```

Das Werkzeug zeigt nur Modell, übergebene Firmwarebezeichnung, SHA-256, Dateigröße und Ergebnis an. Es sperrt u. a. DTD/XML-Entities, ungültiges XML, typische Kennwortschlüssel und unzulässige Dateiinhalte. **Ein erfolgreiches Prüfergebnis garantiert nicht**, dass alle Geheimnisse entfernt wurden oder die Datei vom realen Gerät akzeptiert wird.

Der vorhandene Yealink SIP-T54W-Generator erzeugt weiterhin ausschließlich die erprobungsbedürftigen Namensparameter. Jetzt wird zusätzlich die Geräteidentität gegen die Provisionierungsanfrage geprüft und jede nicht freigegebene Einstellung zurückgewiesen. Keine SIP-Kontendaten, Rufgruppen, Türöffnung oder Video-Konfiguration.

Quellen: [2N Auto Provisioning](https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-6-system/5-6-6-aktualizace), [Fanvil i56A](https://www.fanvil.com/Uploads/Temp/download/20201113/5fae1b7deafec.pdf), [Yealink T54W](https://support.yealink.com/docs/sip-t54w/manage-configuration-files/17998213bf404fffbc85b0b18e752bfa).

Keine Änderungen an Raspberry Pi, nginx, ALL-INKL, Routern oder Endgeräten.
