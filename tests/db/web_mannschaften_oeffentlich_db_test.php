<?php
declare(strict_types=1);

/*
 * Datenbanktest Lesepfad oeffentliche Mannschaften (M4-05, Entscheidung E-28). Eigentuemer: Kern.
 * Aufruf: php tests/db/web_mannschaften_oeffentlich_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Dateiname: Die Workflow-Schleife (tests/db/*.php) laeuft alphabetisch. Dieser Test kommt nach den personen_*-Tests
 * und verlangt das vorhandene Schema. Er legt keine Tabellen an und loescht nichts.
 * Nur erfundene Beispieldaten mit Zufallsanteil. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
 * Grenze: Der Test laeuft mit dem Testkonto (Vollrechte). Das Leserecht von vc_web wird hier nicht geprueft;
 * es steht in deploy/rechte/2026-12-26_mannschaften_web.sql (Vergabe durch den Projektinhaber).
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

/* Temporaeres Konfigurationsverzeichnis mit admin-db.env und web-db.env (gleiches Testkonto). Rueckgabe: Pfad. */
function test_konfig_ordner(string $host, string $name, string $user, string $pass): string
{
    $ordner = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vc-mtest-web-' . bin2hex(random_bytes(6));
    if (!mkdir($ordner, 0700)) {
        throw new RuntimeException('Temporaeres Konfigurationsverzeichnis konnte nicht angelegt werden.');
    }
    $inhalt = 'DB_HOST=' . test_ini_wert($host) . "\n"
        . 'DB_NAME=' . test_ini_wert($name) . "\n"
        . 'DB_USER=' . test_ini_wert($user) . "\n"
        . 'DB_PASS=' . test_ini_wert($pass) . "\n";
    foreach (['admin-db.env', 'web-db.env'] as $datei) {
        if (file_put_contents($ordner . '/' . $datei, $inhalt) === false) {
            throw new RuntimeException($datei . ' konnte nicht geschrieben werden.');
        }
        chmod($ordner . '/' . $datei, 0600);
    }
    return $ordner;
}

function test_konfig_entfernen(string $ordner): void
{
    foreach (glob($ordner . '/*') ?: [] as $datei) {
        @unlink($datei);
    }
    @rmdir($ordner);
}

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
    $suche = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $suche->execute(['kern_mannschaften']);
    if ((int) $suche->fetchColumn() === 0) {
        throw new RuntimeException('Tabelle kern_mannschaften fehlt. Die Schema-Tests muessen vorher laufen.');
    }
    $konfigOrdner = test_konfig_ordner(
        $zugang['VC_TEST_DB_HOST'],
        $zugang['VC_TEST_DB_NAME'],
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS']
    );
    putenv('VC_CONFIG_DIR=' . $konfigOrdner);
} catch (PDOException $e) {
    fwrite(STDERR, 'ABBRUCH beim Vorbereiten: Datenbankfehler, SQLSTATE ' . $e->getCode() . ". Verbindung und Rechte pruefen.\n");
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
$nameAlpha = 'Testmannschaft Oeffentlich Alpha ' . $suffix;
$nameBeta = 'Testmannschaft Oeffentlich Beta ' . $suffix;
$nameGamma = 'Testmannschaft Oeffentlich Gamma ' . $suffix;
$ids = ['alpha' => 0, 'beta' => 0, 'gamma' => 0];
$ergebnisse = [];

$ergebnisse[] = test_fall('Anlegen dreier Mannschaften; Beta wird deaktiviert', function () use (&$ids, $nameAlpha, $nameBeta, $nameGamma): void {
    // Gamma zuerst angelegt, damit die Sortierung nach Name (nicht nach Anlage) geprueft wird.
    $g = kern_mannschaften_anlegen($nameGamma, 'Testkonto');
    pruefe($g['ok'] === true, 'Gamma konnte nicht angelegt werden: ' . implode(' ', $g['fehler']));
    $ids['gamma'] = (int) $g['id'];
    $a = kern_mannschaften_anlegen($nameAlpha, 'Testkonto');
    pruefe($a['ok'] === true, 'Alpha konnte nicht angelegt werden: ' . implode(' ', $a['fehler']));
    $ids['alpha'] = (int) $a['id'];
    $b = kern_mannschaften_anlegen($nameBeta, 'Testkonto');
    pruefe($b['ok'] === true, 'Beta konnte nicht angelegt werden: ' . implode(' ', $b['fehler']));
    $ids['beta'] = (int) $b['id'];
    $d = kern_mannschaften_aktiv_setzen($ids['beta'], false, 'Testkonto');
    pruefe($d['ok'] === true, 'Beta konnte nicht deaktiviert werden');
});

$ergebnisse[] = test_fall('Oeffentliche Liste: nur aktive, nach Name sortiert, nur Name und Aktiv-Flag', function () use ($nameAlpha, $nameBeta, $nameGamma): void {
    $liste = kern_mannschaften_liste_oeffentlich();
    pruefe($liste !== null, 'Lesefehler beim oeffentlichen Lesen');
    $namen = array_column($liste, 'name');
    pruefe(in_array($nameAlpha, $namen, true) && in_array($nameGamma, $namen, true), 'Aktive Mannschaften fehlen in der Liste');
    pruefe(!in_array($nameBeta, $namen, true), 'Deaktivierte Mannschaft erscheint in der Liste');
    $posAlpha = array_search($nameAlpha, $namen, true);
    $posGamma = array_search($nameGamma, $namen, true);
    pruefe(is_int($posAlpha) && is_int($posGamma) && $posAlpha < $posGamma, 'Reihenfolge ist nicht nach Name sortiert');
    foreach ($liste as $zeile) {
        pruefe(array_keys($zeile) === ['name', 'aktiv'], 'Unerwartete Felder im oeffentlichen Lesepfad');
        pruefe($zeile['aktiv'] === true, 'Aktiv-Flag ist nicht wahr bei einer aktiven Mannschaft');
    }
});

$ergebnisse[] = test_fall('Reaktivieren: Beta erscheint wieder', function () use (&$ids, $nameBeta): void {
    $a = kern_mannschaften_aktiv_setzen($ids['beta'], true, 'Testkonto');
    pruefe($a['ok'] === true, 'Beta konnte nicht aktiviert werden');
    $namen = array_column(kern_mannschaften_liste_oeffentlich(), 'name');
    pruefe(in_array($nameBeta, $namen, true), 'Reaktivierte Mannschaft erscheint nicht');
});

// ---------- Zusammenfassung ----------

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn (bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "DB-Tests oeffentliche Mannschaften NICHT bestanden.\n";
    exit(1);
}
echo "Alle DB-Tests oeffentliche Mannschaften bestanden.\n";
exit(0);
