<?php
declare(strict_types=1);

/*
 * Datenbanktests Trainingszeiten (M2-03c). Eigentuemer: Kern.
 * Aufruf: php tests/db/trainingszeiten_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Die Datenbank muss leer sein (Wegwerf-Datenbank). Der Test wendet db/migrations/ in Dateinamen-Reihenfolge an
 * (0001 bis 0011) und bricht ab, wenn bereits Tabellen existieren. Er loescht nichts und legt nur einen Trigger an,
 * der beim Test-Fehlerfall das Protokoll blockiert; der Trigger wird am Ende wieder entfernt.
 * Nur erfundene Beispieldaten. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
 * Nicht hier pruefbar: Rechte von vc_admin (Vergabe durch den Projektinhaber, Pruefung nur auf Staging).
 */

$pflichtVariablen = ['VC_TEST_DB_HOST', 'VC_TEST_DB_NAME', 'VC_TEST_DB_USER', 'VC_TEST_DB_PASS'];
$zugang = [];
$fehlend = [];
foreach ($pflichtVariablen as $variable) {
    $wert = getenv($variable);
    if ($wert === false || $wert === '') {
        $fehlend[] = $variable;
    } else {
        $zugang[$variable] = (string) $wert;
    }
}
if ($fehlend !== []) {
    fwrite(STDERR, 'ABBRUCH: Umgebungsvariable(n) fehlen oder sind leer: ' . implode(', ', $fehlend) . "\n");
    exit(1);
}

$repo = dirname(__DIR__, 2);
require_once $repo . '/web/kern/trainingszeiten.php';

function tzdb_pruefe(bool $bedingung, string $meldung): void
{
    if (!$bedingung) {
        throw new RuntimeException($meldung);
    }
}

function tzdb_konfig_ordner(string $host, string $name, string $user, string $pass): string
{
    $ordner = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vc-tzdbtest-' . bin2hex(random_bytes(6));
    if (!mkdir($ordner, 0700)) {
        throw new RuntimeException('Temporaeres Konfigurationsverzeichnis konnte nicht angelegt werden.');
    }
    $wert = static fn (string $v): string => '"' . $v . '"';
    $inhalt = 'DB_HOST=' . $wert($host) . "\n" . 'DB_NAME=' . $wert($name) . "\n" . 'DB_USER=' . $wert($user) . "\n" . 'DB_PASS=' . $wert($pass) . "\n";
    if (file_put_contents($ordner . '/admin-db.env', $inhalt) === false) {
        throw new RuntimeException('admin-db.env konnte nicht geschrieben werden.');
    }
    chmod($ordner . '/admin-db.env', 0600);
    return $ordner;
}

function tzdb_konfig_entfernen(string $ordner): void
{
    foreach (glob($ordner . '/*') ?: [] as $datei) {
        @unlink($datei);
    }
    @rmdir($ordner);
}

function tzdb_migrationen(PDO $pdo, string $ordner): int
{
    $tabellen = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn();
    if ($tabellen > 0) {
        throw new RuntimeException('Die Datenbank ist nicht leer. Der Test braucht eine leere Wegwerf-Datenbank.');
    }
    $dateien = glob($ordner . '/*.sql') ?: [];
    sort($dateien, SORT_STRING);
    foreach ($dateien as $datei) {
        $inhalt = (string) file_get_contents($datei);
        if (preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $inhalt) === 1) {
            throw new RuntimeException(basename($datei) . ' enthaelt DROP, DELETE oder TRUNCATE.');
        }
        $pdo->exec($inhalt);
    }
    return count($dateien);
}

function tzdb_zeilen(PDO $pdo, int $id): int
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM kern_trainingszeiten WHERE id = ?');
    $s->execute([$id]);
    return (int) $s->fetchColumn();
}

function tzdb_protokoll(PDO $pdo, int $id): array
{
    $s = $pdo->prepare('SELECT feld, alter_wert, neuer_wert, benutzer FROM kern_trainingszeiten_protokoll WHERE trainingszeit_id = ? ORDER BY id');
    $s->execute([$id]);
    return $s->fetchAll();
}

$basis = ['wochentag' => '2', 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'DB-Testhalle', 'mannschaft_id' => ''];

