<?php
declare(strict_types=1);

/*
 * Datenbanktests Trainingszeiten (M2-03c). Eigentuemer: Kern.
 * Aufruf: php tests/db/trainingszeiten_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Voraussetzung: eine Test-Datenbank (Name enthaelt "test"). Ist das Trainingszeiten-Schema schon da (z. B. von
 * personen_db_test.php im selben Lauf), loescht der Test nichts. Er arbeitet mit einer eindeutigen Laufkennung je Lauf
 * in den Ortsnamen und bezieht seine Pruefungen nur auf die Zeilen, die er selbst erzeugt. Fehlt das Schema, wendet er
 * db/migrations/ in Dateinamen-Reihenfolge an. Andere Tabellen ohne dieses Schema lassen den Test abbrechen. Er legt nur einen Trigger an, der das Protokoll blockiert, und entfernt ihn am Ende.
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

/*
 * Bereitet die Datenbank vor. Schema vorhanden: keine Zeilen werden geloescht; der Test arbeitet mit eigener Laufkennung.
 * Kein Schema und leere Datenbank: Migrationen anwenden. Andere Tabellen ohne Schema: Abbruch.
 */
function tzdb_vorbereiten(PDO $pdo, string $ordner): string
{
    $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if (stripos($name, 'test') === false) {
        throw new RuntimeException('Der Test laeuft nur auf einer Test-Datenbank (Name muss "test" enthalten).');
    }
    $schema = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kern_trainingszeiten'")->fetchColumn();
    if ($schema === 1) {
        return 'Trainingszeiten-Schema vorhanden, Test legt eigene Zeilen mit Laufkennung an.';
    }
    $tabellen = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn();
    if ($tabellen > 0) {
        throw new RuntimeException('Die Datenbank enthaelt Tabellen, aber kein Trainingszeiten-Schema. Der Test braucht eine leere oder vorbereitete Test-Datenbank.');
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
    return 'Migrationen angewendet: ' . count($dateien) . ' Dateien.';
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

$lauf = bin2hex(random_bytes(4));
$basis = ['wochentag' => '2', 'beginn' => '18:00', 'ende' => '19:30', 'ort' => 'DB-Testhalle ' . $lauf, 'mannschaft_id' => ''];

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
    echo tzdb_vorbereiten($pdo, $repo . '/db/migrations') . "\n";
    $konfigOrdner = tzdb_konfig_ordner($zugang['VC_TEST_DB_HOST'], $zugang['VC_TEST_DB_NAME'], $zugang['VC_TEST_DB_USER'], $zugang['VC_TEST_DB_PASS']);
    putenv('VC_CONFIG_DIR=' . $konfigOrdner);
} catch (Throwable $e) {
    $grund = $e instanceof RuntimeException ? $e->getMessage() : 'Datenbankfehler, Code ' . (string) $e->getCode();
    fwrite(STDERR, 'ABBRUCH beim Vorbereiten: ' . get_class($e) . ': ' . $grund . "\n");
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
    $felder = array_map(static fn (array $z): string => (string) $z['feld'], $p);
    sort($felder);
    tzdb_pruefe($felder === ['beginn', 'ende', 'mannschaft_id', 'ort', 'wochentag'], 'Protokollfelder beim Anlegen weichen ab: ' . implode(', ', $felder));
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

$ergebnisse[] = tzdb_fall('Aenderung schreibt Protokollzeile mit altem und neuem Wert', function () use ($pdo, $basis, $lauf): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Aenderungshalle ' . $lauf]), 'Testkonto');
    tzdb_pruefe($r['ok'] === true, 'Vorbereitung fehlgeschlagen');
    $id = (int) $r['id'];
    $a = kern_trainingszeiten_aendern($id, array_merge($basis, ['ort' => 'Neue Halle']), 'Anderer Testnutzer');
    tzdb_pruefe($a['ok'] === true, 'Aendern fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $p = tzdb_protokoll($pdo, $id);
    $letzte = $p[count($p) - 1];
    tzdb_pruefe($letzte['feld'] === 'ort' && $letzte['alter_wert'] === 'Aenderungshalle ' . $lauf && $letzte['neuer_wert'] === 'Neue Halle', 'Protokollzeile zur Aenderung falsch');
    tzdb_pruefe($letzte['benutzer'] === 'Anderer Testnutzer', 'Benutzer im Protokoll falsch');
});

$ergebnisse[] = tzdb_fall('Archivieren: nicht mehr aktiv, lesbar, Protokoll; Aendern wird abgelehnt', function () use ($pdo, $basis, $lauf): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Archivhalle ' . $lauf]), 'Testkonto');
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

$ergebnisse[] = tzdb_fall('Wiederherstellen: wieder aktiv, Protokoll', function () use ($pdo, $basis, $lauf): void {
    $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Wiederhalle ' . $lauf]), 'Testkonto');
    $id = (int) $r['id'];
    kern_trainingszeiten_archivieren($id, 'Testkonto');
    $w = kern_trainingszeiten_wiederherstellen($id, 'Testkonto');
    tzdb_pruefe($w['ok'] === true, 'Wiederherstellen fehlgeschlagen: ' . implode(' ', $w['fehler']));
    tzdb_pruefe(in_array($id, array_column(kern_trainingszeiten_liste(false) ?? [], 'id'), true), 'Wiederhergestellte Zeit ist nicht aktiv');
    $p = tzdb_protokoll($pdo, $id);
    $letzte = $p[count($p) - 1];
    tzdb_pruefe($letzte['alter_wert'] === 'archiviert' && $letzte['neuer_wert'] === 'aktiv', 'Protokoll zum Wiederherstellen fehlt');
});

$ergebnisse[] = tzdb_fall('Protokoll in derselben Transaktion: schlaegt das Protokoll fehl, bleibt jede Aenderung aus (Anlegen, Aendern, Archivieren)', function () use ($pdo, $basis, $lauf): void {
    $vorlage = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Transaktionsvorlage ' . $lauf]), 'Testkonto');
    tzdb_pruefe($vorlage['ok'] === true, 'Vorbereitung fehlgeschlagen');
    $id = (int) $vorlage['id'];
    $pdo->exec("CREATE TRIGGER tzdb_protokoll_blockieren BEFORE INSERT ON kern_trainingszeiten_protokoll FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Test: Protokoll blockiert'");
    try {
        $r = kern_trainingszeiten_anlegen(array_merge($basis, ['ort' => 'Transaktionshalle ' . $lauf]), 'Testkonto');
        tzdb_pruefe($r['ok'] === false, 'Anlegen gelingt trotz blockiertem Protokoll');
        $s = $pdo->prepare('SELECT COUNT(*) FROM kern_trainingszeiten WHERE ort = ?');
        $s->execute(['Transaktionshalle ' . $lauf]);
        tzdb_pruefe((int) $s->fetchColumn() === 0, 'Anlegen: Trainingszeit ohne Protokoll gespeichert');

        $a = kern_trainingszeiten_aendern($id, array_merge($basis, ['ort' => 'Geaendert']), 'Testkonto');
        tzdb_pruefe($a['ok'] === false, 'Aendern gelingt trotz blockiertem Protokoll');
        $s = $pdo->prepare('SELECT ort FROM kern_trainingszeiten WHERE id = ?');
        $s->execute([$id]);
        tzdb_pruefe($s->fetchColumn() === 'Transaktionsvorlage ' . $lauf, 'Aendern: Aenderung ohne Protokoll gespeichert');

        $ar = kern_trainingszeiten_archivieren($id, 'Testkonto');
        tzdb_pruefe($ar['ok'] === false, 'Archivieren gelingt trotz blockiertem Protokoll');
        tzdb_pruefe($pdo->query('SELECT archiviert_am IS NULL FROM kern_trainingszeiten WHERE id = ' . $id)->fetchColumn() == 1, 'Archivieren: Archivstatus ohne Protokoll gesetzt');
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
