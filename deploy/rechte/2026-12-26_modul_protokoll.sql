-- =====================================================================
-- Datenbankrechte: Aenderungsprotokoll Modul-Freischaltung (Tabelle kern_module_protokoll, Migration 0017)
-- Datum:       2026-12-26
-- Zweck:       Schreiben einer Protokollzeile durch vc_admin ueber web/kern/module.php (vc_modul_freischaltung_setzen).
--              Nur INSERT: das Protokoll wird nicht geaendert und nicht geloescht. Kein SELECT (Anzeige ist nicht Teil von M4-02).
-- Asana:       M4-02 Modulliste je Verein (GID 1221371415902091)
-- Konzept:     Abschnitt 5, Punkt 4; Entscheidung E-25 in docs/ENTSCHEIDUNGEN.md
-- Vergabe:     Betreiber. Agenten vergeben keine Rechte.
-- Ausfuehrung: durch den Betreiber, nachdem Migration 0017 auf vc_staging angewendet ist.
--              Konto-Host 'localhost' vor der Ausfuehrung bestaetigen.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem Workflow ausgefuehrt.
-- Sie liegt bewusst nicht unter db/migrations/. Enthaelt keine Passwoerter, keine neuen Konten,
-- kein DROP und kein DELETE.
-- =====================================================================

GRANT INSERT ON vc_staging.kern_module_protokoll TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT INSERT ON vc_app.kern_module_protokoll TO 'vc_admin'@'localhost';
