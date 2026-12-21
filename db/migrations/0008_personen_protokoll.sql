-- Eigentuemer: Kern
-- Protokoll der Personenbasis. Eigentuemer: Kern (Konzept Abschnitt 4, 5.4).
-- Eine Zeile je geaendertem Feld, geschrieben in derselben Transaktion wie die Aenderung.
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Tabelle kern_personen_protokoll wird entfernt. Nicht Teil dieser Migration.
CREATE TABLE kern_personen_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  person_id INT UNSIGNED NOT NULL,
  feld VARCHAR(32) NOT NULL,
  alter_wert TEXT NULL,
  neuer_wert TEXT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY ix_kern_personen_protokoll_person (person_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
