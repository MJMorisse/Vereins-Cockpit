<?php
declare(strict_types=1);

/*
 * Tests Schreibpfad Mannschaften-Protokoll (M2-04, Entscheidung vom 23.12.2026), ohne Datenbank.
 * Nur Quelltext- und Struktur-Pruefung, im Muster von tests/trainingszeiten_test.php.
 * Geprueft: Protokollfunktion vorhanden, je Vorgang eine Transaktion mit Protokoll vor dem commit,
 * je geaendertem Feld eine Zeile (name, aktiv), Zuordnungen im Personenprotokoll,
 * kein UPDATE und kein DELETE auf das Protokoll, Migration 0012 ohne Rechte und ohne Loeschanweisung.
 * NICHT geprueft (nur mit Datenbank): Zeilen gegen echte Daten, Rollback bei Fehlern, Rechte von vc_admin.
 * Testdaten: keine.
 */

$fehlgeschlagen = 0;

function mk_test_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

$kernQuelle = (string) file_get_contents(__DIR__ . '/../web/kern/mannschaften.php');
mk_test_pruefe('web/kern/mannschaften.php ist lesbar', $kernQuelle !== '');

/* Rumpf einer Funktion aus dem Quelltext (bis zur schliessenden Klammer in eigener Zeile). */
$rumpfVon = static function (string $name) use ($kernQuelle): string {
    return preg_match('/function ' . $name . '\(.*?\n}\n/s', $kernQuelle, $m) === 1 ? $m[0] : '';
};

// --- Protokollfunktion und Schreibweg ---
mk_test_pruefe('Protokollfunktion kern_mannschaften_protokoll_eintrag ist vorhanden', strpos($kernQuelle, 'function kern_mannschaften_protokoll_eintrag(') !== false);
mk_test_pruefe('Protokoll-Insert nennt alle Spalten', strpos($kernQuelle, 'INSERT INTO kern_mannschaften_protokoll (mannschaft_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt)') !== false);
mk_test_pruefe('Protokoll-Insert ist die einzige INSERT-Anweisung auf das Protokoll', substr_count($kernQuelle, 'INSERT INTO kern_mannschaften_protokoll') === 1);
mk_test_pruefe('Protokoll wird nie aktualisiert oder geloescht', stripos($kernQuelle, 'UPDATE kern_mannschaften_protokoll') === false && stripos($kernQuelle, 'DELETE FROM kern_mannschaften_protokoll') === false);
mk_test_pruefe('Mannschaften werden nie geloescht (kein DELETE FROM kern_mannschaften)', preg_match('/DELETE\s+FROM\s+kern_mannschaften\b/i', $kernQuelle) === 0);
mk_test_pruefe('Lesefunktion fuer das Dashboard ist vorhanden', strpos($kernQuelle, 'function kern_mannschaften_protokoll_letzte(') !== false);

// --- Je Schreibvorgang: eine Transaktion, Protokoll vor dem commit, Rollback im Fehlerfall ---
$vorgaenge = [
    'kern_mannschaften_anlegen' => 2,        // name und aktiv
    'kern_mannschaften_umbenennen' => 1,     // name
    'kern_mannschaften_aktiv_setzen' => 1,   // aktiv
];
foreach ($vorgaenge as $vorgang => $anzahlZeilen) {
    $rumpf = $rumpfVon($vorgang);
    mk_test_pruefe($vorgang . ': Funktion gefunden', $rumpf !== '');
    mk_test_pruefe($vorgang . ': eine Transaktion, ein commit, Rollback im Fehlerfall',
        substr_count($rumpf, 'beginTransaction()') === 1
        && substr_count($rumpf, '$pdo->commit()') === 1
        && strpos($rumpf, 'rollBack()') !== false);
    mk_test_pruefe($vorgang . ': Protokoll wird zwischen Schreiben und commit geschrieben',
        preg_match('/beginTransaction\(\).*kern_mannschaften_protokoll_eintrag\(.*\$pdo->commit\(\)/s', $rumpf) === 1);
    mk_test_pruefe($vorgang . ': ' . $anzahlZeilen . ' Protokollaufruf(e) je Vorgang',
        substr_count($rumpf, 'kern_mannschaften_protokoll_eintrag(') === $anzahlZeilen);
}

