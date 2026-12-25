-- Eigentuemer: Kern
-- Protokoll der Mannschaften (Konzept Abschnitt 5.4). Eine Zeile je geaendertem Feld, in derselben Transaktion wie die Aenderung.
-- Entscheidung vom 23.12.2026 (Asana M2-04, Dashboard): Das Protokoll fuer Mannschaften wird nachgezogen.
-- Schreibende Funktionen in web/kern/mannschaften.php schreiben noch nicht in diese Tabelle; das ist eine eigene Aufgabe.
-- Rechte: SELECT fuer vc_admin per deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql (Betreiber, nicht Teil dieser Migration).
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Tabelle kern_mannschaften_protokoll wird entfernt. Nicht Teil dieser Migration.
CREATE TABLE kern_mannschaften_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mannschaft_id INT UNSIGNED NOT NULL,
  feld VARCHAR(32) NOT NULL,
  alter_wert TEXT NULL,
  neuer_wert TEXT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY ix_kern_mannschaften_protokoll_mannschaft (mannschaft_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
