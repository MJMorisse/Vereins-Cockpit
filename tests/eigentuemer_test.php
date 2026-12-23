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
    // M2-03b, Konzept Abschnitt 4 und 9 (Entscheidung 21.12.2026). Besitzer wie kern_mannschaften: Kern.
    'kern_mannschaften_protokoll' => 'Kern',
    // M2-03c, Konzept Abschnitt 4 (Zeile "Trainingszeit") und Abschnitt 9 (Entscheidung 21.12.2026): Kern.
    // Schreibweg: web/kern/trainingszeiten.php.
    'kern_trainingszeiten' => 'Kern',
    // M2-03c, Konzept Abschnitt 4 und 9 (Entscheidung 21.12.2026: Protokoll ist Pflicht, Migration 0011). Besitzer wie kern_trainingszeiten: Kern.
    'kern_trainingszeiten_protokoll' => 'Kern',
];

// Ordner unter module/ -> Eigentuemer aus Abschnitt 4. Leer, solange kein Fachmodul im Repo liegt.
// Beispiel: 'ehrenamt' => 'Ehrenamtsverwaltung'
const MODULORDNER = [];

// Befristete oder begruendete Ausnahmen von der Eigentuemer-Regel. Ausnahme gilt nur fuer Datei, Tabelle und Schreibart.
// Die Ausnahme fuer web/admin/anmeldung_lib.php (kern_admin_anmeldeversuche) ist entfallen: Der Adminbereich schreibt
// nicht mehr direkt, der Schreibweg ist web/kern/anmeldeversuche.php (P1-03). Das Streichen des Ausnahme-Eintrags in
// Konzept Abschnitt 4 und 9 folgt als eigener PR nach dem Rechteentzug.
// Stand 23.12.2026: keine Ausnahmen mehr. deploy/admin_anlegen.php ist entfernt; die Ausnahme vc_anlegen ist beendet (M2-08, Konzept Abschnitt 9).
const AUSNAHMEN = [];

// Nicht pruefbare Stellen (dynamischer Tabellenname). Jeder Eintrag braucht Datei, Schreibart, Ausdruck, Grund und Datum.
// Geprueft am 17.12.2026: keine dynamischen Tabellennamen im Repo gefunden.
const NICHT_PRUEFBAR = [
    // ['datei' => 'web/beispiel.php', 'art' => 'INSERT', 'ausdruck' => '{$t}', 'grund' => '...', 'geprueft' => 'TT.MM.JJJJ'],
];

// Schreibende SQL-Anweisungen. Alle Muster mit /i. Der Tabellenname ist die erste Gruppe (bei RENAME zwei).
const SCHREIB_MUSTER = [
    'INSERT' => '/\bINSERT\s+(?:(?:LOW_PRIORITY|DELAYED|HIGH_PRIORITY|IGNORE)\s+)*INTO\s+([^\s(),;]*)/i',
    'REPLACE' => '/\bREPLACE\s+(?:(?:LOW_PRIORITY|DELAYED)\s+)*INTO\s+([^\s(),;]*)/i',
    'UPDATE' => '/\bUPDATE\s+(?:(?:LOW_PRIORITY|IGNORE)\s+)*([^\s(),;]+?)\s+SET\b/i',
    'DELETE' => '/\bDELETE\s+(?:(?:LOW_PRIORITY|QUICK|IGNORE)\s+)*FROM\s+([^\s(),;]*)/i',
    'DROP TABLE' => '/\bDROP\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+EXISTS\s+)?([^\s(),;]*)/i',
    'TRUNCATE' => '/\bTRUNCATE\s+(?:TABLE\s+)?([^\s(),;]*)/i',
    'ALTER TABLE' => '/\bALTER\s+(?:IGNORE\s+)?TABLE\s+([^\s(),;]*)/i',
    'CREATE TABLE' => '/\bCREATE\s+(?:OR\s+REPLACE\s+)?(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?([^\s(),;]*)/i',
    'RENAME TABLE' => '/\bRENAME\s+TABLE\s+([^\s(),;]*)\s+TO\s+([^\s(),;]*)/i',
    'LOAD DATA' => '/\bLOAD\s+DATA\b[^;]*?\bINTO\s+TABLE\s+([^\s(),;]*)/i',
];
