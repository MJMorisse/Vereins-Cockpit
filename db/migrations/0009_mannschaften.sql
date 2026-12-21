-- Eigentuemer: Kern
-- Mannschaften (Grunddaten, Konzept Abschnitt 2 Punkt 2 und Abschnitt 4). Eigentuemer: Kern.
-- Entscheidung offen: Abschnitt 4 nennt bei Mannschaft "Mannschaftsverwaltung (Grunddaten im Kern)". Die Eintragung als Kern ist vorlaeufig; Entscheidung beim Projektinhaber.
-- Personen werden nur ueber ihre Kennung verknuepft (kern_personen), nie kopiert.
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Tabellen kern_mannschaften_personen und kern_mannschaften werden entfernt. Nicht Teil dieser Migration.
CREATE TABLE kern_mannschaften (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  namensschluessel VARCHAR(100) NOT NULL,
  aktiv TINYINT(1) NOT NULL DEFAULT 1,
  erstellt_am DATETIME NOT NULL,
  geaendert_am DATETIME NOT NULL,
  UNIQUE KEY uq_kern_mannschaften_name (namensschluessel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kern_mannschaften_personen (
  mannschaft_id INT UNSIGNED NOT NULL,
  person_id INT UNSIGNED NOT NULL,
  zugeordnet_am DATETIME NOT NULL,
  PRIMARY KEY (mannschaft_id, person_id),
  KEY ix_kern_mannschaften_personen_person (person_id),
  CONSTRAINT fk_kern_mannschaften_personen_mannschaft FOREIGN KEY (mannschaft_id) REFERENCES kern_mannschaften (id),
  CONSTRAINT fk_kern_mannschaften_personen_person FOREIGN KEY (person_id) REFERENCES kern_personen (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
