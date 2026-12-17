# Yealink SIP-T54W – Bewertung eines privaten MAC-all.cfg-Exports

**Stand: 16.12.2026 · Technische Bestandsaufnahme, kein freigegebenes Herstellerprofil**

## Eingang und Vertraulichkeit

Ein privater `<MAC>-all.cfg`-Export wurde lokal ausgewertet. Das private Original enthält potenziell sensible SIP-Benutzernamen/-Server, Netzwerk-/WLAN-Werte, Aktions-URLs und Kontaktdaten und wird **nicht** in das Repository oder das Standalone-Paket aufgenommen. Keine Werte und kein konkreter Geräte-MAC werden hier reproduziert.

Der Export beginnt mit `#!version:1.0.0.1`, besteht aus 224 Zeilen und enthält 207 aktive `key = value`-Einträge. Laut exportiertem Dateikommentar sind mehrere SIP- und WLAN-Passwörter ausdrücklich **nicht enthalten**. Die Datei weist keine allein aus der Versionszeile belegbare Firmwareversion nach.

## Erfasste Parametergruppen (nur Schlüsselnamen, keine Werte)

- `account.1` bis `account.10`: SIP-Identität, Anzeige, Primär-/Sekundärserver, Proxy, Codecs, NAT und Kontoschalter. Die zehn `account.*.enable`-Einträge sind in diesem Export gesetzt; diese Bestandswerte dürfen **nicht** als WEG-Vorlage übernommen werden.
- `action_url.*`: Rufereignisse und Hook-Callbacks. Altadressen auf keinen Fall automatisch übernehmen.
- `static.network.vlan.*`: Netzwerk- und VLAN-Vorgaben. WEG-VLANs müssen standortbezogen überprüft werden; keine alten VLAN-IDs kopieren.
- `static.wifi.1.*`: WLAN-SSID und Sicherheitsoptionen; keine Übernahme aus der privaten Bestandsanlage.
- `features.remote_phonebook.*`, `expansion_module.*`, `local_time.*`, `lang.*`, `voice.*`: Komfortfunktionen, Zeitzone, Sprache, Erweiterungstasten.

## Umsetzung für WEG Intercom Manager

1. **Kein vollständiger Import von `MAC-all.cfg` in ein WEG-Profil.** Der exportierte Zustand ist keine sichere Minimal-Vorlage, weil er viele Bestandskonten und potenziell private Infrastruktur enthält.
2. Es bleibt bei **einem bekannten, vorab durch die Administration angelegten Gerät** mit MAC, Modell und Haus-/Wohnungszuordnung. Unbekannte MACs dürfen sich nicht automatisch registrieren.
3. Der T54W lädt gemäß Herstellerdokumentation normalerweise eine **MAC-orientierte `<MAC>.cfg`**, nicht die manuell exportierte `<MAC>-all.cfg`. Für SIP-T54W ist die optionale Modell-Common-Datei `y000000000096.cfg`. Der bestehende `VendorProvisioningFilenameResolver` erwartet bereits `<MAC>.cfg`; daran ist nichts zu ändern.
4. Eine **kleine, eigens erstellte** MAC-Konfiguration mit den notwendigen Parametern verwenden. Aktuell beherrscht der geräte-seitige `YealinkT54wProvisioningAdapter` ausschließlich die Anzeige-Bezeichnung. Offline-Experimente mit Direct-IP-Wahltasten sind noch keine hardwaregeprüften Freigaben.
5. Für die spätere WEG-Vorlage nur Parameter übernehmen, deren Funktion am konkreten SIP-T54W und Firmwarestand tatsächlich getestet wurde: Provisionierungsabruf und Authentifizierung, direkte SIP-IP-Ziele ohne PBX, Wahl-/Klingeltasten und ggf. VLAN-/Netzwerkverhalten.
6. Den vorhandenen `YealinkT54wCfgExportDiff` für **redigierte Vorher-/Nachher-Exporte** verwenden; er gibt nur Parameternamen mit Änderungsart aus und keine Konfigurationswerte.
7. Nicht versehentlich den privaten SIP-Provider oder die vorhandenen SIP-Zugangsdaten auf die WEG-Geräte übernehmen. Test zunächst isoliert, bevor ein Gerät einen echten Türöffner steuern kann.

## 2N-Interoperabilitätsanleitung für Yealink T58W (offizielle Quelle)

Quelle: https://wiki.2n.com/hip/inte/latest/en/2-phones/yealink-t58w (geprüft 16.12.2026).

