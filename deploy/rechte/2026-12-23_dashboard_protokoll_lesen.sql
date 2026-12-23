-- =====================================================================
-- Datenbankrechte: Dashboard und Protokollanzeige (Protokolle Personen und Seitentexte)
-- Datum:       2026-12-23
-- Zweck:       SELECT fuer vc_admin auf kern_personen_protokoll, kern_seitentexte_protokoll und kern_vereinsdaten_protokoll
--              (Dashboard web/admin/index.php ueber web/kern/personen.php, seitentexte.php und vereinsdaten.php)
-- Asana:       M2-04 Dashboard im Adminbereich (GID 1221684822248289)
-- Konzept:     Abschnitt 9, Eintrag vom 23.12.2026 (Dashboard, Variante A)
-- Vergabe:     Betreiber. Agenten vergeben keine Rechte und haben keinen Datenbankzugang.
--              Vergeben werden durch diese Datei die drei GRANTs ohne Kommentarzeichen (Personen-, Seitentexte-,
--              Vereinsdaten-Protokoll). Der Mannschaften-GRANT weiter unten ist auskommentiert (NICHT VERGEBEN).
--
-- Ausfuehrung: Der Betreiber fuehrt diese Datei einmal auf vc_staging aus, VOR dem Test-Lauf des Dashboards.
--              Der Anmeldeweg steht in docs/BETRIEB.md (Abschnitt zum Anmeldeweg). Konto-Host 'localhost' vorher bestaetigen.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem
-- Workflow ausgefuehrt. Sie liegt bewusst nicht unter db/migrations/.
-- Enthaelt keine Passwoerter, keine Konten neu angelegt, kein DROP/DELETE.
-- =====================================================================

GRANT SELECT ON vc_staging.kern_personen_protokoll TO 'vc_admin'@'localhost';
GRANT SELECT ON vc_staging.kern_seitentexte_protokoll TO 'vc_admin'@'localhost';
GRANT SELECT ON vc_staging.kern_vereinsdaten_protokoll TO 'vc_admin'@'localhost';

-- Nachtrag Mannschaften-Protokoll (M2-04, Entscheidung 23.12.2026).
-- Status: EINTRAG, NICHT VERGEBEN. Die Zeilen sind auskommentiert und werden nicht automatisch ausgefuehrt.
-- Voraussetzung: Migration 0012_mannschaften_protokoll.sql ist angewendet.
-- Betreiber-Schritt: Der Betreiber vergibt nach Migration 0012 SELECT (Dashboard) und INSERT (Schreibfunktionen).
-- Betreiber vergibt nach Migration 0012
-- GRANT SELECT ON vc_staging.kern_mannschaften_protokoll TO 'vc_admin'@'localhost';
-- GRANT INSERT ON vc_staging.kern_mannschaften_protokoll TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT ON vc_app.kern_personen_protokoll TO 'vc_admin'@'localhost';
-- GRANT SELECT ON vc_app.kern_seitentexte_protokoll TO 'vc_admin'@'localhost';
-- GRANT SELECT ON vc_app.kern_vereinsdaten_protokoll TO 'vc_admin'@'localhost';
-- GRANT SELECT ON vc_app.kern_mannschaften_protokoll TO 'vc_admin'@'localhost';
-- GRANT INSERT ON vc_app.kern_mannschaften_protokoll TO 'vc_admin'@'localhost';
