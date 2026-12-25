<?php
declare(strict_types=1);

/*
 * Datenbanktests Mannschaften (M2-03b). Eigentuemer: Kern.
 * Aufruf: php tests/db/personen_mannschaften_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Dateiname: Die Workflow-Schleife (tests/db/*.php) laeuft alphabetisch. personen_db_test.php verlangt eine leere
 * Datenbank und legt das Schema an; dieser Test laeuft danach und akzeptiert das vorhandene Schema. Er loescht nichts.
 * Nur erfundene Beispieldaten. Namen tragen einen Zufallsanteil. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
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
require_once $repo . '/web/kern/mannschaften.php';

// ---------- Hilfsfunktionen ----------

function pruefe(bool $bedingung, string $meldung): void
{
    if (!$bedingung) {
        throw new RuntimeException($meldung);
    }
}

function test_ini_wert(string $wert): string
{
    if (preg_match('/["\r\n]/', $wert) === 1) {
        throw new RuntimeException('VC_TEST_DB_*-Werte duerfen keine Anfuehrungszeichen und keine Zeilenumbrueche enthalten.');
    }
    return '"' . $wert . '"';
}

/* Legt ein temporaeres Konfigurationsverzeichnis mit admin-db.env an. Rueckgabe: Pfad. */
function test_konfig_ordner(string $host, string $name, string $user, string $pass): string
{
    $ordner = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vc-mtest-' . bin2hex(random_bytes(6));
    if (!mkdir($ordner, 0700)) {
        throw new RuntimeException('Temporaeres Konfigurationsverzeichnis konnte nicht angelegt werden.');
    }
    $inhalt = 'DB_HOST=' . test_ini_wert($host) . "\n"
        . 'DB_NAME=' . test_ini_wert($name) . "\n"
        . 'DB_USER=' . test_ini_wert($user) . "\n"
        . 'DB_PASS=' . test_ini_wert($pass) . "\n";
    if (file_put_contents($ordner . '/admin-db.env', $inhalt) === false) {
        throw new RuntimeException('admin-db.env konnte nicht geschrieben werden.');
    }
    chmod($ordner . '/admin-db.env', 0600);
    return $ordner;
}

function test_konfig_entfernen(string $ordner): void
{
    foreach (glob($ordner . '/*') ?: [] as $datei) {
        @unlink($datei);
    }
    @rmdir($ordner);
}

/*
 * Schema: Ist die Datenbank leer, werden alle Migrationen in Dateinamen-Reihenfolge angewendet.
 * Ist sie nicht leer, muessen die Tabellen der Personenbasis und der Mannschaften vorhanden sein.
 */
function test_schema_sicherstellen(PDO $pdo, string $migrationsOrdner): string
{
    $tabellen = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn();
    if ($tabellen === 0) {
        $dateien = glob($migrationsOrdner . '/*.sql') ?: [];
        if ($dateien === []) {
            throw new RuntimeException('Keine Migrationsdateien in db/migrations/ gefunden.');
        }
        sort($dateien, SORT_STRING);
        foreach ($dateien as $datei) {
            $pdo->exec((string) file_get_contents($datei));
        }
        return 'angewendet (' . count($dateien) . ' Migrationsdateien)';
    }
    $fehlend = [];
    foreach (['kern_personen', 'kern_personen_protokoll', 'kern_mannschaften', 'kern_mannschaften_personen'] as $tabelle) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$tabelle]);
        if ((int) $s->fetchColumn() === 0) {
            $fehlend[] = $tabelle;
        }
    }
    if ($fehlend !== []) {
        throw new RuntimeException('Die Datenbank ist nicht leer und enthaelt nicht das erwartete Schema (fehlt: ' . implode(', ', $fehlend) . ').');
    }
    return 'vorhanden';
}

/* Fuehrt einen Testfall aus. Gibt true bei Erfolg zurueck, sonst false (Grund wird ausgegeben). */
function test_fall(string $name, callable $fall): bool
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

