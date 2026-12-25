-- Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Trainingszeit; Abschnitt 9, Eintrag M2-03c vom 21.12.2026).
-- Trainingszeit: Wochentag, Beginn, Ende, Ort und optional eine Mannschaft (Verweis auf kern_mannschaften, nie Kopie).
-- Kein Personenbezug. Aenderungsprotokoll steht in der eigenen Migration 0011_trainingszeiten_protokoll.sql (Pflicht, Entscheidung 21.12.2026).
-- Archivieren statt Loeschen: archiviert_am ist NULL für aktive Zeiten, gesetzt für archivierte. Diese Datei enthaelt keine Loeschanweisung.
-- Ruecknahme: beschrieben im Kommentar des Pull Requests (Konzept Abschnitt 8, Migrations-Punkt 6). Erst kern_trainingszeiten_protokoll, dann kern_trainingszeiten; fuehrt der Projektinhaber aus. Diese Datei enthaelt bewusst keine Loeschanweisung, damit die Pruefung von deploy/migrate.sh nicht umgangen wird.
-- Keine Rechtevergabe in dieser Datei. Rechte vergibt der Projektinhaber.
CREATE TABLE kern_trainingszeiten (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  wochentag TINYINT UNSIGNED NOT NULL,
  beginn TIME NOT NULL,
  ende TIME NOT NULL,
  ort VARCHAR(100) NOT NULL,
  mannschaft_id INT UNSIGNED NULL,
  erstellt_am DATETIME NOT NULL,
  geaendert_am DATETIME NOT NULL,
  archiviert_am DATETIME NULL,
  KEY ix_kern_trainingszeiten_wochentag_ort (wochentag, ort),
  KEY ix_kern_trainingszeiten_mannschaft (mannschaft_id),
  KEY ix_kern_trainingszeiten_archiviert (archiviert_am),
  CONSTRAINT chk_kern_trainingszeiten_wochentag CHECK (wochentag BETWEEN 1 AND 7),
  CONSTRAINT chk_kern_trainingszeiten_zeit CHECK (ende > beginn),
  CONSTRAINT fk_kern_trainingszeiten_mannschaft FOREIGN KEY (mannschaft_id) REFERENCES kern_mannschaften (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
