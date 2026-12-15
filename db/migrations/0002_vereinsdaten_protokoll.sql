-- Protokoll der Vereinsangaben. Eigentuemer: Kern (Konzept Abschnitt 4).
-- Eine Zeile pro geaendertem Schluessel, geschrieben in derselben Transaktion wie die Aenderung.
-- Keine Personendaten im Protokoll ausser dem Benutzerkennzeichen.
CREATE TABLE kern_vereinsdaten_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  schluessel VARCHAR(64) NOT NULL,
  alter_wert TEXT NULL,
  neuer_wert TEXT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
