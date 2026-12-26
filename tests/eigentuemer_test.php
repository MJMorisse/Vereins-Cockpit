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
    // M3-02, Konzept Abschnitt 4 (Zeile Designwerte) und Abschnitt 9 (Entscheidung 25.12.2026): Protokoll der Designwerte. Besitzer wie vc_design_werte: Kern.
    'kern_design_werte_protokoll' => 'Kern',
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
    // M2-05 (Asana 1221371281872606), Konzept Abschnitt 9 (Entscheidung 23.12.2026, Modulschnittstelle): Kern.
    // Lesen ueber web/kern/module.php; Anlage nur per Migration 0013.
    'kern_module_freischaltung' => 'Kern',
    // M4-02 (Asana 1221371415902091), Entscheidung E-25 (Aenderungsprotokoll der Modul-Freischaltung, docs/ENTSCHEIDUNGEN.md). Besitzer wie kern_module_freischaltung: Kern.
    // Migration 0017. Schreibweg: web/kern/module.php, in derselben Transaktion wie die Aenderung.
    'kern_module_protokoll' => 'Kern',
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

$fehlgeschlagen = [];
$anzahl = 0;
$hinweise = [];
$genutzteAusnahmen = [];
$genutzteNichtPruefbar = [];

function pruefe(string $name, bool $bedingung, string $meldung = ''): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = 'FEHLER: ' . ($meldung !== '' ? $meldung : $name);
    }
}

function hinweis(string $meldung): void
{
    global $hinweise;
    $hinweise[] = 'HINWEIS: ' . $meldung;
}

/** Herkunft einer Datei relativ zur Repo-Wurzel, oder null, wenn sie keinem Bereich zugeordnet ist. */
function herkunft(string $pfad): ?string
{
    $teile = explode('/', $pfad);
    $oberste = $teile[0];
    if ($oberste === 'web') {
        if (($teile[1] ?? '') === 'admin') {
            return 'Adminbereich';
        }
        if (($teile[1] ?? '') === 'kern' || count($teile) === 2) {
            return 'Kern';
        }
        // Vorlage und Seitenbausteine (web/basis/): keine eigenen Daten. Ein Schreibzugriff von dort ist ein Befund.
        if (($teile[1] ?? '') === 'basis') {
            return 'Basis-Modul';
        }
        return null;
    }
    if ($oberste === 'core') {
        return 'Kern';
    }
    if ($oberste === 'deploy') {
        return 'Betrieb';
    }
    // base-modul: benannt, hat in Konzept Abschnitt 4 keinen Datentyp. Schreibzugriff von dort ist ein Befund.
    if ($oberste === 'base-modul') {
        return 'Basis-Modul';
    }
    if ($oberste === 'module' && count($teile) >= 3) {
        return MODULORDNER[$teile[1]] ?? null;
    }
    return null;
}

/** Einfacher Tabellenname oder null (dynamisch, zusammengesetzt, mit Schema-Praefix). */
function tabellen_name(string $roh): ?string
{
    $name = trim($roh, "`\"' ");
    return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) === 1 ? $name : null;
}

