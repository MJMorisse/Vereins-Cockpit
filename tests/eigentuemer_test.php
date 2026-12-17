<?php
declare(strict_types=1);

// Eigentuemer-Test nach Konzept Abschnitt 5.1 (Eigentuemer-Register aus Abschnitt 4).
// Ausfuehrung: php tests/eigentuemer_test.php (aus dem Repo, ohne Datenbank).
// Ablauf: Alle PHP-Dateien ausser tests/ und .git/ werden gelesen. Jede schreibende SQL-Anweisung
// (INSERT, REPLACE, UPDATE ... SET, DELETE FROM, DROP TABLE, TRUNCATE, ALTER TABLE) wird ihrer
// Tabelle zugeordnet. Die Herkunft der Datei (Kern, Adminbereich, Betrieb, Modul) muss der
// Eigentuemer der Tabelle sein. Sonst schlaegt der Test fehl. Ausnahmen stehen in AUSNAHMEN.
//
// Pflege:
// - Neue Tabelle: Eintrag in TABELLEN_EIGENTUEMER mit Verweis auf Konzept Abschnitt 4.
//   Eine Tabelle ohne Eintrag laesst den Test fehlschlagen (Absicht).
// - Neues Fachmodul: Ordner in MODULORDNER eintragen.
// - Neue Ausnahme: Eintrag in AUSNAHMEN mit Grund und Konzeptbezug.
//   Eine Ausnahme ohne Fundstelle laesst den Test fehlschlagen, damit alte Ausnahmen entfernt werden.
// Grenzen: Nur PHP-Dateien. SQL-Dateien unter db/migrations/ werden nicht geprueft.
//          Schluesselwoerter werden gross geschrieben erkannt (wie in den Projekt-SQL-Dateien ueblich).

// Eigentuemer je Tabelle (Konzept Abschnitt 4). Bei neuer Tabelle hier ergaenzen.
const TABELLEN_EIGENTUEMER = [
    // Abschnitt 4, Zeile "Vereinsangaben": Kern. Schreibweg: kern_vereinsdaten_speichern().
    'kern_vereinsdaten' => 'Kern',
    // Abschnitt 4 und 9: Aenderungsprotokoll der Vereinsangaben, Kern.
    'kern_vereinsdaten_protokoll' => 'Kern',
    // Abschnitt 4, Zeile "Benutzer (Login)": Kern.
    'kern_admin_benutzer' => 'Kern',
    // Abschnitt 4, Zeile "Anmeldeversuche": Kern. Der direkte Schreibzugriff aus dem Adminbereich ist in AUSNAHMEN benannt.
    'kern_admin_anmeldeversuche' => 'Kern',
    // Abschnitt 4, Zeile "Designwerte": Kern (Phase 2). Code: core/Gestaltung/.
    'vc_design_werte' => 'Kern',
    // Abschnitt 4, Zeile "Migrationsstand": Betrieb/Pipeline (deploy/migrate.sh, kein PHP).
    'schema_migrations' => 'Betrieb',
];

// Ordner unter module/ -> Eigentuemer aus Abschnitt 4. Leer, solange kein Fachmodul im Repo liegt.
// Beispiel: 'ehrenamt' => 'Ehrenamtsverwaltung'
const MODULORDNER = [];

// Befristete oder begruendete Ausnahmen von der Eigentuemer-Regel. Jede Ausnahme braucht Grund und Konzeptbezug.
const AUSNAHMEN = [
    [
        'datei' => 'web/admin/anmeldung_lib.php',
        'tabelle' => 'kern_admin_anmeldeversuche',
        'grund' => 'Ratenbremse Adminbereich. Die Sperre muss vor der Anmeldung greifen. Dafuer gibt es noch keine Sitzung und keinen Benutzerkontext. Der INSERT geht direkt auf die Tabelle, nicht ueber eine Kern-Schnittstelle.',
        'konzept' => 'Konzept Abschnitt 4 (Zeile Anmeldeversuche, Ausnahme benannt) und Abschnitt 9 (Datenbank-Benutzer vc_admin, Ratenbremse). Code-Audit: docs/CODE-AUDIT.md, B3 / A1, Fundstelle web/admin/anmeldung_lib.php:203.',
        'befristet' => 'Ja. Endet, sobald eine Kern-Schnittstelle fuer Anmeldeversuche existiert (Konzept Abschnitt 4).',
    ],
    [
        'datei' => 'deploy/admin_anlegen.php',
        'tabelle' => 'kern_admin_benutzer',
        'grund' => 'CLI-Skript zum Anlegen von Admin-Konten. Schreibt mit dem Datenbank-Benutzer vc_anlegen (nur INSERT auf kern_admin_benutzer).',
        'konzept' => 'Konzept Abschnitt 9 (Datenbank-Benutzer vc_anlegen). Code-Audit: docs/CODE-AUDIT.md, Abschnitt 2.1, Fundstelle deploy/admin_anlegen.php:115.',
        'befristet' => 'Offen. Der Betreiber entscheidet, ob das Skript so bleibt oder ueber eine Kern-Schnittstelle laeuft.',
    ],
];