// --- Je geaendertem Feld eine Zeile ---
$anlegen = $rumpfVon('kern_mannschaften_anlegen');
mk_test_pruefe('anlegen: Feld name mit altem Wert leer', strpos($anlegen, "'name', null") !== false);
mk_test_pruefe('anlegen: Feld aktiv mit altem Wert leer', strpos($anlegen, "'aktiv', null") !== false);

$umbenennen = $rumpfVon('kern_mannschaften_umbenennen');
mk_test_pruefe('umbenennen: Feld name', strpos($umbenennen, "'name', (string) \$zeile['name']") !== false);
mk_test_pruefe('umbenennen: Protokoll nur, wenn sich der Name aendert',
    preg_match('/if \(\(string\) \$zeile\[\'name\'\] !== \$n\) \{.*?kern_mannschaften_protokoll_eintrag\(.*?\n        \}/s', $umbenennen) === 1);

$aktivSetzen = $rumpfVon('kern_mannschaften_aktiv_setzen');
mk_test_pruefe('aktiv_setzen: Feld aktiv', strpos($aktivSetzen, "'aktiv',") !== false);
mk_test_pruefe('aktiv_setzen: Protokoll nur, wenn sich der Status aendert',
    preg_match('/if \(\(int\) \$zeile\[\'aktiv\'\] !== \$neu\) \{.*?kern_mannschaften_protokoll_eintrag\(.*?\n        \}/s', $aktivSetzen) === 1);

// --- Zuordnungen schreiben ueber den Schreibweg in web/kern/personen.php (Entscheidung vom 23.12.2026) ---
$personenQuelle = (string) file_get_contents(__DIR__ . '/../web/kern/personen.php');
$personenProtokoll = preg_match('/function kern_personen_mannschaft_protokollieren\(.*?\n}\n/s', $personenQuelle, $pm) === 1 ? $pm[0] : '';
$schreibwegOk = strpos($personenProtokoll, 'INSERT INTO kern_personen_protokoll') !== false && strpos($personenProtokoll, "'mannschaft'") !== false;

$zuordnen = $rumpfVon('kern_mannschaften_zuordnen');
mk_test_pruefe('zuordnen: schreibt Personenprotokoll, Feld mannschaft',
    strpos($zuordnen, 'kern_personen_mannschaft_protokollieren(') !== false && $schreibwegOk);
$entfernen = $rumpfVon('kern_mannschaften_entfernen');
mk_test_pruefe('entfernen: schreibt Personenprotokoll, Feld mannschaft',
    strpos($entfernen, 'kern_personen_mannschaft_protokollieren(') !== false && $schreibwegOk);

// --- Migration 0012: Tabelle, Spalten, keine Rechte, keine Loeschanweisung ---
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0012_mannschaften_protokoll.sql');
mk_test_pruefe('Migration 0012 legt kern_mannschaften_protokoll an', strpos($migration, 'CREATE TABLE kern_mannschaften_protokoll (') !== false);
mk_test_pruefe('Migration 0012 Spalten passen zum Schreibweg',
    preg_match('/mannschaft_id INT UNSIGNED NOT NULL.*feld VARCHAR\(32\) NOT NULL.*alter_wert TEXT NULL.*neuer_wert TEXT NULL.*benutzer VARCHAR\(128\) NOT NULL.*zeitpunkt DATETIME NOT NULL/s', $migration) === 1);
mk_test_pruefe('Migration 0012 ohne DROP, DELETE oder TRUNCATE', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) === 0);
mk_test_pruefe('Migration 0012 vergibt keine Rechte (GRANT)', preg_match('/\bGRANT\b/i', $migration) === 0);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Tests Schreibpfad Mannschaften-Protokoll bestanden.\n";
