# Fanvil i506W – Vorbereitung für die WEG-Türsprechanlage

Die eigenständige WEG-App besitzt unter **/admin/** einen eigenen Abschnitt **Fanvil i506W – Vorbereitung und Firmwareprüfung**. Die Ansicht zeigt die bereits zentral erfassten i506W mit MAC, Wohnung, Firmwareprofil, SIP-Rufplan, globaler Modellfreigabe und Vorhandensein individueller Gerätezugangsdaten. Die Daten stammen aus der installierten SQLite- oder MariaDB-Datenbank. Es gibt keine zusätzliche hausbezogene Gerätefreigabe.

**Grenze:** Ein vollständig hinterlegter SIP-Rufplan und ein global freigegebenes Firmwareprofil sind **kein Nachweis** für eine auf dem echten i506W funktionierende Herstellerkonfiguration. Der Endpunkt /provision/ gibt derzeit keine herstellerspezifische i506W-Konfiguration aus. Er bleibt für Fanvil weiterhin fail-closed. Die Geräteverwaltung erfindet keine Einstellungen für direkte SIP-Anrufe, Preview18X, DTMF-Türöffnung oder Videokamera.

## Herstellerinformationen

Fanvil beschreibt im i506W-Handbuch unter System → Auto Provision einen Provisioning-Server mit FTP/TFTP/HTTP/HTTPS, optionalem Dateinamen und MAC-bezogenen Konfigurationsdateien. Es gibt auch die Parameter für periodische Updates und Zugangsdaten.

- Offizielles Fanvil-Handbuch: https://www.fanvil.com/service/doc/file/p0/sipsnj/i506w/index.html
- Firmware: https://www.fanvil.com/service/doc/soft/p2/sip%20shineiji/i506w/index.html
- Fanvil Auto Provision: https://fanvil.com/service/help/faq/auto%20provision/index.html
- Fanvil Security Center: https://fanvil.com/service/security/index.html

**Sicherheitswarnung:** Auf der Hersteller-Sicherheitsseite ist für i506/i506W derzeit als Support-Ende der **31.12.2026** angegeben. Vor späterem Produktiveinsatz den Status bei Fanvil bestätigen. Der lokale HTTP-Labormodus ist nicht verschlüsselt, also keinesfalls über ungeschützte Netze benutzen. Admin-Zugriff erfordert weiterhin HTTPS.

## Was bis zur Lieferung vorbereitet ist

1. Wohnung und direkte SIP-Rufziele in /admin/ erfassen.
2. Gerätetyp Fanvil i506W auswählen und bei Erhalt die tatsächliche Firmwareversion ergänzen.
3. MAC in der Wohnung registrieren, eine WEG-weite Freigabe ausschließlich nach **tatsächlichem Gerätetest** erteilen.
4. Gerätezugänge als Sammelvorgang im Admin erzeugen; keine MAC-basierte Authentifizierung ohne Passwort.
5. Herstellerkonfiguration über das i506W-Webinterface **lokal exportieren**, zuerst vor, dann nach Änderung **einer einzelnen** SIP-/Preview-/Türöffnungs-Einstellung. Dabei nach Möglichkeit nicht sämtliche Zugangsdaten verändern.
6. Bei **textbasierten, zeilenweisen CFG-Exporten mit Schlüssel=Wert** lokal vergleichen:

       php bin/weg-fanvil-i506w-export-diff.php basis.cfg geaendert.cfg

   Ausgabe: ausschließlich geänderte Schlüsselnamen und Änderungsart, **keine Werte**, Passwörter oder SIP-Adressen. Unbekannte Binär-, XML- oder verschachtelte Formate werden abgewiesen, nicht geraten. Das Skript arbeitet offline ohne Upload und Gerätzugriff.

## Erster Gerätetest

Mit dem bestellten i506W: Firmware und MAC inventarisieren; Direkt-SIP zu einer Test-2N prüfen; Video vor Rufannahme separat testen; Türöffnung nur unter Aufsicht und mit entsprechend berechtigtem 2N-Relais testen. Dabei SIP-Signalisierung, Codec und DTMF-Übertragung getrennt protokollieren. Erst nach gültigem realem Export eine passende, streng begrenzte CFG-Vorlage und Herstelleradapter erstellen. Eine Herstellerfreigabe gilt danach WEG-weit, ohne jede Wohnung nochmals freizugeben.

**Exporte können Passwörter enthalten:** Die Originale weder nach GitHub noch in öffentliche Tickets oder in Chat einfügen. Sie lokal geschützt aufbewahren und nur bewusst bereinigte Muster als Tests verwenden.
