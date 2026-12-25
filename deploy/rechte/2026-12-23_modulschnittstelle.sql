-- =====================================================================
-- Datenbankrechte: Modulschnittstelle (Tabelle kern_module_freischaltung, Migration 0013)
-- Datum:       2026-12-23
-- Zweck:       Lesen der Freischaltung je Modul fuer vc_web (Navigation der oeffentlichen Seiten
--              und Anzeige im Adminbereich ueber web/kern/module.php). Schreiben der Freischaltung
--              fuer vc_admin ueber web/kern/module.php (vc_modul_freischaltung_setzen, Adminbereich).
-- Asana:       M2-05 Modulschnittstelle (GID 1221371281872606)
-- Konzept:     Abschnitt 9, Entscheidung vom 23.12.2026 (Freischaltung pro Modul fuer den ganzen Verein)
-- Vergabe:     Betreiber. Agenten vergeben keine Rechte.
-- Ausfuehrung: durch den Betreiber, nachdem Migration 0013 auf vc_staging angewendet ist.
--              Konto-Host 'localhost' vor der Ausfuehrung bestaetigen.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem Workflow ausgefuehrt.
-- Sie liegt bewusst nicht unter db/migrations/. Enthaelt keine Passwoerter, keine neuen Konten,
-- kein DROP und kein DELETE.
-- =====================================================================

GRANT SELECT ON vc_staging.kern_module_freischaltung TO 'vc_web'@'localhost';
GRANT SELECT, INSERT, UPDATE ON vc_staging.kern_module_freischaltung TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT ON vc_app.kern_module_freischaltung TO 'vc_web'@'localhost';
-- GRANT SELECT, INSERT, UPDATE ON vc_app.kern_module_freischaltung TO 'vc_admin'@'localhost';
