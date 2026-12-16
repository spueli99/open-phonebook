# v0.2 – Geräte für mehrere Wohnungen in einem Schritt erfassen

Für die WEG muss nicht jede Innenstation einzeln im Inventar angelegt und danach freigegeben werden. Mit der **Sammelerfassung** lassen sich bis zu 100 bereits bekannte MAC-Adressen in einem Durchgang erfassen.

## Vorgehen

Die Seite `/v2/admin/enrollment/batch/` in der HTTPS-geschützten Appliance-Administration öffnen, einmal **Gebäude und Geräte-/Firmwareprofil** wählen und die Liste ohne Überschriftszeile direkt aus Excel (Tabulatoren) oder als Semikolon-Liste aus einer Textdatei einfügen:

```text
WE08;AA:BB:CC:DD:EE:01;Innenstation WE08
WE09;AA:BB:CC:DD:EE:02;Innenstation WE09
-;AA:BB:CC:DD:EE:03;Haustürstation
```

Format: `Wohnungscode;MAC-Adresse;Gerätename`; `-` steht für ein Gebäude-Gerät ohne direkte Wohnungszuordnung. Die Wohnungscodes müssen zu aktiven Wohnungen des gewählten Gebäudes passen. Ungültige, doppelte oder bereits registrierte MAC-Adressen werden abgewiesen.

**Alle oder keine:** Bis zu 100 Zeilen beziehungsweise 24 KiB werden zuerst vollständig geprüft. Erst danach beginnt eine einzige MariaDB-Transaktion. Wenn eine Zeile fehlschlägt, wird die gesamte Übernahme zurückgerollt.

Die bereits implementierte **einmalige globale Modell-/Firmwarefreigabe für alle Häuser** entscheidet automatisch, ob die neu erfassten Geräte sofort den Status `approved` erhalten. Dafür müssen das exakte Firmwareprofil und eine erfolgreich am Gerät getestete HTTP-/HTTPS-Provisionierung hinterlegt sein. Ohne passende Richtlinie werden die Geräte lediglich erfasst. Eine manuelle Klickfolge pro Gerät ist bei aktiver Richtlinie nicht erforderlich.

Im Audit erscheinen nur die Anzahl der angelegten und automatisch freigegebenen Geräte; keine MAC-Adressen, Wohnungsdaten oder Zugangsdaten.

## Noch nicht enthalten

Die Sammelerfassung ist **keine selbstständige Anmeldung beliebiger Geräte**. Es müssen vorher bekannte MAC-Adressen vorliegen. Eine produktive Zero-Touch-Provisionierung benötigt später geprüfte Herstellerdateien, eine gesicherte Geräteidentität und einen Bootstrap-Mechanismus. Der HTTP-Geräteabruf bleibt gesondert deaktiviert. Kein Eingriff in Raspberry Pi, Router, Switche oder echte Türsprechgeräte.

**Hinweis:** Das Gebäude im Sammelimport dient nur der Wohnungszuordnung, nicht einer separaten Freigabe. Die zentrale Gerätefreigabe liegt ausschließlich unter `/v2/admin/enrollment/` und gilt für alle Häuser.
