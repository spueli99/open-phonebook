# Yealink SIP-T54W – vorhandenes Testtelefon

Das Yealink SIP-T54W ist bereits vorhanden. Daher kann die erste **reale Hardwareprüfung ohne ein neues Gerät zu beschaffen** beginnen. In der eigenständigen WEG-App erscheint unter /admin/ der neue Bereich **Yealink SIP-T54W – vorhandenes Testtelefon**. Er zeigt registrierte MAC, Wohnung, Firmware, Bereitschaft des Direkt-SIP-Rufplans, WEG-weite Freigabe und vorhandene Gerätezugänge.

## Herstellernachweise

Yealink dokumentiert direkte IP-Anrufe ohne SIP-Proxy/PBX, Autoprovisioning über HTTP/HTTPS und getrennte gemeinsame und MAC-spezifische CFG-Dateien.

- <https://support.yealink.com/docs/sip-t54w/yealink-sip-t54w-datasheet/58992982bf3248b19951ea1d9afa053c>
- <https://support.yealink.com/de-de/docs/sip-t54w/konfigurationsdateien-verwalten/17998213bf404fffbc85b0b18e752bfa>
- <https://support.yealink.com/docs/sip-t54w/trigger-the-ip-phone-to-perform-auto-provisioning/df8e31b6e14b49bc9be5d1d3d6d75c>

Die Common-CFG des T54W heißt **y000000000096.cfg**, das individuelle Profil normalerweise **<MAC>.cfg** (MAC ohne Trenner). Die gemeinsame CFG enthält typischerweise Modelleinstellungen. **Der derzeit geschützte /provision/-Endpunkt beantwortet nur passende MAC-Dateinamen mit individueller Authentifizierung; die gemeinsame Datei wird bewusst nicht angeboten.** Ein voller Geräteablauf muss zunächst mit echter Hardware und dem HTTP-Request-Protokoll überprüft werden.

## Bench-Test am vorhandenen T54W

1. **Keine vorhandene produktive Telefonkonfiguration verändern.** Zuerst IP-Adresse, MAC, Firmware und aktuellen Betriebszustand am Telefon ablesen, ohne Passwörter zu teilen.
2. Telefon-Weboberfläche nur über das vertraute LAN/VPN öffnen. Nach Administrator-Anmeldung die Funktion **Settings → Configuration → Export CFG** suchen (abhängig von Firmware leicht anders bezeichnet). Die aktuelle Konfiguration lokal sichern, nicht in GitHub/Chat hochladen; sie kann SIP- und Adminzugangsdaten enthalten.
3. Isoliert eine Testfunktion ändern (beispielsweise ein freier DSS-/Kurzwahlknopf), dann nochmals eine CFG exportieren. Ursprungszustand dokumentieren und gegebenenfalls zurücksetzen.
4. Nur **lokal** die beiden **textbasierten** CFG-Dateien vergleichen:

       php bin/weg-yealink-t54w-export-diff.php vor.cfg nach.cfg

   Das Programm meldet ausschließlich Parametername und Änderungsart, **keine Werte**. Unbekannte Formate/Mehrfachschlüssel und unzulässige Eingaben werden abgewiesen.
5. Mit einem isolierten Labortelefon und einem geeigneten SIP-Ziel einen **direkten IP-Anruf ohne PBX** auslösen und dokumentieren. Eine 2N-Türstation ist für den ersten Test der reinen Direkt-IP-Funktion nicht zwingend erforderlich; Video/DTMF/Türöffnung müssen später mit der echten 2N getrennt getestet werden.
6. Erst danach testen, ob das Telefon die individuelle MAC-CFG mit der verfügbaren Authentifizierung abruft. Die App hat einen **Anzeigenamen-Laboradapter**, aber noch **keine für echte Direkt-SIP-Nutzung freigegebene Konfiguration**. HTTP nur in einem isolierten Labor-VLAN mit separaten Testzugängen und bewusster Freigabe; standardmäßig bleiben Provisioning und HTTP ausgeschaltet.

Der bereits vorhandene Offline-Entwurf für T54W-DSS-Direkt-SIP-Kurzwahl ist **keine geprüfte Produktiv-Konfiguration**. Firmware- und Modellfreigabe erfolgt zentral erst nach dem tatsächlichen Gerätetest. Keine zusätzliche Freigabe je Haus oder Wohnung.
