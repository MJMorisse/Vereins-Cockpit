-- Eigentuemer: Kern
-- Modulschnittstelle (Asana M2-05, Konzept Abschnitt 9, Entscheidung vom 23.12.2026): Freischaltung je Modul fuer den ganzen Verein.
-- Eine Zeile je Modul. Fehlende Zeile = deaktiviert. Rechte pro Konto folgen mit M2-06 und M2-07.
-- Lesen: web/kern/module.php (vc_web, nur SELECT). Schreibweg noch offen; bis dahin nur durch den Betreiber.
-- Rechte: deploy/rechte/2026-12-23_modulschnittstelle.sql (Betreiber, nicht Teil dieser Migration).
-- Ruecknahme (manuell, nur durch den Betreiber): Tabelle kern_module_freischaltung entfernen.
CREATE TABLE kern_module_freischaltung (
  modul VARCHAR(32) NOT NULL PRIMARY KEY,
  aktiv TINYINT(1) NOT NULL DEFAULT 0,
  CHECK (aktiv IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
