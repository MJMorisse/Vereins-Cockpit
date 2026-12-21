-- =====================================================================
-- Datenbankrechte: Trainingszeiten (kern_trainingszeiten, kern_trainingszeiten_protokoll)
-- Datum:       2026-12-21
-- Zweck:       Rechte fuer vc_admin auf Trainingszeiten und Protokoll
--              (Adminbereich web/kern/trainingszeiten.php)
-- Asana:       M2-03c Trainingszeiten, GID 1221700524081162
-- Konzept:     Abschnitt 4 (Zeilen Trainingszeit und Protokoll), Abschnitt 9, Eintraege vom 21.12.2026 (Trainingszeiten)
-- Vergabe:     Projektinhaber. Agenten vergeben keine Rechte.
-- Kein DELETE: Trainingszeiten werden archiviert (archiviert_am), nicht geloescht.
--
-- Ausfuehrung: Der Anmeldeweg und der vollstaendige Befehl stehen in `docs/BETRIEB.md` (Eintrag vom 20.12.2026, Abschnitt zum Anmeldeweg). Ausfuehren darf nur der Projektinhaber; Agenten haben keinen Datenbankzugang.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem
-- Workflow ausgefuehrt. Sie liegt bewusst nicht unter db/migrations/.
-- Der Projektinhaber prueft sie im Pull Request und fuehrt sie selbst aus.
-- Enthaelt keine Passwoerter, keine Konten neu angelegt, kein DROP/DELETE.
-- Konto-Host 'localhost' ist vor der Ausfuehrung zu bestaetigen.
-- =====================================================================

GRANT SELECT, INSERT, UPDATE ON vc_staging.kern_trainingszeiten TO 'vc_admin'@'localhost';
GRANT SELECT, INSERT ON vc_staging.kern_trainingszeiten_protokoll TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT, INSERT, UPDATE ON vc_app.kern_trainingszeiten TO 'vc_admin'@'localhost';
-- GRANT SELECT, INSERT ON vc_app.kern_trainingszeiten_protokoll TO 'vc_admin'@'localhost';
