# v0.2 – Sichere Vorschau zur SIP-Provisionierung

Die Vorschau ist eine **rein lesende interne Funktion** beziehungsweise eine lokal ausführbare CLI-Abfrage. Sie erzeugt **keine Herstellerdateien** und führt keine Gerätekonfiguration durch.

`CallPlanReadinessService` kontrolliert den freigegebenen Wohnungs-/Geräte-Rufplan, das exakte Modell einschließlich Firmwareprofil sowie die dokumentierten Gerätefähigkeiten. Für `direct_sip` reicht **„dokumentiert“ nicht**: Die Funktion muss als `device_tested` hinterlegt sein. Bei zwei bis vier Rufzielen muss zusätzlich `multiple_call_targets` am Gerät getestet worden sein.

| Status | Bedeutung |
| --- | --- |
| `no_eligible_plan` | Gerät oder Wohnungszuordnung nicht freigegeben, kein gültiger Rufplan |
| `model_unverified` | Modell-/Firmwarezuordnung fehlt oder ist widersprüchlich |
| `capability_unverified` | SIP-Fähigkeit beziehungsweise Unterstützung mehrerer Rufziele nicht gerätegeprüft |
| `vendor_renderer_unavailable` | Voraussetzungen erfüllt, aber kein für diese Firmware freigegebener Adapter |
| `ready_for_offline_review` | Künftiger, ausdrücklich registrierter Adapter unterstützt das Modell – **nur Offline-Prüfung**, keine Auslieferungsfreigabe |

Im produktiven Programmpfad ist derzeit **kein Herstelleradapter für SIP-Rufpläne freigegeben**. Der vorhandene Yealink SIP-T54W-Adapter für die reine Namensanzeige zählt ausdrücklich nicht dazu.

## Prüfung auf einer lokalen Entwicklungsinstanz

```bash
php bin/v2-call-plan-readiness.php '123e4567-e89b-42d3-a456-426614174000'
```

Als Parameter wird die tatsächliche v4-Geräte-ID eingesetzt. Die CLI verlangt das Appliance-Betriebsprofil, greift lesend auf MariaDB zu und zeigt nur den Status, die Anzahl der Ziele und einen SHA-256-Prüfwert. Keine SIP-Zieladressen oder Passwörter erscheinen in der Ausgabe. Der Befehl aktiviert keine Provisionierung.

Für die spätere Umsetzung müssen gerätespezifische, bereinigte Exporte und Firmwareversionen vorliegen. Zusätzlich sind echte Gerätekontrollen, sicherer Rollback, Authentifizierung, TLS-/HTTP-Konzept, sichere Zugangsdaten und Freigabe der tatsächlich unterstützten Funktionen erforderlich.

**Unverändert:** Raspberry Pi, nginx, Netzwerk und produktive Geräte. Kein öffentlicher Endpunkt, keine neuen Datenbankmigrationen, keine PBX, kein Videoruf und keine Türöffnung.