$ergebnisse = [];
function tzdb_fall(string $name, callable $fall): bool
{
    echo 'Test: ' . $name . "\n";
    try {
        $fall();
        echo 'BESTANDEN: ' . $name . "\n";
        return true;
    } catch (Throwable $e) {
        echo 'FEHLGESCHLAGEN: ' . $name . "\n    Grund: " . $e->getMessage() . "\n";
        return false;
    }
}

$pdo = null;
$konfigOrdner = null;
try {
    $pdo = new PDO(
        'mysql:host=' . $zugang['VC_TEST_DB_HOST'] . ';dbname=' . $zugang['VC_TEST_DB_NAME'] . ';charset=utf8mb4',
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    echo 'Migrationen angewendet: ' . tzdb_migrationen($pdo, $repo . '/db/migrations') . " Dateien.\n";
    $konfigOrdner = tzdb_konfig_ordner($zugang['VC_TEST_DB_HOST'], $zugang['VC_TEST_DB_NAME'], $zugang['VC_TEST_DB_USER'], $zugang['VC_TEST_DB_PASS']);
    putenv('VC_CONFIG_DIR=' . $konfigOrdner);
} catch (Throwable $e) {
    fwrite(STDERR, 'ABBRUCH beim Vorbereiten: ' . get_class($e) . "\n");
    if ($konfigOrdner !== null) {
        tzdb_konfig_entfernen($konfigOrdner);
    }
    exit(1);
}
register_shutdown_function(static function () use (&$konfigOrdner): void {
    if ($konfigOrdner !== null) {
        tzdb_konfig_entfernen($konfigOrdner);
    }
});

$ergebnisse[] = tzdb_fall('Anlegen speichert und Protokoll hat je Feld eine Zeile mit leerem alten Wert', function () use ($pdo, $basis): void {
    $r = kern_trainingszeiten_anlegen($basis, 'Testkonto');
    tzdb_pruefe($r['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $id = (int) $r['id'];
    tzdb_pruefe(tzdb_zeilen($pdo, $id) === 1, 'Zeile nicht in der Datenbank');
    $p = tzdb_protokoll($pdo, $id);
    tzdb_pruefe(count($p) === 5, 'Erwartet 5 Protokollzeilen, gefunden: ' . count($p));
    foreach ($p as $z) {
        tzdb_pruefe($z['alter_wert'] === null && $z['benutzer'] === 'Testkonto', 'Protokollzeile beim Anlegen fehlerhaft');
    }
});

$ergebnisse[] = tzdb_fall('Ueberschneidung wird gespeichert und als Warnung geliefert', function () use ($pdo, $basis): void {
    $erste = kern_trainingszeiten_anlegen($basis, 'Testkonto');
    tzdb_pruefe($erste['ok'] === true, 'Vorbereitung fehlgeschlagen');
    $zweite = kern_trainingszeiten_anlegen(array_merge($basis, ['beginn' => '18:30', 'ende' => '20:00']), 'Testkonto');
    tzdb_pruefe($zweite['ok'] === true, 'Ueberschneidung wurde blockiert, soll nur warnen: ' . implode(' ', $zweite['fehler']));
    tzdb_pruefe(is_array($zweite['warnungen']) && count($zweite['warnungen']) >= 1, 'Keine Warnung bei Ueberschneidung');
    tzdb_pruefe(tzdb_zeilen($pdo, (int) $zweite['id']) === 1, 'Die ueberschneidende Zeit wurde nicht gespeichert');
});

$ergebnisse[] = tzdb_fall('Aenderung schreibt Protokollzeile mit altem und neuem Wert', function () use ($pdo, $basis): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Aenderungshalle']), 'Testkonto');
    tzdb_pruefe($r['ok'] === true, 'Vorbereitung fehlgeschlagen');
    $id = (int) $r['id'];
    $a = kern_trainingszeiten_aendern($id, array_merge($basis, ['ort' => 'Neue Halle']), 'Anderer Testnutzer');
    tzdb_pruefe($a['ok'] === true, 'Aendern fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $p = tzdb_protokoll($pdo, $id);
    $letzte = $p[count($p) - 1];
    tzdb_pruefe($letzte['feld'] === 'ort' && $letzte['alter_wert'] === 'Aenderungshalle' && $letzte['neuer_wert'] === 'Neue Halle', 'Protokollzeile zur Aenderung falsch');
    tzdb_pruefe($letzte['benutzer'] === 'Anderer Testnutzer', 'Benutzer im Protokoll falsch');
});

$ergebnisse[] = tzdb_fall('Archivieren: nicht mehr aktiv, lesbar, Protokoll; Aendern wird abgelehnt', function () use ($pdo, $basis): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Archivhalle']), 'Testkonto');
    $id = (int) $r['id'];
    $a = kern_trainingszeiten_archivieren($id, 'Testkonto');
    tzdb_pruefe($a['ok'] === true, 'Archivieren fehlgeschlagen: ' . implode(' ', $a['fehler']));
    tzdb_pruefe($pdo->query('SELECT archiviert_am IS NOT NULL FROM kern_trainingszeiten WHERE id = ' . $id)->fetchColumn() == 1, 'archiviert_am nicht gesetzt');
    tzdb_pruefe(tzdb_zeilen($pdo, $id) === 1, 'Archivieren hat die Zeile entfernt');
    $aktiv = kern_trainingszeiten_liste(false) ?? [];
    tzdb_pruefe(!in_array($id, array_column($aktiv, 'id'), true), 'Archivierte Zeit steht noch in der aktiven Liste');
    $archiv = kern_trainingszeiten_liste(true) ?? [];
    tzdb_pruefe(in_array($id, array_column($archiv, 'id'), true), 'Archivierte Zeit fehlt im Archiv');
    $lesen = kern_trainingszeiten_lesen($id);
    tzdb_pruefe($lesen['zeit']['archiviert'] === true, 'Archivierte Zeit ist nicht lesbar oder nicht als archiviert markiert');
    $ae = kern_trainingszeiten_aendern($id, array_merge($basis, ['ort' => 'Nochmal']), 'Testkonto');
    tzdb_pruefe($ae['ok'] === false, 'Archivierte Zeit wurde geaendert');
    $letzte = tzdb_protokoll($pdo, $id);
    $letzte = $letzte[count($letzte) - 1];
    tzdb_pruefe($letzte['feld'] === 'archiviert_am' && $letzte['neuer_wert'] === 'archiviert', 'Protokoll zum Archivieren fehlt');
});

$ergebnisse[] = tzdb_fall('Wiederherstellen: wieder aktiv, Protokoll', function () use ($pdo, $basis): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Wiederhalle']), 'Testkonto');
    $id = (int) $r['id'];
    kern_trainingszeiten_archivieren($id, 'Testkonto');
    $w = kern_trainingszeiten_wiederherstellen($id, 'Testkonto');
    tzdb_pruefe($w['ok'] === true, 'Wiederherstellen fehlgeschlagen: ' . implode(' ', $w['fehler']));
    tzdb_pruefe(in_array($id, array_column(kern_trainingszeiten_liste(false) ?? [], 'id'), true), 'Wiederhergestellte Zeit ist nicht aktiv');
    $p = tzdb_protokoll($pdo, $id);
    $letzte = $p[count($p) - 1];
    tzdb_pruefe($letzte['alter_wert'] === 'archiviert' && $letzte['neuer_wert'] === 'aktiv', 'Protokoll zum Wiederherstellen fehlt');
});

$ergebnisse[] = tzdb_fall('Protokoll in derselben Transaktion: schlaegt das Protokoll fehl, entsteht keine Trainingszeit', function () use ($pdo, $basis): void {
    $pdo->exec("CREATE TRIGGER tzdb_protokoll_blockieren BEFORE INSERT ON kern_trainingszeiten_protokoll FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Test: Protokoll blockiert'");
    try {
        $ort = 'Transaktionshalle';
        $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => $ort]), 'Testkonto');
        tzdb_pruefe($r['ok'] === false, 'Anlegen ist trotz fehlgeschlagenem Protokoll gelungen');
        $s = $pdo->prepare('SELECT COUNT(*) FROM kern_trainingszeiten WHERE ort = ?');
        $s->execute([$ort]);
        tzdb_pruefe((int) $s->fetchColumn() === 0, 'Trainingszeit ohne Protokoll gespeichert (Transaktion nicht gemeinsam)');
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS tzdb_protokoll_blockieren');
    }
});

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn (bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "Datenbanktests Trainingszeiten NICHT bestanden.\n";
    exit(1);
}
echo "Alle Datenbanktests Trainingszeiten bestanden.\n";
exit(0);
