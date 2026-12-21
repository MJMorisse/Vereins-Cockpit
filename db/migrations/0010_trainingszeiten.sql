-- Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Trainingszeit; Abschnitt 9, Eintrag M2-03c vom 21.12.2026).
-- Trainingszeit: Wochentag, Beginn, Ende, Ort und optional eine Mannschaft (Verweis auf kern_mannschaften, nie Kopie).
-- Kein Personenbezug. Kein Aenderungsprotokoll (Auslegung im Pull Request, Konzept 5.4).
-- Keine Rechtevergabe in dieser Datei. Rechte vergibt der Projektinhaber.
-- Diese Migration loescht nichts. Ruecknahme siehe Pull Request.
CREATE TABLE kern_trainingszeiten (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  wochentag TINYINT UNSIGNED NOT NULL,
  beginn TIME NOT NULL,
  ende TIME NOT NULL,
  ort VARCHAR(100) NOT NULL,
  mannschaft_id INT UNSIGNED NULL,
  erstellt_am DATETIME NOT NULL,
  geaendert_am DATETIME NOT NULL,
  KEY ix_kern_trainingszeiten_wochentag_ort (wochentag, ort),
  KEY ix_kern_trainingszeiten_mannschaft (mannschaft_id),
  CONSTRAINT chk_kern_trainingszeiten_wochentag CHECK (wochentag BETWEEN 1 AND 7),
  CONSTRAINT chk_kern_trainingszeiten_zeit CHECK (ende > beginn),
  CONSTRAINT fk_kern_trainingszeiten_mannschaft FOREIGN KEY (mannschaft_id) REFERENCES kern_mannschaften (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
