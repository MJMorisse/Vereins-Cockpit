-- Designwerte pro Verein (Konzept, Abschnitt 6.1).
-- Eigentümer: Kern (Homepage-Gestaltung). Gespeichert werden nur feste Schlüssel und
-- validierte Werte, kein Freitext (Konzept, Abschnitt 6.3).
--
-- Offen: Tabelle verein (Mandant) existiert noch nicht; verein_id ist vorerst eine
-- reine Zahl ohne Fremdschlüssel. Ausführung auf dem Server nur nach Freigabe.
CREATE TABLE IF NOT EXISTS vc_design_werte (
    verein_id INT UNSIGNED NOT NULL,
    schluessel VARCHAR(64) NOT NULL,
    wert VARCHAR(255) NOT NULL,
    aktualisiert_am TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (verein_id, schluessel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
