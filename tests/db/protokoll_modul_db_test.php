<?php
declare(strict_types=1);

/*
 * Datenbanktest Aenderungsprotokoll Modul-Freischaltung (Asana M4-02, Entscheidung E-25 in docs/ENTSCHEIDUNGEN.md).
 * Aufruf: php tests/db/protokoll_modul_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Dateiname: Die Workflow-Schleife laeuft alphabetisch. Dieser Test liegt nach personen_*, damit er
 * personen_db_test.php (verlangt eine leere Datenbank) nicht vorwegnimmt. Er akzeptiert das vorhandene Schema und loescht nichts.
 * Nur ein Zufalls-Modul (Kennung dbt plus Zufallsanteil) wird angelegt. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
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
require_once $repo . '/web/kern/module.php';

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

/* Temporaeres Konfigurationsverzeichnis mit admin-db.env (fuer kern_benutzer_pdo). Rueckgabe: Pfad. */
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
 * Ist sie nicht leer, muessen die Tabellen der Modulschnittstelle und des Protokolls vorhanden sein.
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
    foreach (['kern_module_freischaltung', 'kern_module_protokoll'] as $tabelle) {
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

/* Fuehrt einen Testfall aus. true bei Erfolg, sonst false (Grund wird ausgegeben). */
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

/* Protokollzeilen eines Moduls, aelteste zuerst. */
function test_protokoll(PDO $pdo, string $modul): array
{
    $s = $pdo->prepare('SELECT modul, alter_wert, neuer_wert, benutzer FROM kern_module_protokoll WHERE modul = ? ORDER BY id');
    $s->execute([$modul]);
    return $s->fetchAll();
}

/* Aktueller Wert der Freischaltung: '1', '0' oder null (keine Zeile). */
function test_freischaltung(PDO $pdo, string $modul): ?string
{
    $s = $pdo->prepare('SELECT aktiv FROM kern_module_freischaltung WHERE modul = ?');
    $s->execute([$modul]);
    $wert = $s->fetchColumn();
    return $wert === false ? null : (string) $wert;
}

// ---------- Vorbereitung ----------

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

$modul = 'dbt' . bin2hex(random_bytes(4));
// Register nur fuer diesen Test (die Funktion nimmt das Register als Parameter).
$register = [[
    'id' => $modul,
    'name' => 'DB-Test ' . $modul,
    'menue' => [],
    'rechte' => [],
    'tabellen' => [],
    'einstellungen' => [],
]];
$ergebnisse = [];

$ergebnisse[] = test_fall('Aktivieren ohne Zeile: Freischaltung und Protokoll in einem Schritt', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_freischaltung_setzen($modul, true, 'Testkonto', false, $register);
    pruefe($r['ok'] === true, 'Speichern fehlgeschlagen: ' . implode(' ', $r['fehler']));
    pruefe(test_freischaltung($pdo, $modul) === '1', 'Freischaltung ist nicht aktiv');
    $p = test_protokoll($pdo, $modul);
    pruefe(count($p) === 1, 'Erwartet 1 Protokollzeile, gefunden: ' . count($p));
    pruefe($p[0]['alter_wert'] === null, 'alter_wert muss NULL sein (keine Zeile vorher)');
    pruefe((string) $p[0]['neuer_wert'] === '1', 'neuer_wert muss 1 sein');
    pruefe($p[0]['benutzer'] === 'Testkonto', 'Benutzer fehlt oder ist falsch');
});

$ergebnisse[] = test_fall('Deaktivieren: Protokoll mit altem Wert 1 und neuem Wert 0', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_freischaltung_setzen($modul, false, 'Testkonto', true, $register);
    pruefe($r['ok'] === true, 'Speichern fehlgeschlagen: ' . implode(' ', $r['fehler']));
    pruefe(test_freischaltung($pdo, $modul) === '0', 'Freischaltung ist nicht deaktiviert');
    $p = test_protokoll($pdo, $modul);
    pruefe(count($p) === 2, 'Erwartet 2 Protokollzeilen, gefunden: ' . count($p));
    pruefe((string) $p[1]['alter_wert'] === '1' && (string) $p[1]['neuer_wert'] === '0', 'Alter und neuer Wert der Deaktivierung sind falsch');
});

