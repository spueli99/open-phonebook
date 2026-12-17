# WEG Intercom Manager – WEG-Monitor-Design und Intercom-Topologie

**Entwicklungsstand: 16.12.2026 · Noch nicht produktiv freigegeben**

## Geltungsbereich

Die eigenständige WEG-Intercom-Manager-Anwendung übernimmt das Erscheinungsbild des WEG Network Monitor v0.3.34 FINAL: dunkle Sidebar (244 px), Navy-/Cyan-Farbtöne, kartenbasierte Übersichten, kompakte Tabellen, Fußzeile, responsive Navigation und umschaltbares Theme. Monitor-Backend, Netzwerk-Messwerte und Betriebsdienste werden nicht kopiert. Die historische Kontaktverwaltung bleibt separat.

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

## Hausgebundene Türöffnung und T54W WE20

Die Administration bildet den gewünschten Normalablauf direkt ab:

1. Haus 13 öffnen und die **2N IP Verso 2.0** als Haus-/Türgerät mit bekannter MAC anlegen. Im Haus werden anschließend die **SIP-Adresse der Haustür** und ein **4–12-stelliger numerischer DTMF-Türcode** hinterlegt. Die 2N muss auf denselben Aktivierungscode und das richtige Relais eingerichtet sein.
2. WE20 anlegen beziehungsweise öffnen und das **Yealink SIP-T54W mit Firmware 96.87.0.20** und bekannter MAC zuordnen. Bei bereits hardwaregeprüftem und freigegebenem Modell wird das minimale T54W-Profil samt Gerätezugang unmittelbar erstellt. Ist das Modell noch nicht freigegeben, bleibt zunächst nur das Gerät registriert.
3. Der T54W-Adapter liest **beim tatsächlichen Geräteabruf** die Hauszuordnung und das verschlüsselt gespeicherte Türprofil. Nach dokumentiertem Hardwaretest für Direct SIP und Türöffnung erstellt er die Yealink-DSS-Tasten `linekey.1.type = 13` mit der Haus-SIP-Adresse und `linekey.2.type = 11` mit der passenden hausbezogenen DTMF-Sequenz. Der Code steht **nicht** in globalen Herstellerprofilen.
4. Eine andere Wohnung im selben Haus darf das Hausprofil verwenden; ein Gerät aus Haus 5 erhält **niemals** das Haus-13-Türprofil. Unbekannte MAC-Adressen dürfen sich nicht registrieren oder Konfigurationsdateien abrufen.
5. Die Türöffnertaste ist nur zur **manuellen Betätigung während eines verbundenen Gesprächs** gedacht. Weder der Server noch die 2N öffnen die Tür automatisch beim Klingeln.

**Erstmaliger Geräteabruf:** Eine bekannte MAC allein teilt dem Telefon noch nicht die Provisionierungsserver-Adresse und die geräteindividuellen HTTP-Basic-Zugangsdaten mit. Diese müssen beim ersten Hardwaretest am T54W bzw. über eine gesondert eingerichtete, sichere Bootstrap-Option zugeführt werden. Dafür wird **keine Router-/DHCP-Konfiguration automatisch verändert**. HTTP ist für das isolierte Labor vorgesehen; bei Türöffnungscodes ist ein abgeschirmter Netzwerkzugriff beziehungsweise nach Kompatibilitätstest HTTPS vorzuziehen.

**Noch kein Hardware-Nachweis:** Die Tastenparameter sind vom Hersteller dokumentiert, aber ihre Funktion mit T54W-Firmware 96.87.0.20 und 2N IP Verso 2.0 ist noch nicht praktisch bestätigt. Bis zum Test weder produktive Türfreigabe noch garantierten Zero-Touch-Betrieb behaupten.

## Noch offen

- Pixelgenaue, über alle Seiten einheitliche Übernahme der Original-Monitor-Assets mit Browser-Screenshots in beiden Themes.
- Eine eigene, vollständige Topologieseite mit Zoom, Filter, Suchfunktion und erkennbaren Kantenarten, zunächst als read-only Sollansicht.
- Die Standort-/Wohnungsverwaltung (`LocalAdminLocationsView`), die WEG-weiten Modell-/Firmwarefreigaben (`LocalAdminModelsView`), die Geräteübersicht mit Inventar und Gerätezugängen (`LocalAdminDevicesView`) sowie die Wohnungs-SIP-Rufzielverwaltung (`LocalAdminCallTargetsView`) sind eigene Komponenten. `LocalAdminFormView` stellt gemeinsame HTML-escaped CSRF-Formularstarttags bereit. Auch die Monitor-ähnliche Seitenhülle mit Navigation, Kacheln, Topologie und Footer ist jetzt als `LocalAdminShellView` modularisiert. Die eigenständige Login-Sicht, Audit und weitere Fachbereiche müssen noch weiter modularisiert werden.
- Firmwareabhängige 2N-/Fanvil-/Yealink-Export- und Provisionierungsprüfung auf realer Hardware.
- Restore-/Upgrade- und Testmigration vom Pi 3 auf Pi 4 mit unabhängigen Diensten und Ports.

## Sicherheit und Tests

Neue PHPUnit-Tests prüfen die Zuordnung mehrerer Geräte je WE, HTML-Escaping, fehlende Geräte, gespeicherte SIP-Ziele, die Trennung von Häusern sowie die ursprünglichen Geräte-, Rufziel- und CSRF-Formularverträge nach der Komponentenextraktion. GitHub CI prüft die Paket-Whitelist sowie PHP- und Integrationstests. Ein grüner CI-Lauf ist erforderlich, aber **kein Ersatz** für Browser- und Hardwaretests.

Der Pi 3 bleibt zunächst isolierte DietPi-Testplattform. Der produktive WEG-Monitor auf Pi 4 bleibt unverändert. Später wird der WEG Intercom Manager auf Pi 4 übertragen; Pi 3 soll dann MQTT/RIPE bedienen. Kein automatischer Eingriff in Router, Switches, VLANs oder Geräte.
