# Nachtrag zum Code-Audit: Schreibweg Anmeldeversuche (P1-03)

Stand: 20.12.2026
Asana-Aufgabe: [Kern] Kern-Schnittstelle fuer Anmeldeversuche bauen und Ausnahme beenden (GID 1221581348551454)
Pull Request: #78, Branch `umsetzung/1221581348551454-kern-anmeldeversuche`, Ziel `staging`

Dieser Nachtrag ergaenzt `docs/CODE-AUDIT.md`. Das Code-Audit selbst bleibt unveraendert und beschreibt den Stand bei Commit 4cf55c0. Die Befunde A1 und B3 dort sind als Bestandsaufnahme weiterhin richtig; ihr Status ist mit diesem Nachtrag aktualisiert.

## Status der Ausnahme A1 / B3

Die Ausnahme fuer `web/admin/anmeldung_lib.php` (INSERT auf `kern_admin_anmeldeversuche`) ist im Code beendet, sobald PR #78 gemergt ist:

- **Neuer Schreibweg:** `web/kern/anmeldeversuche.php` (Eigentuemer Kern). `kern_anmeldeversuche_pruefen()` liest und schreibt nicht. `kern_anmeldeversuche_eintragen()` schreibt. Das einzige SQL auf `kern_admin_anmeldeversuche` steht in der Klasse `KernAnmeldeversucheTabelle` in dieser Datei.
- **Adminbereich:** `web/admin/anmeldung_lib.php` enthaelt kein SQL mehr auf diese Tabelle und ruft die Kern-Schnittstelle auf. Die Ratenbremse ist fachlich unveraendert.
- **Tests:** In `tests/eigentuemer_test.php` ist der Ausnahme-Eintrag entfallen. Ein INSERT aus `web/admin/` auf `kern_admin_anmeldeversuche` ist jetzt ein Befund. Neuer Test: `tests/anmeldeversuche_kern_test.php` (ohne Datenbank).

## Noch offen

1. **Datenbankrechte:** `vc_admin` hat auf `kern_admin_anmeldeversuche` noch SELECT und INSERT. Der Entzug erfolgt durch den Projektinhaber auf dem Server, erst nach gruenem Lauf auf Test. Bis dahin ist die Ausnahme technisch nicht beendet.
2. **Konzept:** `docs/KONZEPT.md` nennt die Ausnahme noch in Abschnitt 4 und 9. Das Streichen folgt als eigener PR nach dem Rechteentzug.
3. **Merge:** PR #78 ist noch nicht gemergt. Freigabe und Merge nach `staging` bleiben beim Projektinhaber.
