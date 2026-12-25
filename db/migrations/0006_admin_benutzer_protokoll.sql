-- Eigentuemer: Kern (Konzept Abschnitt 4). Aenderungsprotokoll der Adminkonten (Konzept Abschnitt 5.4).
-- Eine Zeile pro Aenderung am Konto, geschrieben in derselben Transaktion wie die Aenderung.
-- Keine Passwoerter und keine Hashes. Gespeichert werden Zeitpunkt, Handelnder, Aktion, Zielkonto und alte/neue Werte.
CREATE TABLE IF NOT EXISTS kern_admin_benutzer_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  zeitpunkt DATETIME NOT NULL,
  handelnder VARCHAR(64) NOT NULL,
  aktion ENUM('angelegt','passwort_gesetzt','deaktiviert','aktiviert') NOT NULL,
  zielkonto VARCHAR(64) NOT NULL,
  alter_wert VARCHAR(255) NULL,
  neuer_wert VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