function test_person(string $nachname, string $email, string $status, ?string $austrittsdatum = null): int
{
    $r = kern_personen_anlegen(['vorname' => 'Testperson', 'nachname' => $nachname, 'email' => $email, 'telefon' => '', 'mitgliedsstatus' => $status, 'austrittsdatum' => $austrittsdatum ?? ''], 'Testkonto');
    pruefe($r['ok'] === true, 'Person konnte nicht angelegt werden: ' . implode(' ', $r['fehler']));
    return (int) $r['id'];
}

/* Protokollzeilen der Personen zum Feld mannschaft. */
function test_protokoll_mannschaft(PDO $pdo, int $personId): array
{
    $s = $pdo->prepare("SELECT alter_wert, neuer_wert, benutzer FROM kern_personen_protokoll WHERE person_id = ? AND feld = 'mannschaft' ORDER BY id");
    $s->execute([$personId]);
    return $s->fetchAll();
}

// ---------- Vorbereitung ----------

$pdo = null;
$konfigOrdner = null;
try {
    $pdo = new PDO(
        'mysql:host=' . $zugang['VC_TEST_DB_HOST'] . ';dbname=' . $zugang['VC_TEST_DB_NAME'] . ';charset=utf8mb4',
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    echo 'Schema: ' . test_schema_sicherstellen($pdo, $repo . '/db/migrations') . "\n";
    $konfigOrdner = test_konfig_ordner(
        $zugang['VC_TEST_DB_HOST'],
        $zugang['VC_TEST_DB_NAME'],
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS']
    );
    putenv('VC_CONFIG_DIR=' . $konfigOrdner);
} catch (PDOException $e) {
    fwrite(STDERR, 'ABBRUCH beim Vorbereiten: Datenbankfehler, SQLSTATE ' . $e->getCode() . ". Verbindung und Rechte pruefen.\n");
    if ($konfigOrdner !== null) {
        test_konfig_entfernen($konfigOrdner);
    }
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, 'ABBRUCH beim Vorbereiten: ' . $e->getMessage() . "\n");
    if ($konfigOrdner !== null) {
        test_konfig_entfernen($konfigOrdner);
    }
    exit(1);
}
register_shutdown_function(static function () use (&$konfigOrdner): void {
    if ($konfigOrdner !== null) {
        test_konfig_entfernen($konfigOrdner);
    }
});

// ---------- Testfaelle ----------

$suffix = bin2hex(random_bytes(3));
$nameA = 'Testmannschaft Alpha ' . $suffix;
$nameB = 'Testmannschaft Beta ' . $suffix;
$ids = ['a' => 0, 'b' => 0, 'p1' => 0, 'p2' => 0];
$ergebnisse = [];

