-- Eigentuemer: Kern
-- Personenbasis. Eigentuemer: Kern (Konzept Abschnitt 4).
-- Eine Person existiert genau einmal: dublettenschluessel ist eindeutig.
-- Der Schluessel (Nachname|Vorname, klein geschrieben, getrimmt) wird von web/kern/personen.php gesetzt.
-- Laenge: 2 x 100 Zeichen plus Trennzeichen = 201, passt in 210.
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Tabelle kern_personen wird entfernt. Nicht Teil dieser Migration.
CREATE TABLE kern_personen (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  vorname VARCHAR(100) NOT NULL,
  nachname VARCHAR(100) NOT NULL,
  email VARCHAR(254) NULL,
  telefon VARCHAR(30) NULL,
  mitgliedsstatus VARCHAR(20) NOT NULL,
  dublettenschluessel VARCHAR(210) NOT NULL,
  erstellt_am DATETIME NOT NULL,
  geaendert_am DATETIME NOT NULL,
  UNIQUE KEY uq_kern_personen_dublette (dublettenschluessel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
