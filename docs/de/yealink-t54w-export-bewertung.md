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

## Umsetzung für Open Phonebook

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

**Implementierungsfolge für Open Phonebook:** Für die Türstation die zuvor gespeicherten direkten SIP-Rufziele je WE als Datenbasis verwenden. Hersteller-Exporte und reale Gerätetests bestimmen die tatsächlichen 2N-Konfigurationsschlüssel. Für den T54W zunächst die minimale reine Audio-SIP-Konfiguration testen, statt T58W-Video-/DoorPhone-Parameter in den T54W-Renderer einzubauen. Es ist keine zusätzliche PBX erforderlich, solange die Geräte Direct-IP-SIP in unserem gerouteten Netz erfolgreich unterstützen.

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

Der Server stellt eine gerätebezogene `<mac>.cfg` erst bereit, wenn **alle** Bedingungen erfüllt sind: vorab angelegtes Gerät, korrekte Gerätekennung samt Passwort, aktiver genehmigter Gerätestatus, global freigegebenes Modell und für den Transport tatsächlich bestätigte Provisionierungsfunktion, vorhandenes Profil und passender Renderer. Die eingeschränkte Yealink-Auslieferung erfordert zusätzlich die ausdrückliche **Yealink-Laboradapter-Freigabe** in der privaten Konfiguration. Unbekannte MAC-Adressen dürfen sich nie selbst registrieren.

**Keine vollständige SIP-Konfiguration:** Der initiale T54W-Testzugang übernimmt weder alte SIP-Konten, WLAN-Einstellungen, private Zugangsdaten noch eine Türöffnerfunktion. Der bestehende Offline-Speed-Dial-Renderer ist nicht mit der produktiven Auslieferung verbunden. Eine direkte Tür-SIP-Adresse ist getrennt von den SIP-Rufzielen **zur Wohnung** festzulegen, damit kein falsch gerichteter Direktwahl-Eintrag entsteht. Erst ein echter Test am T54W kann weitere Parameter rechtfertigen.

## Noch zur technischen Abnahme erforderlich

- Firmwarestand **96.87.0.20** und Hardwarestand **96.0.33.0.2.1.2** sind anhand des Geräte-Webinterfaces bestätigt.
- Separater, redigierter Nachher-Export, nachdem **ein isolierter Testparameter** am T54W geändert wurde. Damit lässt sich der Herstellerparameter zuverlässig bestimmen, ohne einen kompletten Privatbestand zu übernehmen.
- Kleiner gerätebezogener Funktionstest: `<MAC>.cfg`-Abruf (HTTP im isolierten WEG-Labor), SIP-Direktwahl an eine Test-Gegenstelle und Klingelverhalten. Kein Vollzugriff auf private SIP-Konten.

**Keine Freigabe zur produktiven Provisionierung durch diesen Export allein.**
