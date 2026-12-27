-- =====================================================================
-- Datenbankrechte: Mannschaften oeffentlich (Tabelle kern_mannschaften, Lesen fuer vc_web)
-- Datum:       2026-12-26
-- Zweck:       Die oeffentliche Startseite zeigt die aktiven Mannschaften (Name, Reihenfolge, Aktiv-Flag).
--              Lesen ausschliesslich ueber web/kern/mannschaften.php (kern_mannschaften_liste_oeffentlich).
-- Asana:       M4-05 Mannschaften oeffentlich (GID 1221718197571272)
-- Konzept:     Entscheidung E-28: oeffentlich nur Mannschaftsname, Reihenfolge und Aktiv-Flag.
--              Keine Personen, keine Kontaktdaten, keine Trainingszeiten. Abschnitt 4 (Zuordnung intern) bleibt.
-- Umfang:      nur SELECT auf kern_mannschaften. KEIN Recht auf kern_mannschaften_personen (Zuordnung)
--              und KEIN Recht auf kern_mannschaften_protokoll.
-- Vergabe:     Projektinhaber. Agenten vergeben keine Rechte.
-- Ausfuehrung: Der Projektinhaber fuehrt die Datei selbst aus, nachdem der Pull Request geprueft ist.
--              Konto-Host 'localhost' vor der Ausfuehrung bestaetigen.
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem Workflow ausgefuehrt.
-- Sie liegt bewusst nicht unter db/migrations/. Enthaelt keine Passwoerter, keine neuen Konten,
-- kein DROP und kein DELETE.
-- =====================================================================

GRANT SELECT ON vc_staging.kern_mannschaften TO 'vc_web'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT ON vc_app.kern_mannschaften TO 'vc_web'@'localhost';
