# v0.2 – SIP-Rufziele in der Administrationsoberfläche

**Entwicklungspilot, nicht produktiv installiert.** Die neue Seite `/v2/admin/call-targets/` ist Teil der eigenständigen v0.2-Administrationsoberfläche. Voraussetzung sind das Appliance-Profil, die explizite Freigabe `v2.admin_enabled=true`, HTTPS, ein angemeldeter Systemadministrator mit `ManageProvisioning` und ein gültiges CSRF-Token.

Nach Auswahl einer aktiven Wohnung werden die gespeicherten Rufziele angezeigt. Bis zu vier direkte SIP-Zieladressen können bearbeitet werden. Leere Eingabefelder werden ignoriert. Ohne gültiges Rufziel wird **nicht** gespeichert; zum Entfernen aller Adressen gibt es eine eigene Löschaktion. Die Eingaben werden durch die vorhandenen validierten Domänenmodelle geprüft und über MariaDB gespeichert.

Jede erfolgreiche Administratoränderung erzeugt in derselben Transaktion einen Audit-Eintrag vom Typ `unit.call_plan_saved` oder `unit.call_plan_cleared`. Er enthält Wohnung, ausführenden Benutzer und bei Speicherung nur die Anzahl der Ziele – **keine SIP-Adressen oder Zugangsdaten**. Wenn die Audit-Speicherung scheitert, wird auch die Änderung zurückgerollt.

**Grenzen:** Keine automatische Gerätebereitstellung, keine realen SIP-Anrufe, keine Rufgruppe, kein Video, keine Türöffnung, keine PBX-Anbindung. Die Admin-Seite bleibt HTTPS-pflichtig, auch wenn HTTP für einen getrennten Gerätetest zugelassen wird. Keine Änderungen an produktiven Raspberry Pis, ALL-INKL, Routern oder Endgeräten. Vor produktiver Nutzung sind Webserver-Routing, Backup, Wiederherstellung und echte Gerätetests abzunehmen.
