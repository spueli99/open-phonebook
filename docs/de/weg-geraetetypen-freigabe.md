# Gerätefreigabe in der eigenständigen WEG-Anwendung

Nach Neuinstallation sind fünf Gerätefamilien als Vorlagen in der zentralen Verwaltung sichtbar: 2N IP Verso 2.0, Fanvil i56A, Fanvil i506W, Fanvil i501 und Yealink SIP-T54W. Alle beginnen ohne Firmware, Hardwareprüfung oder Freigabe.

In der Verwaltung /admin/ zuerst das konkrete Firmwareprofil für ein Modell anlegen. An realer Hardware dessen HTTP- oder HTTPS-Provisionierung, direkte SIP-Rufe, Audio, Video, Vorschau oder Türöffnung isoliert testen. Unter Hardwareprüfung dokumentieren: Modell/Firmware und Fähigkeit auswählen, einen aussagekräftigen Testnachweis eingeben und die tatsächliche Durchführung bestätigen. Der Audit-Eintrag enthält Modell-ID, Fähigkeit und SHA-256-Prüfsumme des Nachweises, aber nicht dessen Klartext.

Danach die automatische Freigabe des geprüften Profils **einmal für die gesamte WEG** aktivieren. Voraussetzung ist ein Firmwareprofil und eine als am Gerät getestet bestätigte HTTP- oder HTTPS-Provisionierung. Neue bekannte Geräte-MACs den Häusern bzw. Wohnungen zuordnen und als Sammelimport erfassen. Passende Geräte werden ohne Einzel- oder Hausfreigabe verwaltungstechnisch freigeschaltet.

**Wichtig:** Die Weboberfläche kann die Richtigkeit eines Testnachweises nicht selbst messen. Die Hardwareprüfung muss tatsächlich vorgenommen worden sein. Die zentrale Gerätefreigabe bedeutet noch nicht, dass die herstellerspezifische Konfiguration ausgeliefert oder SIP/Video/Türöffnung erfolgreich geprüft wurde. Diese Prüfungen benötigen weiterhin reale Geräte und einen für die jeweilige Firmware verifizierten Adapter. Keine produktiven Geräte oder Netzwerke wurden geändert.
