# Open Phonebook WEG – UI-Parität zum Network Monitor und Intercom-Topologie

**Planungsstand 16.12.2026. Designreferenz:** Nutzerscreenshot des WEG Network Monitor v0.3.34 vom 16.12.2026. **Dies ist eine Spezifikation, keine Behauptung über implementierte Seiten.**

## Designentscheidung

Die eigenständige WEG-Anwendung soll sich in Gestaltung und Bedienlogik an den produktiven WEG Network Monitor anlehnen. Referenz: dauerhaft sichtbare dunkle linke Sidebar, Logo/Name/WEG-Unterzeile, blau-türkise Akzente, technisch-kompakte Karten, Status- und Warnfarben, gegliederte Navigationsbereiche, große Überschrift im Content, dunkelblauer Hauptbereich, einheitliche Tabellen, eine untere Statusleiste und eine Darstellung-wechseln-Funktion.

**Pixelgenaue 1:1-Übernahme ist erst möglich, wenn die originalen Monitor-Templates, CSS, JS, Icons, Logos und ggf. Design-Token sicher bereitgestellt wurden.** Kein direkter Zugriff auf die private Monitoring-URL 10.30.90.10 durch das GitHub-Repository oder diese Spezifikation. Keine ungeprüfte Kopie aus Screenshots.

Der Code muss eine einheitliche AppShell mit Header/Sidebar/Main/Footer, wiederverwendbarem Theme-Token-Layer (Light/Dark), Karten, Tabellen, Statusindikatoren, Formfeldern, Buttons, Filterleisten, Tabs und Empty-/Error-States erhalten. Keine zweiten, konkurrierenden UI-Frameworks. Tastaturbedienung, Kontrast, Mobile-Breakpoints, Escape aller gespeicherten Werte und CSP bleiben Pflicht.

## Navigation

- Übersicht
- Infrastruktur: Gebäude & Wohnungen, **Topologie**, Geräte, Modelle/Firmware
- Konfiguration: Zentrale Modell-/Firmwarefreigaben (einmal für gesamte WEG, nicht je Haus), Provisionierung, SIP-Rufziele / Rufpläne
- Betrieb: Tests/Readiness, Audit, System (Datenbank, Version, Backup, Restore, Gesundheitsstatus).

## Topologie: Datenmodell und Darstellung

Zwei **umschaltbare Perspektiven** mit derselben zugrunde liegenden Datenbasis:

1. **Gebäudetopologie:** 4 Häuser, Haus 1 WE01–06, Haus 5 WE07–12, Haus 9 WE13–18, Haus 13 WE19–24. Pro Haus eine geplante 2N IP Verso 2.0 mit Verbindung zu sechs Wohnungen. Pro Wohnung null bis mehrere Endgeräte (z.B. Fanvil i506W/i501/i56A, Yealink SIP-T54W, 2N Indoor). Mehrere Endgeräte und mehrere Rufziele je Wohnung werden unterstützt.
2. **Technische Topologie:** Türstation/VLAN 330 (10.30.30.0/24), Wohnungsgeräte VLAN 301–324 mit jeweiliger IP-Zuordnung, Netzwerk-/PoE-Switches im WEG-Backbone. Verbindungen unterscheiden geplant/konfiguriert/prüfbar, Provisionierung vs. SIP-Rufpfad vs. physische Netzwerkverbindung.

**Keine Live-Tatsachen erfinden:** Der Plan kennt zunächst Gebäude und Wohnungseinheiten, aber nicht automatisch installierte Türstationen oder Endgeräte. Unbekannte MAC, IP, Firmware, Port, PoE und SIP-Erreichbarkeit bleiben „unbekannt“, geplante Geräte „geplant“. Überwachungsdaten kommen ausschließlich über eine definierte read-only-Schnittstelle aus dem WEG Network Monitor; Open Phonebook ist Eigentümer des Sollzustands, Monitor des Istzustands.

