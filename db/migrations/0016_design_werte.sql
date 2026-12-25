-- Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Designwerte; Abschnitt 9, Eintrag vom 25.12.2026, M3-02).
-- Tabelle der Designwerte pro Verein. Gespeichert werden nur feste Schluessel mit validierten Werten (Konzept Abschnitt 6.3).
-- Die Pruefung (Auswahllisten, Farbformat) steht in web/kern/gestaltung/DesignWerte.php.
-- Spalten der Werte-Tabelle entsprechen core/Gestaltung/schema.sql (Ablage dort bleibt unveraendert).
-- Protokoll: eine Zeile je geaendertem Feld, in derselben Transaktion wie die Aenderung (Konzept Abschnitt 5, Punkt 4).
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Die Tabellen vc_design_werte und kern_design_werte_protokoll werden entfernt.
-- Nicht Teil dieser Migration: Datenbankrechte (deploy/rechte/2026-12-25_gestaltung.sql, Vergabe durch den Betreiber).

CREATE TABLE IF NOT EXISTS vc_design_werte (
    verein_id INT UNSIGNED NOT NULL,
    schluessel VARCHAR(64) NOT NULL,
    wert VARCHAR(255) NOT NULL,
    aktualisiert_am TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (verein_id, schluessel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kern_design_werte_protokoll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  verein_id INT UNSIGNED NOT NULL,
  schluessel VARCHAR(64) NOT NULL,
  alter_wert VARCHAR(255) NULL,
  neuer_wert VARCHAR(255) NULL,
  benutzer VARCHAR(128) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY ix_kern_design_werte_protokoll_verein (verein_id, schluessel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