$ergebnisse[] = test_fall('Veralteter Stand: keine Aenderung, keine Protokollzeile', function () use ($pdo, $modul, $register): void {
    // Angezeigt war "aktiv", die Zeile ist aber bereits deaktiviert.
    $r = vc_modul_freischaltung_setzen($modul, false, 'Testkonto', true, $register);
    pruefe($r['ok'] === false, 'Veralteter Stand wurde gespeichert');
    pruefe($r['fehler'] === [VC_MODUL_STAND_MELDUNG], 'Meldung bei veraltetem Stand ist falsch');
    pruefe(test_freischaltung($pdo, $modul) === '0', 'Freischaltung wurde trotz Abweichung veraendert');
    pruefe(count(test_protokoll($pdo, $modul)) === 2, 'Protokoll wurde trotz Abweichung ergaenzt');
});

$ergebnisse[] = test_fall('Gleicher Zielzustand wird vor dem Schreiben abgelehnt', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_freischaltung_setzen($modul, false, 'Testkonto', false, $register);
    pruefe($r['ok'] === false, 'Gleicher Zielzustand wurde akzeptiert');
    pruefe(count(test_protokoll($pdo, $modul)) === 2, 'Protokoll wurde ohne Aenderung ergaenzt');
});

$ergebnisse[] = test_fall('Ohne Anmeldung: keine Aenderung, keine Protokollzeile', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_freischaltung_setzen($modul, true, null, false, $register);
    pruefe($r['ok'] === false, 'Ohne Anmeldung wurde gespeichert');
    pruefe(count(test_protokoll($pdo, $modul)) === 2, 'Protokoll wurde ohne Anmeldung ergaenzt');
});

$ergebnisse[] = test_fall('Nicht registriertes Modul: keine Aenderung, keine Protokollzeile', function () use ($pdo, $register): void {
    $fremd = 'fremd' . bin2hex(random_bytes(3));
    $r = vc_modul_freischaltung_setzen($fremd, true, 'Testkonto', false, $register);
    pruefe($r['ok'] === false, 'Nicht registriertes Modul wurde gespeichert');
    pruefe(test_freischaltung($pdo, $fremd) === null, 'Zeile fuer nicht registriertes Modul angelegt');
    pruefe(test_protokoll($pdo, $fremd) === [], 'Protokoll fuer nicht registriertes Modul angelegt');
});

// Schreibfehler (E-25, Konzept Abschnitt 5, Punkt 4): Die Protokollzeile schlaegt fehl, nachdem die Freischaltung
// in derselben Transaktion schon geaendert wurde. Erwartet: Rueckmeldung "nicht gespeichert", Rollback, keine Protokollzeile.
// Ausloeser: ein Benutzerkonto mit 200 Zeichen (Spalte benutzer ist VARCHAR(128)). Im strikten SQL-Modus bricht der INSERT ab.
$ergebnisse[] = test_fall('Protokollschreibung schlaegt fehl: Rueckmeldung, Rollback, keine Aenderung', function () use ($pdo, $modul, $register): void {
    pruefe(test_freischaltung($pdo, $modul) === '0', 'Ausgangslage falsch: Freischaltung ist nicht deaktiviert');
    $vorher = count(test_protokoll($pdo, $modul));
    $r = vc_modul_freischaltung_setzen($modul, true, str_repeat('x', 200), false, $register);
    pruefe($r['ok'] === false, 'Fehlgeschlagenes Protokoll wurde als gespeichert gemeldet');
    pruefe($r['fehler'] === ['Die Freischaltung konnte nicht gespeichert werden.'], 'Rueckmeldung bei Protokollfehler ist falsch');
    pruefe(test_freischaltung($pdo, $modul) === '0', 'Freischaltung wurde trotz Protokollfehler veraendert (Rollback fehlt)');
    pruefe(count(test_protokoll($pdo, $modul)) === $vorher, 'Protokollzeile trotz Fehler angelegt');
});

// ---------- Zusammenfassung ----------

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn (bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "Datenbanktest Protokoll Modul-Freischaltung NICHT bestanden.\n";
    exit(1);
}
echo "Datenbanktest Protokoll Modul-Freischaltung bestanden.\n";
exit(0);
