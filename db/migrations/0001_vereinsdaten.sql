-- Eigentümer: Kern (Konzept Abschnitt 4). Vereinsangaben, keine Personendaten.
CREATE TABLE kern_vereinsdaten (
  schluessel VARCHAR(64) NOT NULL PRIMARY KEY,
  wert TEXT NULL,
  aktualisiert_am TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
