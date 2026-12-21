-- =====================================================================
-- Datenbankrechte: Mannschaften (kern_mannschaften, kern_mannschaften_personen)
-- Datum:       2026-12-21
-- Zweck:       Rechte fuer vc_admin auf Mannschaften und deren Zuordnung zu Personen
--              (Adminbereich web/kern/mannschaften.php)
-- Asana:       M2-03b Mannschaften (Teilaufgabe von M2-03, Eltern-GID 1221685023606524)
-- Konzept:     Abschnitt 4 (Zeilen Mannschaft und Zuordnung), Abschnitt 9, Eintrag vom 21.12.2026 (Mannschaften)
-- Vergabe:     Projektinhaber. Agenten vergeben keine Rechte.
--
-- Ausfuehrung: Der Anmeldeweg und der vollstaendige Befehl stehen in `docs/BETRIEB.md` (Eintrag vom 20.12.2026, Abschnitt zum Anmeldeweg). Ausfuehren darf nur der Projektinhaber; Agenten haben keinen Datenbankzugang.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem
-- Workflow ausgefuehrt. Sie liegt bewusst nicht unter db/migrations/.
-- Der Projektinhaber prueft sie im Pull Request und fuehrt sie selbst aus.
-- Enthaelt keine Passwoerter, keine Konten neu angelegt, kein DROP/DELETE.
-- Konto-Host 'localhost' ist vor der Ausfuehrung zu bestaetigen.
-- =====================================================================

GRANT SELECT, INSERT, UPDATE ON vc_staging.kern_mannschaften TO 'vc_admin'@'localhost';
GRANT SELECT, INSERT, DELETE ON vc_staging.kern_mannschaften_personen TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT, INSERT, UPDATE ON vc_app.kern_mannschaften TO 'vc_admin'@'localhost';
-- GRANT SELECT, INSERT, DELETE ON vc_app.kern_mannschaften_personen TO 'vc_admin'@'localhost';
