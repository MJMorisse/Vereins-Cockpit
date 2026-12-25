-- Eigentuemer: Kern
-- Protokoll der Trainingszeiten (Konzept Abschnitt 4, 5.4 und 9; Entscheidung vom 21.12.2026: Protokoll ist Pflicht).
-- Eine Zeile je geaendertem Feld, geschrieben in derselben Transaktion wie die Aenderung.
-- Anlegen: je Feld eine Zeile mit leerem alten Wert. Archivieren und Wiederherstellen: Feld archiviert_am.
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Tabelle kern_trainingszeiten_protokoll wird entfernt. Nicht Teil dieser Migration; getrennt von 0010.
CREATE TABLE kern_trainingszeiten_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  trainingszeit_id INT UNSIGNED NOT NULL,
  feld VARCHAR(32) NOT NULL,
  alter_wert TEXT NULL,
  neuer_wert TEXT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY ix_kern_trainingszeiten_protokoll_zeit (trainingszeit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
