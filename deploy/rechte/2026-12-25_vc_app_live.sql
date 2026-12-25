-- =====================================================================
-- Datenbankrechte: vc_app (Live), Nachzug nach dem Live-Deploy
-- Datum:       2026-12-25
-- Ausfuehrung durch Betreiber auf vc_app, nach dem Live-Deploy 25.12.2026
-- Zweck:       Fehlende Rechte fuer vc_admin und vc_web auf den Live-Tabellen (vc_app),
--              sinngemaess zu den aktiven GRANTs der Staging-Dateien in deploy/rechte/
--              (Stand main 66626817b5ad104aaae0cbffc4c1a0aa5be2d583).
-- Vergabe:     Projektinhaber. Agenten vergeben keine Rechte und haben keinen Datenbankzugang.
-- Konto-Host 'localhost' vor der Ausfuehrung bestaetigen.
--
-- Aufgenommen (Entscheidung Projektinhaber 25.12.2026):
--   - DELETE auf vc_app.kern_mannschaften_personen fuer vc_admin (Migration 0009), siehe GRANT unten.
--   - Protokoll kern_mannschaften_protokoll fuer vc_admin (SELECT, INSERT, Migration 0009), siehe GRANT unten.
--
-- Bewusst NICHT enthalten:
--   - Rechte fuer vc_anlegen.
--   - Rechte, die laut SHOW GRANTS bereits vorhanden sind (siehe Pull Request).
--
-- HINWEIS: Diese Datei wird NICHT von deploy/migrate.sh und NICHT von einem Workflow ausgefuehrt.
-- Keine DROP-, DELETE- oder TRUNCATE-Anweisungen, kein GRANT ALL, keine Passwoerter, keine Konten neu angelegt.
-- =====================================================================

-- Personenbasis (Migration 0007)
GRANT SELECT, INSERT, UPDATE ON vc_app.kern_personen TO 'vc_admin'@'localhost';

-- Mannschaften (Migration 0009)
GRANT SELECT, INSERT, UPDATE ON vc_app.kern_mannschaften TO 'vc_admin'@'localhost';
GRANT SELECT, INSERT, DELETE ON vc_app.kern_mannschaften_personen TO 'vc_admin'@'localhost';
GRANT SELECT, INSERT ON vc_app.kern_mannschaften_protokoll TO 'vc_admin'@'localhost';

-- Trainingszeiten (Migrationen 0010 und 0011)
GRANT SELECT, INSERT, UPDATE ON vc_app.kern_trainingszeiten TO 'vc_admin'@'localhost';
GRANT SELECT, INSERT ON vc_app.kern_trainingszeiten_protokoll TO 'vc_admin'@'localhost';

-- Dashboard, Protokollanzeige (Lesen)
GRANT SELECT ON vc_app.kern_personen_protokoll TO 'vc_admin'@'localhost';
GRANT SELECT ON vc_app.kern_vereinsdaten_protokoll TO 'vc_admin'@'localhost';

-- Modulschnittstelle (Migration 0013)
GRANT SELECT ON vc_app.kern_module_freischaltung TO 'vc_web'@'localhost';
GRANT SELECT, INSERT, UPDATE ON vc_app.kern_module_freischaltung TO 'vc_admin'@'localhost';

-- Rollen im Adminbereich (Migration 0015): fehlt laut SHOW GRANTS nur UPDATE
GRANT UPDATE ON vc_app.kern_admin_benutzer TO 'vc_admin'@'localhost';

-- =====================================================================
-- Pruefung (nur lesen, nach der Ausfuehrung):
-- SHOW GRANTS FOR vc_admin@localhost;
-- SHOW GRANTS FOR vc_web@localhost;
-- =====================================================================
