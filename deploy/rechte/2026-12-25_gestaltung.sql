-- =====================================================================
-- Datenbankrechte: Designwerte (vc_design_werte, kern_design_werte_protokoll)
-- Datum:       2026-12-25
-- Zweck:      Rechte fuer die Adminseite web/admin/designwerte.php (ueber web/kern/gestaltung/)
-- Asana:       M3-02 Datenbanktabelle vc_design_werte anlegen, GID 1221439203608722
-- Konzept:     Abschnitt 4 (Zeile Designwerte), Abschnitt 9, Eintrag vom 25.12.2026 (M3-02)
-- Vergabe:     Projektinhaber. Agenten vergeben keine Rechte.
-- Nur das Noetige: keine Loeschrechte, keine Vollrechte, keine Rechte fuer vc_anlegen.
--
-- Ausfuehrung: Der Projektinhaber prueft diese Datei im Pull Request und fuehrt sie selbst aus.
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem Workflow ausgefuehrt.
-- Sie liegt bewusst nicht unter db/migrations/.
-- Voraussetzung: Migration db/migrations/0016_design_werte.sql ist auf vc_staging angewendet.
-- Konto-Host 'localhost' ist vor der Ausfuehrung zu bestaetigen.
-- =====================================================================

GRANT SELECT ON vc_staging.vc_design_werte TO 'vc_web'@'localhost';
GRANT SELECT, INSERT, UPDATE ON vc_staging.vc_design_werte TO 'vc_admin'@'localhost';
GRANT INSERT ON vc_staging.kern_design_werte_protokoll TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT ON vc_app.vc_design_werte TO 'vc_web'@'localhost';
-- GRANT SELECT, INSERT, UPDATE ON vc_app.vc_design_werte TO 'vc_admin'@'localhost';
-- GRANT INSERT ON vc_app.kern_design_werte_protokoll TO 'vc_admin'@'localhost';
