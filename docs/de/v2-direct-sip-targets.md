# Open Phonebook v0.2 – Direkt-SIP-Rufziele

**Stand:** Datenmodelle, Validierung und Tests umgesetzt. Es werden noch keine Rufziele auf 2N-, Fanvil- oder Yealink-Geräte übertragen. Keine Firewall-Regeln und keine PBX wurden verändert.

## Fachliches Modell

Ein Wohnungsrufziel gehört zu einer Wohnung. Der neue Typ `UnitCallTargets` beschreibt **ein bis vier eindeutige SIP-Ziele** pro Wohnung. Beispiele:

```text
sip:we08@10.30.8.20:5060
sip:we08@indoor.example.local
```

Der `DirectSipTelephonyAdapter` arbeitet unabhängig vom Hersteller und prüft die Syntax. Im ersten Schritt erlauben wir bewusst nur den einfachen URI-Aufbau `sip:benutzer@host[:port]`. Integrierte Passwörter, HTTP-ähnliche Parameter, Zeilenumbrüche, doppelte Ziele und ungültige Ports werden abgewiesen.

**Wichtig:** Das ist noch keine Rufsteuerung. Mehrere Ziele bedeuten **nicht automatisch gleichzeitiges oder zeitversetztes Klingeln**. Ob die 2N IP Verso 2.0 mehrere Ziele direkt anrufen kann und wie Fanvil oder Yealink reagieren, muss für die tatsächliche Firmware geprüft werden.

## Architektur

Wohnungen und deren Rufziele bleiben unabhängig von SIP-Servern und Herstellern. Zunächst werden Direkt-SIP-Ziele modelliert. Eine spätere PBX kann dieselben Wohnungszuordnungen verwenden, ohne die gesamte Anlagenstruktur neu anzulegen.

In der WEG-Referenz müssen SIP-Signalisierung, RTP-Audio/Video und Türöffnung über die vorgesehenen VLAN-Grenzen separat geprüft werden. Der WEG Network Monitor bleibt unabhängig und zuständig für beobachtete Netzwerkzustände.

**Noch offen:** MariaDB-Speicherung der Rufziele, Änderungsprotokoll, Bedienung im neuen Admin-UI, sichere SIP-Zugangsdaten, Modell-/Firmwaretests und konkrete Provisionierung der Zieladressen.

Automatisierte Unit-Tests liegen dem Code bei. Siehe [Administratoroberfläche](v2-admin-shell.md) und [v0.2-Architektur](v2-foundation.md).
