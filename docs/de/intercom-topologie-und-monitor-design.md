# Open Phonebook – WEG-Monitor-Design und Intercom-Topologie

**Entwicklungsstand: 16.12.2026 · Noch nicht produktiv freigegeben**

## Geltungsbereich

Die eigenständige Open-Phonebook-WEG-Anwendung übernimmt das Erscheinungsbild des WEG Network Monitor v0.3.34 FINAL: dunkle Sidebar (244 px), Navy-/Cyan-Farbtöne, kartenbasierte Übersichten, kompakte Tabellen, Fußzeile, responsive Navigation und umschaltbares Theme. Monitor-Backend, Netzwerk-Messwerte und Betriebsdienste werden nicht kopiert. Die historische Kontaktverwaltung bleibt separat.

Die WEG-Anwendung besitzt außerdem einen an die Monitor-Farbpalette angepassten Login-Bildschirm. Die Anmeldung bleibt HTTPS-pflichtig und verwendet die vorhandenen Session- und CSRF-Prüfungen.

Die WEG-Anwendung wird ausschließlich aus dem whitelist-basierten Standalone-Paket erstellt. Öffentlich sind dort `/install/` und `/admin/` (nicht `/v2/install/` oder das alte `/setup/`). SQLite und MariaDB sind alternative Erstinstallations-Datenbanken für dieselbe Anwendung.

## Aktuelle Topologie

- Die Komponente `IntercomTopologyView` stellt **gespeicherte** Häuser, Wohnungen und Geräte dar.
- Gebäudegeräte ohne Wohnungszuordnung erscheinen im Türstationsbereich. Dies beweist **nicht**, dass es sich bereits um eine funktionsfähige 2N-Türstation handelt.
- Beliebig viele erfasste Wohnungsendgeräte können einer WE zugeordnet sein. Aufklappbare Details zeigen Hersteller, Modell, MAC, Geräte-ID und gespeicherten Gerätestatus.
- Vorhandene Direkt-SIP-Rufziele werden **nur lesend** aus `TwoNBuildingCallPlan` je Gebäude und Wohnung ergänzt. Bis zu vier hinterlegte Ziele werden in der Reihenfolge des gespeicherten Rufplans angezeigt. Ein fehlender Rufplan erscheint als fehlend.
- **Keine** der dargestellten Linien oder SIP-Adressen bestätigen Erreichbarkeit, tatsächlichen Klingelvorgang, Videobild oder Türöffnung.
- HTML-Ausgaben sind escaped, Bedienung der Gerätedetails und Rufziele erfolgt per nativen `details/summary`-Elementen und Tastatur. Keine zusätzlichen Frameworks oder unkontrollierten Netzwerkanfragen.

## Alltag: Geräte an Haus oder Wohnung anlegen

Die normale Einrichtung erfolgt **nicht über eine Sammelerfassung**:

1. Haus öffnen und dort die Türstation (beispielsweise 2N IP Verso 2.0) über `Türstation / Hausgerät hinzufügen` anlegen.
2. Wohnung öffnen und `Wohnungsstation hinzufügen` wählen. Modell, MAC-Adresse und Gerätenamen eintragen. Weitere Endgeräte derselben Wohnung werden auf demselben Weg angelegt.
3. Das Backend prüft Modell, aktivierten Standort, aktive Wohnung und die übereinstimmende Hauszuordnung. Eine Doppelbelegung der MAC wird vom Gerätekatalog abgewiesen. Die Registrierung erfolgt transaktional und erzeugt ein Audit-Ereignis.
4. Bei einem **einmalig am Testgerät geprüften und WEG-weit freigegebenen Modell-/Firmwareprofil** erfolgt die Freigabe weiterer zuvor durch den Administrator angelegter Geräte automatisch. Andernfalls bleibt das Gerät registriert, aber gesperrt. Es gibt keine Selbstregistrierung durch unbekannte MAC-Adressen.
5. Nach Freigabe wird ein geräteindividueller Provisionierungszugang erzeugt. Der Server steht im vorgesehenen internen Testnetz grundsätzlich bereit; ob die ausgelieferte Herstellerkonfiguration funktionsfähig ist, wird einmal pro Modell/Firmwarestand real getestet. **Ein bloßer Neustart des Geräts garantiert keine Konfiguration**, solange die gerätespezifische Provisioning-URL, Authentisierung und Firmwarekompatibilität nicht eingerichtet bzw. geprüft sind.

Die frühere Sammelerfassung samt Backend-Aktion, öffentlichem Alt-Endpunkt, Parser, Services, Tests und Anleitungen wurde entfernt. Der reguläre Weg ist ausschließlich die Einzelgeräte-Erfassung am Haus beziehungsweise an der Wohnung.

## Noch offen

- Pixelgenaue, über alle Seiten einheitliche Übernahme der Original-Monitor-Assets mit Browser-Screenshots in beiden Themes.
- Eine eigene, vollständige Topologieseite mit Zoom, Filter, Suchfunktion und erkennbaren Kantenarten, zunächst als read-only Sollansicht.
- Die Standort-/Wohnungsverwaltung (`LocalAdminLocationsView`), die WEG-weiten Modell-/Firmwarefreigaben (`LocalAdminModelsView`), die Geräteübersicht mit Inventar und Gerätezugängen (`LocalAdminDevicesView`) sowie die Wohnungs-SIP-Rufzielverwaltung (`LocalAdminCallTargetsView`) sind eigene Komponenten. `LocalAdminFormView` stellt gemeinsame HTML-escaped CSRF-Formularstarttags bereit. Auch die Monitor-ähnliche Seitenhülle mit Navigation, Kacheln, Topologie und Footer ist jetzt als `LocalAdminShellView` modularisiert. Die eigenständige Login-Sicht, Audit und weitere Fachbereiche müssen noch weiter modularisiert werden.
- Firmwareabhängige 2N-/Fanvil-/Yealink-Export- und Provisionierungsprüfung auf realer Hardware.
- Restore-/Upgrade- und Testmigration vom Pi 3 auf Pi 4 mit unabhängigen Diensten und Ports.

## Sicherheit und Tests

Neue PHPUnit-Tests prüfen die Zuordnung mehrerer Geräte je WE, HTML-Escaping, fehlende Geräte, gespeicherte SIP-Ziele, die Trennung von Häusern sowie die ursprünglichen Geräte-, Rufziel- und CSRF-Formularverträge nach der Komponentenextraktion. GitHub CI prüft die Paket-Whitelist sowie PHP- und Integrationstests. Ein grüner CI-Lauf ist erforderlich, aber **kein Ersatz** für Browser- und Hardwaretests.

Der Pi 3 bleibt zunächst isolierte DietPi-Testplattform. Der produktive WEG-Monitor auf Pi 4 bleibt unverändert. Später wird Open Phonebook auf Pi 4 übertragen; Pi 3 soll dann MQTT/RIPE bedienen. Kein automatischer Eingriff in Router, Switches, VLANs oder Geräte.