// Schreibende SQL-Anweisungen. Gross geschrieben, damit Fliesstext wie "update the set" nicht trifft.
const SCHREIB_MUSTER = [
    'INSERT INTO' => '/\bINSERT\s+(?:IGNORE\s+)?INTO\s+[`"]?(\w+)[`"]?/',
    'REPLACE INTO' => '/\bREPLACE\s+INTO\s+[`"]?(\w+)[`"]?/',
    'UPDATE ... SET' => '/\bUPDATE\s+[`"]?(\w+)[`"]?\s+SET\b/',
    'DELETE FROM' => '/\bDELETE\s+FROM\s+[`"]?(\w+)[`"]?/',
    'DROP TABLE' => '/\bDROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?[`"]?(\w+)[`"]?/',
    'TRUNCATE' => '/\bTRUNCATE\s+(?:TABLE\s+)?[`"]?(\w+)[`"]?/',
    'ALTER TABLE' => '/\bALTER\s+TABLE\s+[`"]?(\w+)[`"]?/',
];

$fehlgeschlagen = [];
$anzahl = 0;

function pruefe(string $name, bool $bedingung, string $meldung = ''): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = 'FEHLER: ' . ($meldung !== '' ? $meldung : $name);
    }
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
        return null;
    }
    if ($oberste === 'core') {
        return 'Kern';
    }
    if ($oberste === 'deploy') {
        return 'Betrieb';
    }
    if ($oberste === 'base-modul') {
        return 'Basis-Modul';
    }
    if ($oberste === 'module' && count($teile) >= 3) {
        return MODULORDNER[$teile[1]] ?? null;
    }
    return null;
}

