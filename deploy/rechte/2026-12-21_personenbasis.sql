-- =====================================================================
-- Datenbankrechte: Personenbasis (Tabellen kern_personen, kern_personen_protokoll)
-- Datum:       2026-12-21
-- Zweck:       Rechte fuer vc_admin auf die Personenbasis (Adminbereich web/kern/personen.php)
-- Asana:       M2-03a Personenbasis (Teilaufgabe von M2-03, Eltern-GID 1221685023606524)
-- Konzept:     Abschnitt 4 (Zeile Personenbasis) und Abschnitt 9, Eintrag vom 21.12.2026 (Personenbasis)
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

GRANT SELECT, INSERT, UPDATE ON vc_staging.kern_personen TO 'vc_admin'@'localhost';
GRANT INSERT ON vc_staging.kern_personen_protokoll TO 'vc_admin'@'localhost';

-- ---------------------------------------------------------------------
-- PRODUKTION (vc_app): NUR beim Promote nach main gueltig.
-- Bis dahin auskommentiert lassen.
-- ---------------------------------------------------------------------
-- GRANT SELECT, INSERT, UPDATE ON vc_app.kern_personen TO 'vc_admin'@'localhost';
-- GRANT INSERT ON vc_app.kern_personen_protokoll TO 'vc_admin'@'localhost';
