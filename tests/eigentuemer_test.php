<?php
declare(strict_types=1);

// Eigentuemer-Test nach Konzept Abschnitt 5.1 (Eigentuemer-Register aus Abschnitt 4).
// Ausfuehrung: php tests/eigentuemer_test.php (aus dem Repo, ohne Datenbank).
//
// Ablauf:
// 1. Alle PHP-Dateien ausser tests/ und .git/ werden gelesen, dazu db/migrations/*.sql.
// 2. Schreibende SQL-Anweisungen werden erkannt, case-insensitiv (/i) und mehrzeilig:
//    INSERT (auch IGNORE, LOW_PRIORITY, DELAYED), REPLACE, UPDATE (auch IGNORE, LOW_PRIORITY) ... SET,
//    DELETE FROM, CREATE TABLE, ALTER TABLE, DROP TABLE, RENAME TABLE, TRUNCATE, LOAD DATA ... INTO TABLE.
// 3. Jede Fundstelle wird ihrer Tabelle zugeordnet. Ist der Tabellenname kein einfacher Name
//    (z. B. "INSERT INTO {$t}"), gilt die Stelle als NICHT PRUEFBAR. Sie laesst den Test fehlschlagen,
//    solange sie nicht mit Grund und Datum in NICHT_PRUEFBAR steht.
// 4. Die Herkunft der Datei (Kern, Adminbereich, Betrieb, Modul, Basis-Modul) muss der Eigentuemer der Tabelle sein.
// 5. Ausnahmen gelten je Datei, Tabelle UND Schreibart (AUSNAHMEN). Alles andere ist ein Fehler.
// 6. Migrationen (db/migrations/*.sql): Die Tabellen muessen im Register stehen. Erklaert die Kopfzeile
//    "-- Eigentuemer: <Name>" einen Eigentuemer, muss er zum Register passen. Fehlt die Kopfzeile, gibt es einen Hinweis.
//
// Pflege:
// - Neue Tabelle: Eintrag in TABELLEN_EIGENTUEMER mit Verweis auf Konzept Abschnitt 4.
//   Eine Tabelle ohne Eintrag laesst den Test fehlschlagen (Absicht).
// - Neues Fachmodul: Ordner in MODULORDNER eintragen.
// - Neue Ausnahme: Eintrag in AUSNAHMEN mit Datei, Tabelle, Schreibarten, Grund und Konzeptbezug.
//   Eine Ausnahme ohne Fundstelle laesst den Test fehlschlagen (veraltet, entfernen).
// - Nicht pruefbare Stelle: Eintrag in NICHT_PRUEFBAR mit Datei, Schreibart, Ausdruck, Grund und Datum (TT.MM.JJJJ).
// Grenzen: Lesende Zugriffe (SELECT) sind nicht Gegenstand. core/Gestaltung/schema.sql liegt
//          ausserhalb von db/migrations/ und wird nicht geprueft.

// Eigentuemer je Tabelle (Konzept Abschnitt 4). Bei neuer Tabelle hier ergaenzen.
const TABELLEN_EIGENTUEMER = [
    // Abschnitt 4, Zeile "Vereinsangaben (Name, Logo, Kontakt)": Kern. Schreibweg: kern_vereinsdaten_speichern().
    'kern_vereinsdaten' => 'Kern',
    // Abschnitt 9, Entscheidung "Variante A" (Protokoll aller Vereinsangaben). Besitzer wie Vereinsangaben (Abschnitt 4): Kern.
    'kern_vereinsdaten_protokoll' => 'Kern',
    // Abschnitt 4, Zeile "Benutzer (Login)": Kern.
    'kern_admin_benutzer' => 'Kern',
    // Abschnitt 4, Zeile "Anmeldeversuche (Ratenbremse Adminbereich)": Kern. Schreibweg: web/kern/anmeldeversuche.php.
    'kern_admin_anmeldeversuche' => 'Kern',
    // Abschnitt 4, Zeile "Designwerte (Farben, Schriften, Abstaende)": Kern (Phase 2).
    'vc_design_werte' => 'Kern',
    // Abschnitt 4, Zeile "Migrationsstand": Betrieb/Pipeline (deploy/migrate.sh, kein Produktcode).
    'schema_migrations' => 'Betrieb',
    // Abschnitt 4, Zeile "News / Aktuelles" (Konzeptaenderung, Betreiber gibt beim Merge frei): Kern.
    'kern_aktuelles' => 'Kern',
    // Abschnitt 4, Zeile "Seitentexte" (Konzeptaenderung, Betreiber gibt beim Merge frei): Kern. Protokoll wie Vereinsangaben.
    'kern_seitentexte' => 'Kern',
    'kern_seitentexte_protokoll' => 'Kern',
    // M2-02, Konzept Abschnitt 5.4 (Aenderungsprotokoll der Adminkonten). Besitzer wie kern_admin_benutzer: Kern.
    'kern_admin_benutzer_protokoll' => 'Kern',
    // M2-03a, Konzept Abschnitt 4 (Zeile Personenbasis): Kern. Schreibweg: web/kern/personen.php.
    'kern_personen' => 'Kern',
    // M2-03a, Konzept Abschnitt 4 und 5.4 (Aenderungsprotokoll der Personenbasis). Besitzer wie kern_personen: Kern.
    'kern_personen_protokoll' => 'Kern',
    // M2-03b, Konzept Abschnitt 4 (Zeile "Mannschaft") und Abschnitt 9 (Entscheidung 21.12.2026): Kern.
    // Schreibweg: web/kern/mannschaften.php.
    'kern_mannschaften' => 'Kern',
    // M2-03b, Konzept Abschnitt 4 und 9 (Entscheidung 21.12.2026). Besitzer wie kern_mannschaften: Kern. Nur Verweise auf kern_personen.
    'kern_mannschaften_personen' => 'Kern',
    // M2-03c, Konzept Abschnitt 4 (Zeile "Trainingszeit") und Abschnitt 9 (Entscheidung 21.12.2026): Kern.
    // Schreibweg: web/kern/trainingszeiten.php.
    'kern_trainingszeiten' => 'Kern',
];
