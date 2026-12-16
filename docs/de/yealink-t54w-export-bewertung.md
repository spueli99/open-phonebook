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

## Noch zur technischen Abnahme erforderlich

- Exakter Firmwarestand aus dem T54W-Webinterface bzw. den Geräteinformationen.
- Separater, redigierter Nachher-Export, nachdem **ein isolierter Testparameter** am T54W geändert wurde. Damit lässt sich der Herstellerparameter zuverlässig bestimmen, ohne einen kompletten Privatbestand zu übernehmen.
- Kleiner gerätebezogener Funktionstest: `<MAC>.cfg`-Abruf (HTTP im isolierten WEG-Labor), SIP-Direktwahl an eine Test-Gegenstelle und Klingelverhalten. Kein Vollzugriff auf private SIP-Konten.

**Keine Freigabe zur produktiven Provisionierung durch diesen Export allein.**