Die offizielle 2N-Anleitung zeigt ein **PBX-loses SIP-Direct-Call-Szenario** zwischen 2N IP Intercom und **Yealink T58W**. In der 2N-Geräteverwaltung kann ein Nutzer ein SIP-Ziel direkt anhand der Ziel-IP erhalten, beispielsweise `sip:10.30.8.20` für eine Wohnungsstation in unserem Testnetz. Die Anleitung beschreibt außerdem T58W-spezifische Video-Preview-, DoorPhone- und Switch-Control-Einstellungen. Ihre Kompatibilitätsmatrix gilt nur für die dort aufgeführten **T58-Firmwareversionen** und 2N-Firmwareversionen.

**Nicht auf das SIP-T54W übertragen:** Die von 2N bestätigte T58W-Videovorschau, DoorPhone-Ansicht und Kameraüberwachung gelten nicht als T54W-Features. Der T54W ist ein Audio-SIP-Telefon; seine direkte SIP-Anrufannahme und DTMF-Türöffnung sind am vorhandenen Gerät mit der 2N IP Verso 2.0 gesondert zu prüfen. Das Yealink T54W Intercom-Menü ist kein Nachweis für eine T58W-artige Videovorschau.

**Sicherheit:** Die Anleitung schlägt für T58W-Kameramonitoring teils einen anonymen unverschlüsselten HTTP-Kamerazugang vor. Diese Einstellung darf **nicht** automatisch aus dem Beispiel in das WEG-Profil übernommen werden. Kamera und Türöffner nur nach eigener Zugriffskontrollprüfung und ggf. VLAN-/Firewall-Freigabe konfigurieren.

**Implementierungsfolge für WEG Intercom Manager:** Für die Türstation die zuvor gespeicherten direkten SIP-Rufziele je WE als Datenbasis verwenden. Hersteller-Exporte und reale Gerätetests bestimmen die tatsächlichen 2N-Konfigurationsschlüssel. Für den T54W zunächst die minimale reine Audio-SIP-Konfiguration testen, statt T58W-Video-/DoorPhone-Parameter in den T54W-Renderer einzubauen. Es ist keine zusätzliche PBX erforderlich, solange die Geräte Direct-IP-SIP in unserem gerouteten Netz erfolgreich unterstützen.

## Bestätigter Testgeräte-Stand (16.12.2026)

Das Yealink-Webinterface des vorhandenen SIP-T54W zeigt:

- **Firmware:** `96.87.0.20`
- **Hardware:** `96.0.33.0.2.1.2`
- **Gerätezertifikat:** ab Werk installiert.

Yealink führt diesen Firmwarestand offiziell für SIP-T54W/T53/T57W (Release 25.02.2026). Yealink warnt bei diesem V87-Release ausdrücklich vor einem Downgrade auf ältere Versionen als V87. Daher **keinen Firmware-Downgrade** als Testabkürzung einplanen.

Quellen: https://support.yealink.com/docs/sip-t54w/t53w-t53-t54w-t57w-96-87-0-20-firmware-release-note/8e3fac67467d487ba8bac7cbf47cd511 und https://support.yealink.com/docs/sip-t54w/get-started/3632e410450b40c2b76d1aa296c9472e .

Das Webinterface zeigt außerdem die Sicherheitswarnung, dass der Benutzer `user` noch das Standardpasswort verwendet. Dieses muss am Telefon geändert werden, bevor das Gerät in den produktiven WEG-Zugang gelangt. **Keine Kennwörter dokumentieren**.

Die Provisionierung soll in dieser Firmware mit einem Boot-Datei-Abruf und anschließenden referenzierten CFG-Dateien geprüft werden; der tatsächlich beobachtete Netzwerkabruf muss die bisherige Serverannahme zum MAC-Dateinamen bestätigen. Ein erfolgreicher Dateidownload allein beweist weder SIP-Direktruf noch DTMF-Türöffnung.

## Aktueller Ablauf für einen zuvor angelegten T54W (Labor)

Die Geräteverwaltung erzeugt einen **Testzugang für genau ein ausgewähltes, bereits genehmigtes T54W** mit dem im Webinterface bestätigten Firmwareprofil `96.87.0.20`. Ein vorhandenes Gerätepasswort wird nicht überschrieben; ein zweiter Versuch wird abgewiesen. Mit dem Zugang wird bei Bedarf ein minimales Konfigurationsprofil veröffentlicht, das ausschließlich den geprüften Anzeigenamen (`account.1.label` und `account.1.display_name`) enthält. Ein Name mit ungeeigneten Zeichen wird abgewiesen, nicht stillschweigend geändert.

Der Server stellt eine gerätebezogene `<mac>.cfg` erst bereit, wenn **alle** Bedingungen erfüllt sind: vorab angelegtes Gerät, korrekte Gerätekennung samt Passwort, aktiver genehmigter Gerätestatus, global freigegebenes Modell und für den Transport tatsächlich bestätigte Provisionierungsfunktion, vorhandenes Profil und passender Renderer. Es gibt **keinen zusätzlichen globalen Yealink-Laborschalter**; die Freigabe und Hardwaretests erfolgen am bekannten Modell und Gerät. Unbekannte MAC-Adressen dürfen sich nie selbst registrieren.