/** @return list<array{zeile:int,art:string,tabelle:string}> */
function schreibstellen(string $inhalt): array
{
    $treffer = [];
    foreach (SCHREIB_MUSTER as $art => $muster) {
        if (!preg_match_all($muster, $inhalt, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            continue;
        }
        foreach ($m as $fund) {
            $tabelle = $fund[1][0];
            $offset = $fund[0][1]; // Beginn der Anweisung, nicht des Tabellennamens
            $treffer[] = [
                'zeile' => substr_count($inhalt, "\n", 0, $offset) + 1,
                'art' => (string) $art,
                'tabelle' => $tabelle,
            ];
        }
    }
    usort($treffer, static fn (array $a, array $b): int => $a['zeile'] <=> $b['zeile']);
    return $treffer;
}

/** Index der Ausnahme fuer Datei und Tabelle, oder null. */
function ausnahme_index(string $datei, string $tabelle): ?int
{
    foreach (AUSNAHMEN as $i => $a) {
        if ($a['datei'] === $datei && $a['tabelle'] === $tabelle) {
            return $i;
        }
    }
    return null;
}

function eigentuemer_gueltig(string $name): bool
{
    return in_array($name, ['Kern', 'Betrieb'], true) || in_array($name, MODULORDNER, true);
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
pruefe('Herkunft core', herkunft('core/Gestaltung/DesignSpeicher.php') === 'Kern');
pruefe('Herkunft deploy', herkunft('deploy/admin_anlegen.php') === 'Betrieb');
pruefe('Herkunft unbekannter Ordner', herkunft('sonstiges/x.php') === null);
pruefe('Herkunft Modulordner ohne Eintrag', herkunft('module/unbekannt/x.php') === null);

$selbst = schreibstellen("<?php\n\$sql = 'INSERT INTO kern_x (a) VALUES (1)';\n");
pruefe('Selbsttest INSERT INTO erkannt', count($selbst) === 1 && $selbst[0]['tabelle'] === 'kern_x' && $selbst[0]['zeile'] === 2);
$selbst = schreibstellen("UPDATE\n  kern_y\n  SET a = 1");
pruefe('Selbsttest UPDATE ueber mehrere Zeilen erkannt', count($selbst) === 1 && $selbst[0]['tabelle'] === 'kern_y' && $selbst[0]['zeile'] === 1);
pruefe('Selbsttest ON DUPLICATE KEY UPDATE ist kein eigener Treffer', schreibstellen('ON DUPLICATE KEY UPDATE a = VALUES(a)') === []);
pruefe('Selbsttest Kleinschreibung im Fliesstext ist kein Treffer', schreibstellen('Please update the set of rules.') === []);
pruefe('Selbsttest DELETE, TRUNCATE, DROP, ALTER erkannt',
    count(schreibstellen('DELETE FROM `kern_admin_benutzer` WHERE id = 1; TRUNCATE kern_y; DROP TABLE IF EXISTS kern_z; ALTER TABLE kern_q ADD c INT;')) === 4);

// --- Register-Plausibilitaet ---
foreach (TABELLEN_EIGENTUEMER as $tabelle => $eigentuemer) {
    pruefe("Register: Eigentuemer von $tabelle ist bekannt", eigentuemer_gueltig($eigentuemer),
        "Register: Eigentuemer '$eigentuemer' von $tabelle ist unbekannt.");
}
foreach (AUSNAHMEN as $a) {
    pruefe("Ausnahme vollstaendig: {$a['datei']} -> {$a['tabelle']}",
        $a['grund'] !== '' && $a['konzept'] !== '' && isset(TABELLEN_EIGENTUEMER[$a['tabelle']]),
        "Ausnahme {$a['datei']} -> {$a['tabelle']} hat keinen Grund, keinen Konzeptbezug oder eine unbekannte Tabelle.");
}

// --- Scan der Repo-Dateien ---
$wurzel = dirname(__DIR__);
$dateien = php_dateien($wurzel);
$anzahlSchreibstellen = 0;
$anzahlAusnahmen = 0;
$benutzteAusnahmen = [];

foreach ($dateien as $rel) {
    $herkunft = herkunft($rel);
    pruefe("Herkunft bekannt: $rel", $herkunft !== null,
        "$rel: Herkunft unbekannt. Ordner in herkunft() bzw. MODULORDNER eintragen.");
    if ($herkunft === null) {
        continue;
    }
    $inhalt = file_get_contents($wurzel . '/' . $rel);
    if ($inhalt === false) {
        pruefe("Datei lesbar: $rel", false, "$rel konnte nicht gelesen werden.");
        continue;
    }
    foreach (schreibstellen($inhalt) as $s) {
        $anzahlSchreibstellen++;
        $ort = $rel . ':' . $s['zeile'];
        $tabelle = $s['tabelle'];
        $eigentuemer = TABELLEN_EIGENTUEMER[$tabelle] ?? null;
        if ($eigentuemer === null) {
            pruefe("Tabelle im Register: $tabelle ($ort)", false,
                "$ort: {$s['art']} auf Tabelle '$tabelle', die nicht im Eigentuemer-Register steht. Eintrag in TABELLEN_EIGENTUEMER noetig (Konzept Abschnitt 4).");
            continue;
        }
        $ausnahme = ausnahme_index($rel, $tabelle);
        if ($ausnahme !== null) {
            $benutzteAusnahmen[$ausnahme] = true;
            $anzahlAusnahmen++;
            pruefe("Ausnahme genutzt: $ort -> $tabelle", true);
            continue;
        }
        pruefe("Schreibweg: $ort -> $tabelle", $eigentuemer === $herkunft,
            "$ort: {$s['art']} auf '$tabelle'. Herkunft: $herkunft. Erwarteter Eigentuemer: $eigentuemer. Schreibweg ueber die Schnittstelle des Eigentuemers fuehren oder Ausnahme begruenden.");
    }
}

// Ausnahmen ohne Fundstelle sind veraltet und muessen raus.
foreach (AUSNAHMEN as $i => $a) {
    pruefe("Ausnahme hat Fundstelle: {$a['datei']} -> {$a['tabelle']}", isset($benutzteAusnahmen[$i]),
        "Ausnahme {$a['datei']} -> {$a['tabelle']} hat keine Fundstelle mehr. Eintrag in AUSNAHMEN entfernen.");
}

echo 'Eigentuemer-Test (Konzept 5.1): ' . count($dateien) . ' PHP-Dateien, '
    . $anzahlSchreibstellen . ' schreibende Anweisungen, davon ' . $anzahlAusnahmen . " ueber Ausnahmen.\n";
echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $meldung) {
    echo $meldung . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
