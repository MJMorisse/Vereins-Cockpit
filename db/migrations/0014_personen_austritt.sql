-- Eigentuemer: Kern
-- Personenbasis: Austrittsdatum (Konzept Abschnitt 9, Eintrag 21.12.2026, Variante C).
-- Der Status ausgetreten steht bereits in mitgliedsstatus (0007). Neu ist nur die Spalte austrittsdatum.
-- Die Pflicht (Status ausgetreten braucht ein Datum) prueft web/kern/personen.php. Die Spalte bleibt NULL-faehig,
-- weil bestehende Zeilen mit Status ausgetreten kein Datum haben koennen.
-- Ruecknahme (manuell, durch den Betreiber, nur bei Bedarf): Spalte austrittsdatum aus kern_personen entfernen. Nicht Teil dieser Migration.
ALTER TABLE kern_personen ADD COLUMN austrittsdatum DATE NULL AFTER mitgliedsstatus;