**Keine vollständige SIP-Konfiguration:** Der initiale T54W-Testzugang übernimmt weder alte SIP-Konten, WLAN-Einstellungen, private Zugangsdaten noch eine Türöffnerfunktion. Die neue hausgebundene Yealink-Konfiguration erzeugt bei bekanntem und freigegebenem T54W zwei dokumentierte DSS-Tasten aus dem verschlüsselten Haus-Türprofil, jedoch **nur nach bestätigten Hardwaretests für Direct SIP und Türöffnung**. Der alte Offline-Speed-Dial-Renderer bleibt ein separat gekennzeichnetes Laborwerkzeug. Eine direkte Tür-SIP-Adresse ist getrennt von den SIP-Rufzielen **zur Wohnung** festzulegen, damit kein falsch gerichteter Direktwahl-Eintrag entsteht. Erst ein echter Test am T54W kann weitere Parameter rechtfertigen.

## Türöffnung zur 2N IP Verso 2.0 – offizielle Herstellerdokumentation

Die Türöffnung wird von der **2N IP Verso 2.0** gesteuert, nicht vom Open-Phonebook-Server: `Hardware → Schalter → Schalter 1 → Aktivierungscodes` legt den DTMF-Aktivierungscode, dessen Erreichbarkeit und optional ein Zeitprofil fest. Den korrekten physischen Ausgang, die Einschaltzeit und die sichere Relaisverdrahtung am Testgerät prüfen. 2N empfiehlt mindestens vier Stellen für Aktivierungscodes. Der Code ist ein **Türgeheimnis**, niemals ein allgemeiner statischer Herstellerparameter.

Das **Yealink SIP-T54W** unterstützt DTMF als In-Band, RTP/RFC 2833 und SIP INFO sowie Direct-IP-SIP ohne PBX. Für den ersten Gegensprech-/Türöffnungstest beide Gesprächspartner auf **RTP/RFC 2833** abstimmen; falls inkompatibel, SIP INFO gezielt testen. Beim bestehenden Firmwareprofil `96.87.0.20` die tatsächlich wirksame DTMF-Methode und den Tastatur-Code am Telefon anhand eines Gesprächs mit der Test-2N verifizieren. Zunächst **manuelle Tastenfolge im laufenden Gespräch**, nicht automatisch beim Klingeln und nicht als öffentliches HTTP-Kommando.

Die 2N-Interoperabilitätsanleitung für **Yealink T58W** beschreibt eine komfortable `Open Door`-Funktion mit hinterlegtem Code unter `Features → DoorPhone`. Das ist **kein Beleg**, dass das T54W dieselbe T58W-Benutzeroberfläche/Tastenfunktion bietet. Ein T54W-spezifischer Türöffner-Softkey wird erst nach realem Geräte-/Firmwaretest umgesetzt. Der mit 2N konfigurierbare Türcode wird **nicht** aus einem privaten Yealink-`all.cfg` übernommen und nicht in der allgemeinen Modellvorlage hinterlegt. Bei mehreren Häusern: Code pro Haus getrennt, Zugriffe auf berechtigte Geräte begrenzen.

Herstellerquellen:

- https://wiki.2n.com/hip/conf/latest/de/5-konfigurace-interkomu/5-5-hardware/5-5-1-spinace
- https://wiki.2n.com/hip/conf/latest/en/5-konfigurace-interkomu/5-3-volani/5-3-4-sip
- https://wiki.2n.com/hip/inte/latest/en/2-phones/yealink-t58w
- https://support.yealink.com/docs/sip-t54w/dtmf/1b5689f73dba4aa48cb4177e351f8ea1

## Vorbereitete WE20-/Haus-13-Konfiguration (isolierter Laborversuch)

Für die bestätigte T54W-Firmware **96.87.0.20** gibt es den separaten `YealinkT54wDoorDtmfLabRenderer` und das **nur über die Kommandozeile** aufrufbare Werkzeug `bin/weg-yealink-t54w-door-lab.php`. Beide sind absichtlich **nicht** am HTTP-Provisionierungsendpunkt registriert. Die normale Geräteprovisionierung und die Modellfreigaben bleiben unverändert.

Der Renderer erzeugt ausschließlich:

- Anzeigename (`account.1.label` und `account.1.display_name`).
- DTMF-Verfahren `account.1.dtmf.type = 1` (RTP/RFC 2833).
- **Taste 1**: SIP-Direktwahl der tatsächlichen 2N-Türstation (`linekey.1.type = 13`).
- **Taste 2**: DTMF-Code während des Gesprächs (`linekey.2.type = 11`).

