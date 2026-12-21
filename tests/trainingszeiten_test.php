<?php
declare(strict_types=1);

/*
 * Tests Trainingszeiten (M2-03c), ohne Datenbank.
 * Nur erfundene Beispieldaten. Geprueft: Pflichtfelder (Ort!), Zeitlogik, Ueberschneidungen am selben Ort (Warnung),
 * Archivieren statt Loeschen, Protokoll je Aenderung, Schnittstellenvertrag, Migrationen 0010 und 0011, Adminseite ohne SQL.
 * Nur mit Datenbank pruefbar (tests/db/trainingszeiten_db_test.php): Speichern und Warnung gegen echte Daten,
 * Protokoll in derselben Transaktion, Rechte von vc_admin.
 */
require_once __DIR__ . '/../web/kern/trainingszeiten.php';

$fehlgeschlagen = 0;

function tz_test_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

$gut = ['wochentag' => '2', 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'Testhalle Alpha', 'mannschaft_id' => ''];

// --- Pflichtfelder und Eingabe ---
tz_test_pruefe('gueltige Eingabe ohne Fehler', kern_trainingszeiten_pruefen($gut)['fehler'] === []);
tz_test_pruefe('Ort ist Pflicht: leerer Ort wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => '']))['fehler'] !== []);
tz_test_pruefe('Ort aus Leerzeichen gilt als leer', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => '   ']))['fehler'] !== []);
tz_test_pruefe('Ort mit 100 Zeichen ist gueltig', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => str_repeat('a', 100)]))['fehler'] === []);
tz_test_pruefe('Ort mit 101 Zeichen wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => str_repeat('a', 101)]))['fehler'] !== []);
tz_test_pruefe('Ort mit spitzen Klammern wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => '<b>Halle</b>']))['fehler'] !== []);
tz_test_pruefe('Wochentag 0 wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['wochentag' => '0']))['fehler'] !== []);
tz_test_pruefe('Wochentag 8 wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['wochentag' => '8']))['fehler'] !== []);
tz_test_pruefe('Wochentag fehlt: Fehler', kern_trainingszeiten_pruefen(array_merge($gut, ['wochentag' => '']))['fehler'] !== []);
tz_test_pruefe('Beginn ohne Uhrzeitformat wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['beginn' => '25:00']))['fehler'] !== []);
tz_test_pruefe('Ende gleich Beginn wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['ende' => '18:00']))['fehler'] !== []);
tz_test_pruefe('Ende vor Beginn wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['ende' => '17:00']))['fehler'] !== []);
tz_test_pruefe('ungueltige Mannschaft-Kennung wird abgelehnt', kern_trainingszeiten_pruefen(array_merge($gut, ['mannschaft_id' => 'abc']))['fehler'] !== []);
tz_test_pruefe('keine Mannschaft ist gueltig (Hallenzeit)', kern_trainingszeiten_pruefen($gut)['wert']['mannschaft_id'] === null);
tz_test_pruefe('Mannschaft als Kennung ist gueltig', kern_trainingszeiten_pruefen(array_merge($gut, ['mannschaft_id' => '7']))['wert']['mannschaft_id'] === 7);
tz_test_pruefe('Ort wird getrimmt', kern_trainingszeiten_pruefen(array_merge($gut, ['ort' => '  Testhalle  ']))['wert']['ort'] === 'Testhalle');

// --- Ueberschneidungen am selben Ort ---
$bestehend = [
    ['id' => 1, 'wochentag' => 2, 'beginn' => '17:00', 'ende' => '18:30', 'ort' => 'Testhalle Alpha'],
    ['id' => 2, 'wochentag' => 2, 'beginn' => '19:30', 'ende' => '21:00', 'ort' => 'Testhalle Alpha'],
    ['id' => 3, 'wochentag' => 3, 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'Testhalle Alpha'],
    ['id' => 4, 'wochentag' => 2, 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'Testplatz Beta'],
];
$neu = ['wochentag' => 2, 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'Testhalle Alpha'];
$treffer = kern_trainingszeiten_ueberschneidungen($neu, $bestehend, null);
$ids = array_map(static fn (array $z): int => (int) $z['id'], $treffer);
tz_test_pruefe('Ueberschneidung am selben Ort wird erkannt', in_array(1, $ids, true));
tz_test_pruefe('Angrenzende Zeit (Ende = Beginn) ist keine Ueberschneidung', !in_array(2, $ids, true));
tz_test_pruefe('anderer Wochentag ist keine Ueberschneidung', !in_array(3, $ids, true));
tz_test_pruefe('anderer Ort ist keine Ueberschneidung', !in_array(4, $ids, true));
tz_test_pruefe('Ort-Vergleich ignoriert Gross-/Kleinschreibung', kern_trainingszeiten_ueberschneidungen(array_merge($neu, ['ort' => 'TESTHALLE alpha']), $bestehend, null) !== []);
tz_test_pruefe('Bearbeiten: eigener Datensatz zaehlt nicht als Ueberschneidung', kern_trainingszeiten_ueberschneidungen($neu, [['id' => 9, 'wochentag' => 2, 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'Testhalle Alpha']], 9) === []);

// --- Warnung statt Blockade (Strukturtest; Speichern gegen echte Daten: tests/db) ---
$kernQuelle = (string) file_get_contents(__DIR__ . '/../web/kern/trainingszeiten.php');
tz_test_pruefe('Eingabepruefung ruft die Ueberschneidungspruefung nicht auf', preg_match('/function kern_trainingszeiten_pruefen\(.*?\n}\n/s', $kernQuelle, $m) === 1 && strpos($m[0], 'kern_trainingszeiten_ueberschneidungen') === false && strpos($m[0], 'kern_trainingszeiten_warnungen') === false);
tz_test_pruefe('anlegen: Warnungen werden vor dem Schreiben ermittelt, Schreiben ist nicht davon abhaengig', preg_match('/\$warnungen = kern_trainingszeiten_warnungen\(\$w, null\);\s*\$pdo = null;\s*try \{.*?INSERT INTO kern_trainingszeiten \(/s', $kernQuelle) === 1);
tz_test_pruefe('anlegen gibt bei Erfolg ok=true mit Warnungen zurueck', strpos($kernQuelle, "return ['ok' => true, 'id' => \$id, 'fehler' => [], 'warnungen' => \$warnungen];") !== false);
tz_test_pruefe('aendern gibt bei Erfolg ok=true mit Warnungen zurueck', strpos($kernQuelle, "return ['ok' => true, 'fehler' => [], 'warnungen' => \$warnungen];") !== false);

// --- Archivieren statt Loeschen ---
tz_test_pruefe('keine DELETE-Anweisung in der Kern-Datei', stripos($kernQuelle, 'DELETE') === false);
tz_test_pruefe('keine Loeschfunktion in der Kern-Datei', strpos($kernQuelle, 'function kern_trainingszeiten_loeschen') === false);
tz_test_pruefe('Archivieren setzt archiviert_am (UPDATE)', strpos($kernQuelle, 'SET archiviert_am = NOW()') !== false);
tz_test_pruefe('Wiederherstellen leert archiviert_am (UPDATE)', strpos($kernQuelle, 'SET archiviert_am = NULL') !== false);
tz_test_pruefe('Liste trennt aktiv und archiviert (IS NULL / IS NOT NULL)', strpos($kernQuelle, 'WHERE archiviert_am IS NULL') !== false && strpos($kernQuelle, 'WHERE archiviert_am IS NOT NULL') !== false);
tz_test_pruefe('archivierte Zeit ist nicht aenderbar', strpos($kernQuelle, 'KERN_TZ_MELDUNG_ARCHIVIERT') !== false && strpos($kernQuelle, "if (\$vorher['zeit']['archiviert'])") !== false);
tz_test_pruefe('Protokoll wird je Aenderung geschrieben (Funktion vorhanden und aufgerufen)', strpos($kernQuelle, 'function kern_trainingszeiten_protokoll_eintrag') !== false && substr_count($kernQuelle, 'kern_trainingszeiten_protokoll_eintrag(') >= 4);
tz_test_pruefe('Protokoll-Insert ist Zeile auf kern_trainingszeiten_protokoll', strpos($kernQuelle, 'INSERT INTO kern_trainingszeiten_protokoll (') !== false);
// Je Vorgang: Funktion oeffnet genau eine Transaktion, schreibt die Protokollzeile vor dem commit und rollt im Fehlerfall zurueck.
// Archivieren laeuft ueber kern_trainingszeiten_status_setzen (gemeinsame Funktion fuer Archivieren und Wiederherstellen).
$rumpfVon = static function (string $name) use ($kernQuelle): string {
    return preg_match('/function ' . $name . '\(.*?\n}\n/s', $kernQuelle, $m) === 1 ? $m[0] : '';
};
foreach (['kern_trainingszeiten_anlegen', 'kern_trainingszeiten_aendern', 'kern_trainingszeiten_status_setzen'] as $vorgang) {
    $rumpf = $rumpfVon($vorgang);
    tz_test_pruefe($vorgang . ': Transaktion, Protokoll vor commit, Rollback im Fehlerfall',
        $rumpf !== ''
        && substr_count($rumpf, 'beginTransaction()') === 1
        && preg_match('/beginTransaction\(\).*kern_trainingszeiten_protokoll_eintrag\(.*\$pdo->commit\(\)/s', $rumpf) === 1
        && substr_count($rumpf, '$pdo->commit()') === 1
        && strpos($rumpf, 'rollBack()') !== false);
}
tz_test_pruefe('Protokoll-Eintrag steht zwischen Schreiben und commit (Anlegen)', preg_match('/INSERT INTO kern_trainingszeiten \(.*?kern_trainingszeiten_protokoll_eintrag\(.*?\$pdo->commit\(\);/s', $kernQuelle) === 1);

// --- Schnittstellenvertrag ---
foreach ([
    'kern_trainingszeiten_pruefen', 'kern_trainingszeiten_ueberschneidungen', 'kern_trainingszeiten_liste',
    'kern_trainingszeiten_lesen', 'kern_trainingszeiten_anlegen', 'kern_trainingszeiten_aendern',
    'kern_trainingszeiten_archivieren', 'kern_trainingszeiten_wiederherstellen',
] as $funktion) {
    tz_test_pruefe('Schnittstelle vorhanden: ' . $funktion, function_exists($funktion));
}

// --- Migration 0010: Tabelle mit archiviert_am, keine Loeschanweisung, keine Rechte ---
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0010_trainingszeiten.sql');
tz_test_pruefe('Migration 0010 legt kern_trainingszeiten an', strpos($migration, 'CREATE TABLE kern_trainingszeiten (') !== false);
tz_test_pruefe('Migration 0010 hat Spalte archiviert_am (NULL = aktiv)', preg_match('/archiviert_am DATETIME NULL/', $migration) === 1);
tz_test_pruefe('Migration 0010 enthaelt keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) === 0);
tz_test_pruefe('Migration 0010 vergibt keine Rechte (GRANT)', preg_match('/\bGRANT\b/i', $migration) === 0);
tz_test_pruefe('Migration 0010 nennt Eigentuemer Kern', strpos($migration, '-- Eigentuemer: Kern') === 0);
tz_test_pruefe('Ort ist in der Tabelle NOT NULL', preg_match('/ort VARCHAR\(100\) NOT NULL/', $migration) === 1);
tz_test_pruefe('Mannschaft verweist auf kern_mannschaften', strpos($migration, 'REFERENCES kern_mannschaften (id)') !== false);
tz_test_pruefe('Trainingszeit hat keine Personenspalten', preg_match('/\b(person_id|vorname|nachname|email|telefon)\b/i', $migration) === 0);

// --- Migration 0011: Protokoll, eigene Datei, keine Loeschanweisung, keine Rechte ---
$protokoll = (string) file_get_contents(__DIR__ . '/../db/migrations/0011_trainingszeiten_protokoll.sql');
tz_test_pruefe('Migration 0011 existiert als eigene Datei', $protokoll !== '');
tz_test_pruefe('Migration 0011 legt kern_trainingszeiten_protokoll an', strpos($protokoll, 'CREATE TABLE kern_trainingszeiten_protokoll (') !== false);
tz_test_pruefe('Migration 0011 hat Felder feld, alter_wert, neuer_wert, benutzer, zeitpunkt', preg_match('/feld VARCHAR\(32\).*alter_wert TEXT NULL.*neuer_wert TEXT NULL.*benutzer VARCHAR\(128\).*zeitpunkt DATETIME/s', $protokoll) === 1);
tz_test_pruefe('Migration 0011 enthaelt keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $protokoll) === 0);
tz_test_pruefe('Migration 0011 vergibt keine Rechte (GRANT)', preg_match('/\bGRANT\b/i', $protokoll) === 0);
tz_test_pruefe('Migration 0011 nennt Eigentuemer Kern', strpos($protokoll, '-- Eigentuemer: Kern') === 0);

// --- Adminseite: nur Kern-Schnittstelle, kein SQL, kein Loeschen, CSRF, Anmeldung ---
$admin = (string) file_get_contents(__DIR__ . '/../web/admin/trainingszeiten.php');
tz_test_pruefe('Adminseite nutzt web/kern/trainingszeiten.php', strpos($admin, "require_once __DIR__ . '/../kern/trainingszeiten.php';") !== false);
tz_test_pruefe('Adminseite enthaelt kein SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b\s+(FROM|INTO|SET|\*|kern_|[a-z_]+\s+FROM)/i', $admin) === 0);
tz_test_pruefe('Adminseite bietet Archivieren und Wiederherstellen', strpos($admin, "'archivieren'") !== false && strpos($admin, "'wiederherstellen'") !== false);
tz_test_pruefe('Adminseite hat keine Loeschaktion', strpos($admin, 'loeschen') === false && strpos($admin, 'kern_trainingszeiten_loeschen') === false);
tz_test_pruefe('Adminseite zeigt Archiv-Filter', strpos($admin, 'ansicht=archiviert') !== false);
tz_test_pruefe('Adminseite prueft CSRF', strpos($admin, 'vc_admin_csrf_pruefen') !== false);
tz_test_pruefe('Adminseite verlangt Anmeldung', strpos($admin, 'vc_admin_angemeldet') !== false);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Trainingszeiten-Tests bestanden.\n";