Technische Darstellungsanforderungen: Filter nach Haus/WE/Hersteller/Status, Suche nach MAC/IP/WE, Zoom/Pan und Fit-to-screen, klare Beschriftungen, Legende, Detail-Sidepanel, Barrierefreiheit, optionaler Listen-/Tabellen-Fallback, keine automatische Netzwerksuche, keine heimliche IP-/VLAN-Anpassung. Alle Kanten müssen aus tatsächlich gespeicherten Zuordnungen bzw. bekannten strukturellen Gebäuderufplänen abgeleitet werden. Unbekannte Verbindungen nicht als erfolgreich darstellen.

## Beispiel der geplanten Gebäudetopologie

```text
WEG 13180 – Auf der Scholle 1–13
├── Haus 1  — geplante 2N IP Verso 2.0 — WE01 WE02 WE03 WE04 WE05 WE06
├── Haus 5  — geplante 2N IP Verso 2.0 — WE07 WE08 WE09 WE10 WE11 WE12
├── Haus 9  — geplante 2N IP Verso 2.0 — WE13 WE14 WE15 WE16 WE17 WE18
└── Haus 13 — geplante 2N IP Verso 2.0 — WE19 WE20 WE21 WE22 WE23 WE24
```

Dieser Baum beschreibt die **Sollstruktur**, nicht den Installationsstand. Im UI hängt unter einer WE eine dynamische Anzahl von Wohnungsgeräten; die Station links zeigt pro Wohnung gespeicherte SIP-Ziele und die entsprechende Readiness.

## Sicherheits- und Funktionsgrenzen

- Auslieferung von Geräteprofilen nur nach Authentisierung, MAC-Zuordnung, geprüfter Firmware-Fähigkeit und zentraler Freigabe; WEG-weite Modellrichtlinie, keine Doppelpflege pro Haus.
- Anfangs lokales HTTP nur als expliziter isolierter Labor-Transport, spätere HTTPS-Migration nach Geräteprüfung; Verwaltungs-UI und Erstinstallation ausschließlich HTTPS.
- Keine Passwörter, SIP-Zugänge oder geheimen Provisioning-URLs in Topologie, Audit, Browser-Logs oder Exporten.
- 2N XML-Export, Fanvil i506W und Yealink T54W bleiben bis zu Herstellerexport-/Hardwaretests ausdrücklich Laborfunktionen.
- SQLite oder MariaDB wird bei der **ersten Installation des eigenständigen WEG-Pakets** gewählt. Die UI/Topologie dürfen nicht von einem Datenbanktreiber abhängen.
- Dies ist eine neue, eigenständige WEG-Anwendung. Historische /setup- und /v2-Pfade aus dem Quellrepository dürfen nicht in das bereinigte Paket gelangen.

## Umsetzung / Abnahme

1. Originale Monitor-Assets beschaffen und lizenz-/sicherheitsbewusst vergleichen; gemeinsame WEG-Design-Tokens dokumentieren.
2. Einheitliche serverseitige Standalone-AppShell mit Sidebar, Footer, Light/Dark, Responsive und Komponentenprüfungen.
3. Eigene read-only-Topologieabfrage aus dem neuen WEG-Sollzustand; keine fiktiven Telemetriedaten.
4. Zugängliche, testbare Gebäudetopologie samt Detailansicht und Listen-Fallback.
5. Netzwerk-Overlay erst nach begrenzter read-only-Anbindung der Monitoring-API; kein Zugriff auf Routerkonfiguration.
6. Beide Datenbanktreiber, XSS/CSRF/RBAC/Tests, Paket-Whitelist, Darstellung im Browser und echte Geräteszenarien prüfen.

**Abnahmekriterium „1:1 Monitor-Design“:** Visueller Vergleich auf denselben Viewportgrößen für beide Themes mit den **Original-Monitor-Assets**, zusätzlich Navigation und Interaktion testen. Ein Screenshot allein reicht dafür nicht.
