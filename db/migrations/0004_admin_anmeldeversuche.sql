-- Anmeldeversuche Adminbereich (Ratenbremse). Eine Zeile je Versuch, auch bei unbekanntem Benutzernamen.
-- Sperre wird nur ueber den Zeitraum gezaehlt. Eintraege bleiben bestehen.
CREATE TABLE kern_admin_anmeldeversuche (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  benutzername VARCHAR(64) NOT NULL,
  erfolgreich TINYINT(1) NOT NULL,
  zeitpunkt DATETIME NOT NULL,
  KEY idx_kern_admin_anmeldeversuche_benutzer_zeit (benutzername, zeitpunkt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
