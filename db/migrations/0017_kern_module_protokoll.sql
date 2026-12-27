-- Eigentuemer: Kern
-- Aenderungsprotokoll der Modul-Freischaltung (Asana M4-02, Entscheidung E-25 vom 25.12.2026, docs/ENTSCHEIDUNGEN.md).
-- Eine Zeile je Aenderung einer Freischaltung, in derselben Transaktion wie die Aenderung (web/kern/module.php).
-- alter_wert NULL = vorher keine Zeile in kern_module_freischaltung. Werte: 0 = deaktiviert, 1 = aktiv.
-- Rechte: deploy/rechte/2026-12-26_modul_protokoll.sql (Betreiber, nicht Teil dieser Migration).
-- Ruecknahme (manuell, nur durch den Betreiber): Tabelle kern_module_protokoll entfernen.
CREATE TABLE kern_module_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  modul VARCHAR(32) NOT NULL,
  alter_wert TINYINT(1) NULL,
  neuer_wert TINYINT(1) NOT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY ix_kern_module_protokoll_modul (modul),
  CHECK (alter_wert IS NULL OR alter_wert IN (0, 1)),
  CHECK (neuer_wert IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
