-- Eigentuemer: Kern
-- Sperr-Hinweis je Modul (Asana M4-02, Entscheidung E-26 vom 25.12.2026, docs/ENTSCHEIDUNGEN.md).
-- Manueller Text, ohne Wirkung auf die Freischaltung. Quelle ist allein die Spalte sperrhinweis (web/kern/module.php).
-- Aenderungsprotokoll (E-25): alt_text und neu_text in kern_module_protokoll, gefuellt nur bei Textaenderung.
-- Rechte: deploy/rechte/2026-12-26_modul_protokoll.sql wird nicht geaendert und deckt die neue Spalte
-- sperrhinweis nicht ab (dort nur INSERT auf kern_module_protokoll). Betreiber prueft SELECT/UPDATE per SHOW GRANTS.
-- Ruecknahme (manuell, nur durch den Betreiber): Spalten entfernen. Diese Migration enthaelt kein DROP.
ALTER TABLE kern_module_freischaltung ADD COLUMN sperrhinweis VARCHAR(255) NULL;
ALTER TABLE kern_module_protokoll ADD COLUMN alt_text VARCHAR(255) NULL, ADD COLUMN neu_text VARCHAR(255) NULL;