/** @return list<array{zeile:int,art:string,roh:string,tabelle:?string}> */
function schreibstellen(string $inhalt): array
{
    $treffer = [];
    foreach (SCHREIB_MUSTER as $art => $muster) {
        $n = preg_match_all($muster, $inhalt, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        if ($n === false || $n === 0) {
            continue;
        }
        $gruppen = $art === 'RENAME TABLE' ? [1, 2] : [1];
        foreach ($m as $fund) {
            $zeile = substr_count($inhalt, "\n", 0, $fund[0][1]) + 1;
            foreach ($gruppen as $g) {
                $roh = $fund[$g][0] ?? '';
                $treffer[] = ['zeile' => $zeile, 'art' => (string) $art, 'roh' => $roh, 'tabelle' => tabellen_name($roh)];
            }
        }
    }
    usort($treffer, static fn (array $a, array $b): int => $a['zeile'] <=> $b['zeile']);
    return $treffer;
}

/** Index der Ausnahme fuer Datei, Tabelle und Schreibart, oder null. */
function ausnahme_index(string $datei, string $tabelle, string $art): ?int
{
    foreach (AUSNAHMEN as $i => $a) {
        if ($a['datei'] === $datei && $a['tabelle'] === $tabelle && in_array($art, $a['arten'], true)) {
            return $i;
        }
    }
    return null;
}

/** Index des Eintrags in NICHT_PRUEFBAR fuer Datei, Schreibart und Ausdruck, oder null. */
function nicht_pruefbar_index(string $datei, string $art, string $roh): ?int
{
    foreach (NICHT_PRUEFBAR as $i => $e) {
        if ($e['datei'] === $datei && $e['art'] === $art && $e['ausdruck'] === $roh) {
            return $i;
        }
    }
    return null;
}

function eigentuemer_gueltig(string $name): bool
{
    return in_array($name, ['Kern', 'Betrieb'], true) || in_array($name, MODULORDNER, true);
}

/**
 * Prueft den Inhalt einer PHP-Datei. Reine Funktion, keine Dateizugriffe.
 * @return array{befunde:list<string>, schreibstellen:int, ausnahmen:list<int>, nicht_pruefbar:list<int>}
 */
function pruefe_datei(string $rel, string $inhalt): array
{
    $befunde = [];
    $ausnahmen = [];
    $nichtPruefbar = [];
    $anzahlStellen = 0;
    $herkunft = herkunft($rel);
    if ($herkunft === null) {
        $befunde[] = "$rel: Herkunft unbekannt. Ordner in herkunft() bzw. MODULORDNER eintragen.";
    }
    foreach (schreibstellen($inhalt) as $s) {
        $anzahlStellen++;
        $ort = $rel . ':' . $s['zeile'];
        $art = $s['art'];
        if ($s['tabelle'] === null) {
            $idx = nicht_pruefbar_index($rel, $art, $s['roh']);
            if ($idx === null) {
                $befunde[] = "$ort: $art mit nicht pruefbarem Tabellennamen ('{$s['roh']}'). Stelle ist nicht pruefbar. Tabellenname im Code festlegen oder in NICHT_PRUEFBAR mit Grund und Datum eintragen.";
            } else {
                $nichtPruefbar[] = $idx;
            }
            continue;
        }
        $tabelle = $s['tabelle'];
        $ai = ausnahme_index($rel, $tabelle, $art);
        if ($ai !== null) {
            $ausnahmen[] = $ai;
            continue;
        }
        $eigentuemer = TABELLEN_EIGENTUEMER[$tabelle] ?? null;
        if ($eigentuemer === null) {
            $befunde[] = "$ort: $art auf '$tabelle', die nicht im Eigentuemer-Register steht. Eintrag in TABELLEN_EIGENTUEMER noetig (Konzept Abschnitt 4).";
            continue;
        }
        if ($herkunft === null) {
            $befunde[] = "$ort: $art auf '$tabelle'. Herkunft der Datei unbekannt, Schreibweg nicht pruefbar.";
            continue;
        }
        if ($herkunft === 'Basis-Modul') {
            $befunde[] = "$ort: $art auf '$tabelle' aus base-modul. base-modul hat in Konzept Abschnitt 4 keinen Datentyp. Schreibweg ueber die Schnittstelle des Eigentuemers ($eigentuemer) fuehren.";
            continue;
        }
        if ($eigentuemer !== $herkunft) {
            $befunde[] = "$ort: $art auf '$tabelle'. Herkunft: $herkunft. Erwarteter Eigentuemer: $eigentuemer. Schreibweg ueber die Schnittstelle des Eigentuemers fuehren oder Ausnahme begruenden.";
        }
    }
    return ['befunde' => $befunde, 'schreibstellen' => $anzahlStellen, 'ausnahmen' => $ausnahmen, 'nicht_pruefbar' => $nichtPruefbar];
}

/**
 * Prueft eine Migration (db/migrations/*.sql). Reine Funktion.
 * @return array{befunde:list<string>, hinweise:list<string>, schreibstellen:int}
 */
function pruefe_migration(string $rel, string $inhalt): array
{
    $befunde = [];
    $hinweise = [];
    $anzahlStellen = 0;
    $kopf = null;
    if (preg_match('/^--\s*Eigent\S{1,4}mer:\s*(\w+)/m', $inhalt, $k) === 1) {
        $kopf = $k[1];
    }
    if ($kopf === null) {
        $hinweise[] = "$rel: Kopfzeile '-- Eigentuemer: <Name>' fehlt. Eigentuemer ist nur ueber das Register geprueft.";
    }
    foreach (schreibstellen($inhalt) as $s) {
        $anzahlStellen++;
        $ort = $rel . ':' . $s['zeile'];
        $art = $s['art'];
        if ($s['tabelle'] === null) {
            $befunde[] = "$ort: $art mit nicht pruefbarem Tabellennamen ('{$s['roh']}'). SQL-Migrationen brauchen feste Tabellennamen.";
            continue;
        }
        $tabelle = $s['tabelle'];
        $eigentuemer = TABELLEN_EIGENTUEMER[$tabelle] ?? null;
        if ($eigentuemer === null) {
            $befunde[] = "$ort: $art auf '$tabelle', die nicht im Eigentuemer-Register steht (Konzept Abschnitt 4).";
            continue;
        }
        if ($kopf !== null && $kopf !== $eigentuemer) {
            $befunde[] = "$ort: $art auf '$tabelle'. Migration nennt Eigentuemer '$kopf', die Tabelle gehoert laut Register $eigentuemer.";
        }
    }
    return ['befunde' => $befunde, 'hinweise' => $hinweise, 'schreibstellen' => $anzahlStellen];
}

/** Alle PHP-Dateien relativ zur Repo-Wurzel, ohne .git/ und tests/. @return list<string> */
function php_dateien(string $wurzel): array
{
    $ergebnis = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($wurzel, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $datei) {
        if (!$datei->isFile() || $datei->getExtension() !== 'php') {
            continue;
        }
        $rel = str_replace('\\', '/', substr($datei->getPathname(), strlen($wurzel) + 1));
        if (str_starts_with($rel, '.git/') || str_starts_with($rel, 'tests/')) {
            continue;
        }
        $ergebnis[] = $rel;
    }
    sort($ergebnis);
    return $ergebnis;
}

// --- Selbsttests der Auswertung (ohne Dateien) ---
pruefe('Herkunft web/admin', herkunft('web/admin/login.php') === 'Adminbereich');
pruefe('Herkunft web/kern', herkunft('web/kern/logo.php') === 'Kern');
pruefe('Herkunft Startseite web/index.php', herkunft('web/index.php') === 'Kern');
pruefe('Herkunft core', herkunft('web/kern/gestaltung/DesignSpeicher.php') === 'Kern');
pruefe('Herkunft web/basis', herkunft('web/basis/seiten.php') === 'Basis-Modul');
pruefe('Herkunft deploy', herkunft('deploy/admin_anlegen.php') === 'Betrieb');
pruefe('Herkunft base-modul benannt', herkunft('base-modul/x.php') === 'Basis-Modul');
pruefe('Herkunft unbekannter Ordner', herkunft('sonstiges/x.php') === null);
pruefe('Herkunft Modulordner ohne Eintrag', herkunft('module/unbekannt/x.php') === null);

/** Vergleicht [Schreibart, Tabelle]-Paare der Fundstellen mit dem Soll. */
function selbsttest_schreibstellen(string $name, string $inhalt, array $soll): void
{
    $ist = array_map(static fn (array $s): array => [$s['art'], $s['tabelle']], schreibstellen($inhalt));
    pruefe($name, $ist === $soll, $name . ': erwartet ' . json_encode($soll) . ', gefunden ' . json_encode($ist));
}

selbsttest_schreibstellen('Selbsttest INSERT INTO (Gross)', "<?php\n\$sql = 'INSERT INTO kern_x (a) VALUES (1)';", [['INSERT', 'kern_x']]);
selbsttest_schreibstellen('Selbsttest insert into (klein)', 'insert into kern_x (a) values (1)', [['INSERT', 'kern_x']]);
selbsttest_schreibstellen('Selbsttest update ... set (klein)', 'update kern_y set a = 1', [['UPDATE', 'kern_y']]);
selbsttest_schreibstellen('Selbsttest UPDATE IGNORE', 'UPDATE IGNORE kern_z SET a = 1', [['UPDATE', 'kern_z']]);
selbsttest_schreibstellen('Selbsttest UPDATE ueber mehrere Zeilen', "UPDATE\n  kern_y\n  SET a = 1", [['UPDATE', 'kern_y']]);
selbsttest_schreibstellen('Selbsttest INSERT LOW_PRIORITY', 'INSERT LOW_PRIORITY INTO kern_z (a) VALUES (1)', [['INSERT', 'kern_z']]);
selbsttest_schreibstellen('Selbsttest INSERT DELAYED', 'INSERT DELAYED INTO kern_z (a) VALUES (1)', [['INSERT', 'kern_z']]);
selbsttest_schreibstellen('Selbsttest REPLACE INTO', 'REPLACE INTO kern_r (a) VALUES (1)', [['REPLACE', 'kern_r']]);
selbsttest_schreibstellen('Selbsttest DELETE FROM', 'DELETE FROM `kern_admin_benutzer` WHERE id = 1', [['DELETE', 'kern_admin_benutzer']]);
selbsttest_schreibstellen('Selbsttest CREATE TABLE', 'CREATE TABLE kern_q (a INT)', [['CREATE TABLE', 'kern_q']]);
selbsttest_schreibstellen('Selbsttest CREATE TABLE IF NOT EXISTS', 'CREATE TABLE IF NOT EXISTS kern_q (a INT)', [['CREATE TABLE', 'kern_q']]);
selbsttest_schreibstellen('Selbsttest ALTER TABLE', 'ALTER TABLE kern_q ADD c INT', [['ALTER TABLE', 'kern_q']]);
selbsttest_schreibstellen('Selbsttest RENAME TABLE (zwei Namen)', 'RENAME TABLE kern_a TO kern_b', [['RENAME TABLE', 'kern_a'], ['RENAME TABLE', 'kern_b']]);
selbsttest_schreibstellen('Selbsttest TRUNCATE', 'TRUNCATE kern_t', [['TRUNCATE', 'kern_t']]);
selbsttest_schreibstellen('Selbsttest TRUNCATE TABLE', 'TRUNCATE TABLE kern_t', [['TRUNCATE', 'kern_t']]);
selbsttest_schreibstellen('Selbsttest DROP TABLE IF EXISTS', 'DROP TABLE IF EXISTS kern_z', [['DROP TABLE', 'kern_z']]);
selbsttest_schreibstellen('Selbsttest LOAD DATA', "LOAD DATA LOCAL INFILE '/x.csv' INTO TABLE kern_l", [['LOAD DATA', 'kern_l']]);
selbsttest_schreibstellen('Selbsttest dynamisch {$t}', 'INSERT INTO {$t} (a) VALUES (1)', [['INSERT', null]]);
selbsttest_schreibstellen('Selbsttest dynamisch kern_$x', 'DELETE FROM kern_$x', [['DELETE', null]]);
selbsttest_schreibstellen('Selbsttest kein Treffer ON DUPLICATE KEY UPDATE', 'ON DUPLICATE KEY UPDATE wert = VALUES(wert)', []);
selbsttest_schreibstellen('Selbsttest kein Treffer FOR UPDATE', "SELECT wert FROM kern_v WHERE s = ? FOR UPDATE", []);
selbsttest_schreibstellen('Selbsttest kein Treffer Fliesstext', 'Nur INSERT und UPDATE.', []);

// Pruefschritt 3 aus PR-Beschreibung: INSERT in module/ muss rot werden.
$probe = pruefe_datei('module/ehrenamt/probe.php', "<?php\n\$s = 'INSERT INTO kern_vereinsdaten (a) VALUES (1)';");
pruefe('Probe: INSERT in module/ wird rot', count($probe['befunde']) >= 1);
$probe = pruefe_datei('base-modul/probe.php', "<?php\n\$s = 'INSERT INTO kern_vereinsdaten (a) VALUES (1)';");
pruefe('Probe: INSERT in base-modul/ wird rot', count($probe['befunde']) >= 1);
$probe = pruefe_datei('web/kern/probe.php', "<?php\n\$s = 'INSERT INTO {\$t} (a) VALUES (1)';");
pruefe('Probe: dynamischer Tabellenname wird rot (ohne Eintrag)', count($probe['befunde']) >= 1 && $probe['nicht_pruefbar'] === []);

// Soll-Zustand P1-03 (Konzept Abschnitt 4/5.1): Keine Ausnahme mehr. INSERT aus web/admin/ auf kern_admin_anmeldeversuche
// ist genau ein Befund: Herkunft Adminbereich, erwarteter Eigentuemer Kern.
$x = pruefe_datei('web/admin/anmeldung_lib.php', "<?php\n\$s = 'INSERT INTO kern_admin_anmeldeversuche (a) VALUES (1)';");
pruefe('Befund: INSERT aus web/admin/ auf kern_admin_anmeldeversuche ist genau ein Befund', count($x['befunde']) === 1 && $x['ausnahmen'] === [] && str_contains($x['befunde'][0], 'Herkunft: Adminbereich') && str_contains($x['befunde'][0], 'Erwarteter Eigentuemer: Kern'));
$x = pruefe_datei('web/admin/anmeldung_lib.php', "<?php\n\$s = 'UPDATE kern_admin_anmeldeversuche SET erfolgreich = 1';");
pruefe('Ausnahme anmeldung_lib UPDATE wird rot', count($x['befunde']) >= 1);
$x = pruefe_datei('web/admin/anmeldung_lib.php', "<?php\n\$s = 'DELETE FROM kern_admin_anmeldeversuche WHERE id = 1';");
pruefe('Ausnahme anmeldung_lib DELETE wird rot', count($x['befunde']) >= 1);

// deploy/admin_anlegen.php ist entfernt (23.12.2026, M2-08): keine Datei, kein Eintrag in AUSNAHMEN.
pruefe('admin_anlegen entfernt: Datei existiert nicht mehr', !file_exists(dirname(__DIR__) . '/deploy/admin_anlegen.php'));
pruefe('admin_anlegen entfernt: kein Eintrag in AUSNAHMEN', array_filter(AUSNAHMEN, static fn (array $a): bool => $a['datei'] === 'deploy/admin_anlegen.php') === []);
$x = pruefe_datei('deploy/admin_anlegen.php', "<?php\n\$s = 'INSERT INTO kern_admin_benutzer (a) VALUES (1)';");
pruefe('Ohne Ausnahme: INSERT aus deploy/ auf kern_admin_benutzer ist genau ein Befund', count($x['befunde']) === 1 && $x['ausnahmen'] === []);
$x = pruefe_datei('deploy/admin_anlegen.php', "<?php\n\$s = 'UPDATE kern_admin_benutzer SET aktiv = 0';");
pruefe('Ohne Ausnahme: UPDATE aus deploy/ auf kern_admin_benutzer wird rot', count($x['befunde']) >= 1);

// Migrationen.
$m = pruefe_migration('db/migrations/t.sql', "-- Eigentuemer: Kern\nALTER TABLE kern_vereinsdaten ADD x INT;");
pruefe('Migration eigene Tabelle ist ok', $m['befunde'] === []);
$m = pruefe_migration('db/migrations/t.sql', "-- Eigentuemer: Ehrenamt\nALTER TABLE kern_vereinsdaten ADD x INT;");
pruefe('Migration fremde Tabelle wird rot', count($m['befunde']) === 1);
$m = pruefe_migration('db/migrations/t.sql', "CREATE TABLE kern_unbekannt (a INT);");
pruefe('Migration unbekannte Tabelle wird rot', count($m['befunde']) === 1);

// Register-Plausibilitaet
foreach (TABELLEN_EIGENTUEMER as $tabelle => $eigentuemer) {
    pruefe("Register: Eigentuemer von $tabelle ist bekannt", eigentuemer_gueltig($eigentuemer),
        "Register: Eigentuemer '$eigentuemer' von $tabelle ist unbekannt.");
}
foreach (AUSNAHMEN as $a) {
    pruefe("Ausnahme vollstaendig: {$a['datei']} -> {$a['tabelle']}",
        ($a['grund'] ?? '') !== '' && ($a['konzept'] ?? '') !== '' && isset(TABELLEN_EIGENTUEMER[$a['tabelle']])
        && is_array($a['arten'] ?? null) && $a['arten'] !== [],
        "Ausnahme {$a['datei']} -> {$a['tabelle']} ist unvollstaendig (Grund, Konzept, Tabelle, Schreibarten).");
}
foreach (NICHT_PRUEFBAR as $e) {
    pruefe("Nicht pruefbar vollstaendig: {$e['datei']}",
        ($e['grund'] ?? '') !== '' && preg_match('/^\d{2}\.\d{2}\.\d{4}$/', (string) ($e['geprueft'] ?? '')) === 1,
        "Nicht pruefbar {$e['datei']}: Grund oder Datum (TT.MM.JJJJ) fehlt.");
}

// --- Scan der Repo-Dateien ---
$wurzel = dirname(__DIR__);
$dateien = php_dateien($wurzel);
$anzahlSchreibstellen = 0;
$anzahlAusnahmen = 0;
$anzahlNichtPruefbar = 0;

foreach ($dateien as $rel) {
    $inhalt = file_get_contents($wurzel . '/' . $rel);
    $anzahl++;
    if ($inhalt === false) {
        $fehlgeschlagen[] = "FEHLER: $rel konnte nicht gelesen werden.";
        continue;
    }
    $r = pruefe_datei($rel, $inhalt);
    $anzahlSchreibstellen += $r['schreibstellen'];
    $anzahlAusnahmen += count($r['ausnahmen']);
    $anzahlNichtPruefbar += count($r['nicht_pruefbar']);
    foreach ($r['ausnahmen'] as $i) {
        $genutzteAusnahmen[$i] = true;
    }
    foreach ($r['nicht_pruefbar'] as $i) {
        $genutzteNichtPruefbar[$i] = true;
    }
    foreach ($r['befunde'] as $b) {
        $fehlgeschlagen[] = 'FEHLER: ' . $b;
    }
}

// --- SQL-Migrationen ---
$migrationen = glob($wurzel . '/db/migrations/*.sql') ?: [];
sort($migrationen);
$anzahlSql = 0;
foreach ($migrationen as $pfad) {
    $rel = 'db/migrations/' . basename($pfad);
    $inhalt = file_get_contents($pfad);
    $anzahlSql++;
    if ($inhalt === false) {
        $fehlgeschlagen[] = "FEHLER: $rel konnte nicht gelesen werden.";
        continue;
    }
    $m = pruefe_migration($rel, $inhalt);
    $anzahlSchreibstellen += $m['schreibstellen'];
    $anzahl++;
    foreach ($m['befunde'] as $b) {
        $fehlgeschlagen[] = 'FEHLER: ' . $b;
    }
    foreach ($m['hinweise'] as $h) {
        hinweis($h);
    }
}

// Ausnahmen und nicht pruefbare Eintraege ohne Fundstelle sind veraltet.
foreach (AUSNAHMEN as $i => $a) {
    pruefe("Ausnahme hat Fundstelle: {$a['datei']} -> {$a['tabelle']}", isset($genutzteAusnahmen[$i]),
        "Ausnahme {$a['datei']} -> {$a['tabelle']} hat keine Fundstelle mehr. Eintrag in AUSNAHMEN entfernen.");
}
foreach (NICHT_PRUEFBAR as $i => $e) {
    pruefe("Nicht pruefbar hat Fundstelle: {$e['datei']}", isset($genutzteNichtPruefbar[$i]),
        "Eintrag in NICHT_PRUEFBAR ohne Fundstelle ({$e['datei']}). Entfernen.");
}

echo 'Eigentuemer-Test (Konzept 5.1): ' . count($dateien) . ' PHP-Dateien, ' . count($migrationen) . ' SQL-Dateien (db/migrations), '
    . $anzahlSchreibstellen . ' schreibende Anweisungen, davon ' . $anzahlAusnahmen . ' ueber Ausnahmen, '
    . $anzahlNichtPruefbar . " nicht pruefbar (begruendet).\n";
echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($hinweise as $h) {
    echo $h . "\n";
}
foreach ($fehlgeschlagen as $meldung) {
    echo $meldung . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
