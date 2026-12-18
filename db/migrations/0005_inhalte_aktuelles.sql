-- Migration 0005: Seitentexte und Aktuelles. Eigentuemer: Kern (Konzept Abschnitt 4).
-- Wiederholbar: Tabellen werden nur angelegt, wenn sie fehlen (IF NOT EXISTS); Platzhalter werden nur eingefuegt, wenn sie fehlen (IGNORE).
-- Die Rechte (GRANT) vergibt der Betreiber, nicht diese Datei. Siehe Pull Request (benoetigte Rechte).
--
-- Rueckweg (Gegenrichtung, im Pull Request beschrieben): Entfernen der drei Tabellen in dieser Reihenfolge: kern_aktuelles, kern_seitentexte_protokoll, kern_seitentexte.
-- Das Entfernen von Tabellen braucht die ausdrueckliche Bestaetigung des Betreibers im Pull Request (Konzept Abschnitt 8, Punkt 5).
-- Diese Migration loescht keine Personendaten.

CREATE TABLE IF NOT EXISTS kern_seitentexte (
  schluessel VARCHAR(64) NOT NULL PRIMARY KEY,
  titel VARCHAR(200) NOT NULL,
  text TEXT NOT NULL,
  geaendert DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kern_seitentexte_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  schluessel VARCHAR(64) NOT NULL,
  feld VARCHAR(32) NOT NULL,
  alter_wert TEXT NULL,
  neuer_wert TEXT NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kern_aktuelles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titel VARCHAR(200) NOT NULL,
  datum DATE NOT NULL,
  anreisser VARCHAR(300) NOT NULL,
  text TEXT NOT NULL,
  veroeffentlicht TINYINT(1) NOT NULL DEFAULT 0,
  erstellt DATETIME NOT NULL,
  geaendert DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Platzhalter (klar markiert, vor Livegang durch einen Anwalt zu pruefen). Im Adminbereich ueberschreibbar.
INSERT IGNORE INTO kern_seitentexte (schluessel, titel, text, geaendert) VALUES
('impressum', 'Impressum', 'PLATZHALTER: Dieser Text ist noch nicht rechtlich geprüft. Vor dem Livegang wird er durch einen Anwalt geprüft. Bitte im Adminbereich unter Inhalte ersetzen.', NOW()),
('datenschutz', 'Datenschutzerklärung', 'PLATZHALTER: Dieser Text ist noch nicht rechtlich geprüft. Vor dem Livegang wird er durch einen Anwalt geprüft. Bitte im Adminbereich unter Inhalte ersetzen.', NOW()),
('kontakt', 'Kontakt', 'Kontaktangaben des Vereins finden Sie unten auf dieser Seite.', NOW());