$ergebnisse[] = test_fall('Anlegen, Liste und Lesen', function () use (&$ids, $nameA, $pdo): void {
    $r = kern_mannschaften_anlegen($nameA, 'Testkonto');
    pruefe($r['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $ids['a'] = (int) $r['id'];
    $l = kern_mannschaften_lesen($ids['a']);
    pruefe($l['ok'] === true && $l['mannschaft'] !== null && $l['mannschaft']['name'] === $nameA, 'Lesen liefert nicht den angelegten Namen');
    pruefe((int) $l['mannschaft']['aktiv'] === 1, 'Neue Mannschaft ist nicht aktiv');
    $liste = kern_mannschaften_liste();
    pruefe($liste !== null && in_array($ids['a'], array_map(static fn (array $z): int => (int) $z['id'], $liste), true), 'Mannschaft fehlt in der Liste');
});

$ergebnisse[] = test_fall('Dublette wird abgelehnt (andere Schreibweise)', function () use ($nameA): void {
    $r = kern_mannschaften_anlegen(' ' . strtolower($nameA) . ' ', 'Testkonto');
    pruefe($r['ok'] === false, 'Doppelte Mannschaft wurde angelegt');
    pruefe($r['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_DUBLETTE], 'Meldung ist nicht die Dublettenmeldung');
});

$ergebnisse[] = test_fall('Anlegen einer zweiten Mannschaft und Umbenennen', function () use (&$ids, $nameB, $pdo): void {
    $r = kern_mannschaften_anlegen($nameB, 'Testkonto');
    pruefe($r['ok'] === true, 'Zweite Mannschaft konnte nicht angelegt werden');
    $ids['b'] = (int) $r['id'];
    $u = kern_mannschaften_umbenennen($ids['b'], $nameB . ' neu', 'Testkonto');
    pruefe($u['ok'] === true, 'Umbenennen fehlgeschlagen: ' . implode(' ', $u['fehler']));
    $l = kern_mannschaften_lesen($ids['b']);
    pruefe($l['mannschaft']['name'] === $nameB . ' neu', 'Neuer Name steht nicht in der Datenbank');
});

$ergebnisse[] = test_fall('Umbenennen auf vorhandenen Namen wird abgelehnt', function () use (&$ids, $nameA): void {
    $u = kern_mannschaften_umbenennen($ids['b'], $nameA, 'Testkonto');
    pruefe($u['ok'] === false && $u['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_DUBLETTE], 'Umbenennen auf vorhandenen Namen wurde nicht abgelehnt');
});

$ergebnisse[] = test_fall('Deaktivieren und Aktivieren', function () use (&$ids, $pdo): void {
    $d = kern_mannschaften_aktiv_setzen($ids['b'], false, 'Testkonto');
    pruefe($d['ok'] === true, 'Deaktivieren fehlgeschlagen');
    pruefe((int) kern_mannschaften_lesen($ids['b'])['mannschaft']['aktiv'] === 0, 'Mannschaft ist nach Deaktivieren noch aktiv');
    $a = kern_mannschaften_aktiv_setzen($ids['b'], true, 'Testkonto');
    pruefe($a['ok'] === true, 'Aktivieren fehlgeschlagen');
    pruefe((int) kern_mannschaften_lesen($ids['b'])['mannschaft']['aktiv'] === 1, 'Mannschaft ist nach Aktivieren nicht aktiv');
});

$ergebnisse[] = test_fall('Person zuordnen: Verweis, keine Kopie der Personendaten', function () use (&$ids, $pdo, $suffix): void {
    $ids['p1'] = test_person('Zuordnung' . $suffix, 'zuordnung' . $suffix . '@example.test', 'aktiv');
    $vorher = kern_personen_lesen($ids['p1'])['person'];
    $z = kern_mannschaften_zuordnen($ids['a'], $ids['p1'], 'Testkonto');
    pruefe($z['ok'] === true, 'Zuordnen fehlgeschlagen: ' . implode(' ', $z['fehler']));
    $personen = kern_mannschaften_personen($ids['a']);
    pruefe($personen !== null && count($personen) === 1 && (int) $personen[0]['id'] === $ids['p1'], 'Person fehlt in der Mannschaft');
    $nachher = kern_personen_lesen($ids['p1'])['person'];
    pruefe($vorher === $nachher, 'Zuordnung hat Personendaten veraendert');
    $spalten = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kern_mannschaften_personen' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_COLUMN);
    pruefe($spalten === ['mannschaft_id', 'person_id', 'zugeordnet_am'], 'Zuordnungstabelle enthaelt Kopien von Personendaten: ' . implode(', ', $spalten));
});

$ergebnisse[] = test_fall('Doppelte Zuordnung wird abgelehnt', function () use (&$ids): void {
    $z = kern_mannschaften_zuordnen($ids['a'], $ids['p1'], 'Testkonto');
    pruefe($z['ok'] === false && $z['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_DOPPELT], 'Doppelte Zuordnung wurde nicht abgelehnt');
});

$ergebnisse[] = test_fall('Eine Person in mehreren Mannschaften; Zuordnung auf der Personenseite sichtbar', function () use (&$ids, $pdo): void {
    $z = kern_mannschaften_zuordnen($ids['b'], $ids['p1'], 'Testkonto');
    pruefe($z['ok'] === true, 'Zweite Zuordnung fehlgeschlagen: ' . implode(' ', $z['fehler']));
    $von = kern_mannschaften_von_person($ids['p1']);
    pruefe($von !== null && count($von) === 2, 'Person ist nicht in zwei Mannschaften');
    $protokoll = test_protokoll_mannschaft($pdo, $ids['p1']);
    pruefe(count($protokoll) === 2 && $protokoll[0]['neuer_wert'] === $GLOBALS['nameA'] && $protokoll[0]['alter_wert'] === null, 'Protokoll der ersten Zuordnung fehlt oder ist falsch');
});

$ergebnisse[] = test_fall('Inaktive Mannschaft behaelt Zuordnungen', function () use (&$ids): void {
    $d = kern_mannschaften_aktiv_setzen($ids['b'], false, 'Testkonto');
    pruefe($d['ok'] === true, 'Deaktivieren fehlgeschlagen');
    $von = kern_mannschaften_von_person($ids['p1']);
    pruefe($von !== null && count($von) === 2, 'Zuordnung ging bei Deaktivierung verloren');
    kern_mannschaften_aktiv_setzen($ids['b'], true, 'Testkonto');
});

$ergebnisse[] = test_fall('Entfernen: Person bleibt, Zuordnung und Protokoll', function () use (&$ids, $pdo): void {
    $e = kern_mannschaften_entfernen($ids['a'], $ids['p1'], 'Testkonto');
    pruefe($e['ok'] === true, 'Entfernen fehlgeschlagen: ' . implode(' ', $e['fehler']));
    $von = kern_mannschaften_von_person($ids['p1']);
    pruefe($von !== null && count($von) === 1 && (int) $von[0]['id'] === $ids['b'], 'Nur die verbleibende Mannschaft soll stehen');
    pruefe(kern_mannschaften_personen($ids['a']) === [], 'Person steht noch in der Mannschaft');
    pruefe(kern_personen_lesen($ids['p1'])['person'] !== null, 'Person wurde mit der Zuordnung entfernt');
    $protokoll = test_protokoll_mannschaft($pdo, $ids['p1']);
    $letzte = $protokoll[count($protokoll) - 1];
    pruefe(count($protokoll) === 3 && $letzte['alter_wert'] === $GLOBALS['nameA'] && $letzte['neuer_wert'] === null, 'Protokoll der Entfernung fehlt oder ist falsch');
});

$ergebnisse[] = test_fall('Erneutes Entfernen wird abgelehnt', function () use (&$ids): void {
    $e = kern_mannschaften_entfernen($ids['a'], $ids['p1'], 'Testkonto');
    pruefe($e['ok'] === false && $e['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_NICHT_ZUGEORDNET], 'Erneutes Entfernen wurde nicht abgelehnt');
});

$ergebnisse[] = test_fall('Ausgetretene Person wird nicht zugeordnet', function () use (&$ids, $suffix): void {
    $ids['p2'] = test_person('Austritt' . $suffix, 'austritt' . $suffix . '@example.test', 'ausgetreten', '2025-06-30');
    $z = kern_mannschaften_zuordnen($ids['a'], $ids['p2'], 'Testkonto');
    pruefe($z['ok'] === false && $z['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_PERSON], 'Ausgetretene Person wurde zugeordnet');
});

$ergebnisse[] = test_fall('Unbekannte Person wird nicht zugeordnet', function () use (&$ids): void {
    $z = kern_mannschaften_zuordnen($ids['a'], 999999999, 'Testkonto');
    pruefe($z['ok'] === false && $z['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_PERSON], 'Unbekannte Person wurde zugeordnet');
});

$ergebnisse[] = test_fall('Unbekannte Mannschaft wird nicht zugeordnet', function () use (&$ids): void {
    $z = kern_mannschaften_zuordnen(999999999, $ids['p1'], 'Testkonto');
    pruefe($z['ok'] === false && $z['fehler'] === [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN], 'Unbekannte Mannschaft wurde akzeptiert');
});

// ---------- Zusammenfassung ----------

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn (bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "Datenbanktests Mannschaften NICHT bestanden.\n";
    exit(1);
}
echo "Alle Datenbanktests Mannschaften bestanden.\n";
exit(0);
