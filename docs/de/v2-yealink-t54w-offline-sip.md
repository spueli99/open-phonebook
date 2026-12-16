# Yealink SIP-T54W – SIP-Konfigurationsentwurf aus gespeicherten Rufzielen

**Stand: echter CFG-Dateientwurf, aber nur zur Offline-Prüfung. Noch nicht mit einem Telefon getestet oder für automatische Auslieferung freigegeben.**

Die neue Klasse `YealinkT54wDirectSipLabRenderer` erzeugt aus dem freigegebenen Wohnungs-/Geräte-Rufplan eine Yealink-CFG-Datei mit den SIP-Zielen auf den Kurzwahltasten. Verwendet werden die dokumentierten Parameter `linekey.X.type = 13` (Kurzwahl), `linekey.X.value` (Ziel) und `linekey.X.label` (Beschriftung). Die Datei enthält keine Passwörter und erfindet keine SIP-Server- oder PBX-Konfiguration. Der bestehende Testadapter für die Namensanzeige bleibt unverändert; **der neue Generator hängt bewusst noch nicht am Geräteabruf**.

Herstellergrundlagen:
- [Yealink SIP-T54W-Datenblatt](https://support.yealink.com/docs/sip-t54w/yealink-sip-t54w-datasheet/58992982bf3248b19951ea1d9afa053c) (Direktruf ohne SIP-Proxy, HTTP/HTTPS-Provisionierung).
- [Yealink DSS-Tastenparameter](https://support.yealink.com/docs/sip-t48u/dss-keys/bbd1a6af0da548589f6f0992e62ca996) (Kurzwahlcode 13, Zieladresse und Tastenbereiche).
- [Yealink Auto-Provisioning-Anleitung](https://support.yealink.com/docs/sip-t74w/yealink-sip-ip-phones-auto-provisioning-guide-v1-5-pdf/70c0dfb291944f078a7cab8673513104) (MAC-basierte CFG-Dateien).

Der herstellerseitig beschriebene Parameteraufbau beweist **noch nicht**, dass die Kurzwahl mit vollständiger SIP-URI ohne registriertes Konto funktioniert. Insbesondere das Klingeln eingehender Direkt-IP-Anrufe, der fehlende SIP-Server und die Firmware müssen am T54W getestet werden.

Lokaler Test mit vorhandenem MariaDB-Inventar:

```bash
php bin/v2-yealink-cfg-preview.php --mariadb GERAETE_UUID > /root/t54w-lab.cfg
```

Alternativ kann der Generator die neue, bereits angelegte isolierte SQLite-v0.2-Datenbank lesen:

```bash
php bin/v2-yealink-cfg-preview.php --sqlite /srv/private/preview.sqlite:GERAETE_UUID > /root/t54w-lab.cfg
```

Die Geräte-ID muss eine echte UUID v4 sein. Das Gerät muss aktiv/freigegeben und korrekt einer Wohnung zugeordnet sein. Das Firmwareprofil und die Fähigkeiten `direct_sip` sowie bei mehreren Zielen `multiple_call_targets` müssen als `device_tested` hinterlegt sein. Ausgaben enthalten interne SIP-Adressen und dürfen nicht ungeschützt abgelegt werden.

**Nächster Hardware-Schritt:** Sanitisierten T54W-Export mit der erzeugten CFG vergleichen, dann automatische Konfigurationsannahme, ein-/ausgehende Direktrufe und Recovery auf echter Hardware prüfen. Erst danach die Dateiauslieferung an den authentifizierten Geräte-Endpunkt anschließen. Raspberry Pi, Netz und echte Geräte bleiben unverändert.