**Kein Beispielcode ist eine echte Tür-PIN, keine Beispiel-IP ist die tatsächliche 2N-Adresse.** Die echte 2N-SIP-Adresse und der tatsächlich für Haus 13 eingerichtete DTMF-Code müssen beim Labortest angegeben werden. Türcode je Haus getrennt; kein Türcode im allgemeinen Herstellerprofil. Es werden weder vorhandene SIP-Anmeldungen noch private WLAN- oder SIP-Passwörter kopiert. Ein Passwort darf niemals als Kommandozeilenargument oder im Git-Repository stehen.

Beispiel für einen lokalen Laborlauf (noch **nicht** auf dem Produktivtelefon anwenden):

```bash
umask 077
read -rs -p '2N-Testcode: ' CODE
printf '\n'
printf '%s' "$CODE" > /root/weg-h13-door-test-code
unset CODE
chmod 600 /root/weg-h13-door-test-code

cd /opt/weg-intercom-manager
php bin/weg-yealink-t54w-door-lab.php \
  AA:BB:CC:DD:EE:FF 96.87.0.20 \
  sip:door@10.30.30.13 \
  /root/weg-h13-door-test-code /root/weg-t54w-h13-lab.cfg
```

Die MAC und der SIP-Host im Beispiel sind Platzhalter. Das Ausgabefile wird nur neu erstellt (`0600`) und muss zusammen mit der Code-Datei **außerhalb des Webroots** liegen. Ein kurzer DTMF-Code darf nicht über einen einfachen SHA-256-Digest für Dritte erratbar werden; der Revisionsbezeichner ist deshalb zufällig.

**Abnahmeschritte:** Erst das Labor-CFG mit der tatsächlichen Geräte-Firmware auf Funktionsfähigkeit prüfen, dann Direkt-IP-Anruf, RFC2833-Signalisierung, Tastenzuordnung und tatsächlichen Relaisimpuls kontrollieren. Danach erst über ein eigenes, zugriffsgeschütztes Haus-Geheimnis- und Geräteprofilmodell in die automatische Auslieferung integrieren. Ein funktionierendes Beispiel für T58W ist kein Hardwaretest für T54W.

## Hausgebundene CFG-Erzeugung (WE20 / Haus 13)

Ist die **2N IP Verso 2.0** als Hausgerät registriert, kann der Administrator bei Haus 13 einmalig dessen SIP-Adresse sowie den DTMF-Türcode hinterlegen. Der DTMF-Code wird **AES-256-GCM-verschlüsselt** in der SQLite-/MariaDB-Datenbank gespeichert und nicht auf der Admin-Seite zurück angezeigt. Der Schlüssel gehört zum lokalen Systemexport.

Nach Freigabe des T54W-Modells für den zutreffenden Firmwarestand `96.87.0.20` wird beim Anlegen von WE20-T54W das individuelle Minimalprofil samt Geräte-Basic-Zugang automatisch erzeugt. Beim authentifizierten Konfigurationsabruf liest der `YealinkT54wBuildingAdapter` die tatsächliche Gebäudezuordnung. Erst wenn die **Direct-SIP- und Door-Unlock-Hardwaretests** dokumentiert sind, ergänzt er die Tasten:

```ini
linekey.1.type = 13
linekey.1.value = sip:door@10.30.30.13
linekey.1.label = Haustür
linekey.2.type = 11
linekey.2.value = <geheimer Haus-13-DTMF-Code>
linekey.2.label = Tür öffnen
```

Der SIP-Wert ist ein **Beispiel**, keine bereits vergebene produktive Geräteadresse. Ein anderes Gebäude hat eigene Türdaten. Die vollständige SIP-Konto-/Klingelkonfiguration und das tatsächlich funktionierende Bootstrap-Verhalten sind weiterhin geräteseitig zu prüfen. Die erstmalige Übergabe der Provisionierungsserver-Adresse und der eindeutigen Zugangsdaten benötigt einen sicheren Bootstrap am Telefon beziehungsweise eine bewusst eingerichtete DHCP-Lösung; allein aus einer im Server gespeicherten MAC-Adresse kann ein Telefon diese nicht erfahren.

## Noch zur technischen Abnahme erforderlich

- Firmwarestand **96.87.0.20** und Hardwarestand **96.0.33.0.2.1.2** sind anhand des Geräte-Webinterfaces bestätigt.
- Separater, redigierter Nachher-Export, nachdem **ein isolierter Testparameter** am T54W geändert wurde. Damit lässt sich der Herstellerparameter zuverlässig bestimmen, ohne einen kompletten Privatbestand zu übernehmen.
- Kleiner gerätebezogener Funktionstest: `<MAC>.cfg`-Abruf (HTTP im isolierten WEG-Labor), SIP-Direktwahl an eine Test-Gegenstelle und Klingelverhalten. Kein Vollzugriff auf private SIP-Konten.

**Keine Freigabe zur produktiven Provisionierung durch diesen Export allein.**
