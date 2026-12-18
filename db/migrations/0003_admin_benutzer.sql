-- Eigentuemer: Kern (Konzept Abschnitt 4). Anmeldedaten fuer den Adminbereich.
-- Gespeichert wird nur der Hash aus password_hash, niemals ein Klartext-Passwort.
CREATE TABLE kern_admin_benutzer (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  benutzername VARCHAR(64) NOT NULL,
  passwort_hash VARCHAR(255) NOT NULL,
  aktiv TINYINT(1) NOT NULL DEFAULT 1,
  angelegt_am DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_kern_admin_benutzername (benutzername)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
