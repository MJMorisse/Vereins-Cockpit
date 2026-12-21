<?php
declare(strict_types=1);

/*
 * Tests Trainingszeiten (M2-03c), ohne Datenbank.
 * Nur erfundene Beispieldaten. Geprueft: Pflichtfelder (Ort!), Zeitlogik, Ueberschneidungen am selben Ort,
 * Schnittstellenvertrag, Migration ohne Loeschanweisung, Adminseite ohne SQL.
 * Nicht ohne Datenbank pruefbar (im Pull Request als "nur dort pruefbar" genannt): Speichern, Warnung nach
 * dem Speichern, Loeschen in der Datenbank, Rechte von vc_admin.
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

// --- Ueberschneidung ist eine Warnung, kein Fehler (blockiert das Speichern nicht) ---
// Strukturtest ohne Datenbank: Speichern und Warnung nach dem Speichern sind nur auf Staging pruefbar.
$kernQuelle = (string) file_get_contents(__DIR__ . '/../web/kern/trainingszeiten.php');
tz_test_pruefe('Eingabepruefung ruft die Ueberschneidungspruefung nicht auf', preg_match('/function kern_trainingszeiten_pruefen\(.*?\n}\n/s', $kernQuelle, $m) === 1 && strpos($m[0], 'kern_trainingszeiten_ueberschneidungen') === false && strpos($m[0], 'kern_trainingszeiten_warnungen') === false);
tz_test_pruefe('anlegen gibt bei Erfolg ok=true mit Warnungen zurueck', strpos($kernQuelle, "'ok' => true, 'id' => (int) \$pdo->lastInsertId(), 'fehler' => [], 'warnungen' => \$warnungen]") !== false);
tz_test_pruefe('aendern gibt bei Erfolg ok=true mit Warnungen zurueck', strpos($kernQuelle, "'ok' => true, 'fehler' => [], 'warnungen' => \$warnungen]") !== false);
tz_test_pruefe('anlegen speichert vor der Warnung (kein Abbruch durch Ueberschneidung)', preg_match('/\$warnungen = kern_trainingszeiten_warnungen\(\$w, null\);\s*try \{.*?INSERT INTO kern_trainingszeiten/s', $kernQuelle) === 1);

// --- Schnittstellenvertrag ---
foreach ([
    'kern_trainingszeiten_pruefen', 'kern_trainingszeiten_ueberschneidungen', 'kern_trainingszeiten_liste',
    'kern_trainingszeiten_lesen', 'kern_trainingszeiten_anlegen', 'kern_trainingszeiten_aendern', 'kern_trainingszeiten_loeschen',
] as $funktion) {
    tz_test_pruefe('Schnittstelle vorhanden: ' . $funktion, function_exists($funktion));
}

// --- Migration 0010: nichts loeschen, keine Personendaten, Eigentuemer Kern ---
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0010_trainingszeiten.sql');
tz_test_pruefe('Migration legt kern_trainingszeiten an', strpos($migration, 'CREATE TABLE kern_trainingszeiten (') !== false);
tz_test_pruefe('Migration enthaelt keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) === 0);
tz_test_pruefe('Migration vergibt keine Rechte (GRANT)', preg_match('/\bGRANT\b/i', $migration) === 0);
tz_test_pruefe('Migration nennt Eigentuemer Kern', strpos($migration, '-- Eigentuemer: Kern') === 0);
tz_test_pruefe('Ort ist in der Tabelle NOT NULL', preg_match('/ort VARCHAR\(100\) NOT NULL/', $migration) === 1);
tz_test_pruefe('Mannschaft verweist auf kern_mannschaften', strpos($migration, 'REFERENCES kern_mannschaften (id)') !== false);
tz_test_pruefe('Trainingszeit hat keine Personenspalten', preg_match('/\b(person_id|vorname|nachname|email|telefon)\b/i', $migration) === 0);

// --- Kern-Datei: Sprache und Sicherheit ---
$kern = (string) file_get_contents(__DIR__ . '/../web/kern/trainingszeiten.php');
tz_test_pruefe('Meldungen ohne Escape-Reste', strpos($kern, '\\u{') === false);
tz_test_pruefe('Loeschen ist DELETE in der Anwendung', strpos($kern, 'DELETE FROM kern_trainingszeiten WHERE id = ?') !== false);
tz_test_pruefe('Speichern nutzt Platzhalter (keine Verkettung mit Eingaben)', preg_match('/\$(wert|eingabe|form)\b[^;]*\bFROM kern_trainingszeiten/', $kern) === 0);

// --- Adminseite: nur Kern-Schnittstelle, kein SQL, CSRF, Anmeldung ---
$admin = (string) file_get_contents(__DIR__ . '/../web/admin/trainingszeiten.php');
tz_test_pruefe('Adminseite nutzt web/kern/trainingszeiten.php', strpos($admin, "require_once __DIR__ . '/../kern/trainingszeiten.php';") !== false);
tz_test_pruefe('Adminseite enthaelt kein SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b\s+(FROM|INTO|SET|\*|kern_|[a-z_]+\s+FROM)/i', $admin) === 0);
tz_test_pruefe('Adminseite prueft CSRF', strpos($admin, 'vc_admin_csrf_pruefen') !== false);
tz_test_pruefe('Adminseite verlangt Anmeldung', strpos($admin, 'vc_admin_angemeldet') !== false);
tz_test_pruefe('Loeschen verlangt Bestaetigung', strpos($admin, "!\$bestaetigt") !== false);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Trainingszeiten-Tests bestanden.\n";
