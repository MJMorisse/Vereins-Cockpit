-- Eigentuemer: Kern
-- Rollen im Adminbereich (Asana M2-06, Konzept Abschnitt 9, Koordinator-Entscheidung vom 24.12.2026).
-- Zum Start gibt es nur die Rolle admin. Bestehende Konten erhalten durch den Standardwert die Rolle admin, damit niemand ausgesperrt wird.
-- Die Spalte ist NOT NULL mit Standardwert admin. Keine Zeile wird geloescht, keine Tabelle entfernt.
-- Rechte: keine neuen GRANTs noetig, siehe deploy/rechte/2026-12-24_rollen.sql (Pruefung durch den Betreiber).
-- Ruecknahme (manuell, nur durch den Betreiber): Spalte rolle aus kern_admin_benutzer entfernen. Nicht Teil dieser Migration.
ALTER TABLE kern_admin_benutzer ADD COLUMN rolle VARCHAR(32) NOT NULL DEFAULT 'admin' AFTER aktiv;
