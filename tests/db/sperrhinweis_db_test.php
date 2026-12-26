<?php
declare(strict_types=1);

/*
 * Datenbanktest Sperr-Hinweis je Modul (Asana M4-02, Entscheidung E-26; Aenderungsprotokoll E-25).
 * Aufruf: php tests/db/sperrhinweis_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Dateiname: Die Workflow-Schleife laeuft alphabetisch. Dieser Test liegt nach protokoll_modul_db_test.php.
 * Er akzeptiert das vorhandene Schema (Migration 0018 muss angewendet sein) und loescht keine Tabellen.
 * Nur ein Zufalls-Modul (Kennung dbs plus Zufallsanteil) wird angelegt. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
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
 * Ist sie nicht leer, muessen die Spalten der Migration 0018 vorhanden sein.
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
    foreach ([['kern_module_freischaltung', 'sperrhinweis'], ['kern_module_protokoll', 'alt_text'], ['kern_module_protokoll', 'neu_text']] as [$tabelle, $spalte]) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $s->execute([$tabelle, $spalte]);
        if ((int) $s->fetchColumn() === 0) {
            $fehlend[] = $tabelle . '.' . $spalte;
        }
    }
    if ($fehlend !== []) {
        throw new RuntimeException('Schema unvollstaendig, Migration 0018 pruefen (fehlende Spalten: ' . implode(', ', $fehlend) . ').');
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

/* Zeile der Freischaltung: ['aktiv' => ..., 'sperrhinweis' => ...] oder null (keine Zeile). */
function test_zeile(PDO $pdo, string $modul): ?array
{
    $s = $pdo->prepare('SELECT aktiv, sperrhinweis FROM kern_module_freischaltung WHERE modul = ?');
    $s->execute([$modul]);
    $zeile = $s->fetch();
    return $zeile === false ? null : $zeile;
}

/* Protokollzeilen eines Moduls, aelteste zuerst. */
function test_protokoll(PDO $pdo, string $modul): array
{
    $s = $pdo->prepare('SELECT alter_wert, neuer_wert, alt_text, neu_text, benutzer FROM kern_module_protokoll WHERE modul = ? ORDER BY id');
    $s->execute([$modul]);
    return $s->fetchAll();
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

$modul = 'dbs' . bin2hex(random_bytes(4));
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

$ergebnisse[] = test_fall('Neuer Hinweis ohne Zeile: Zeile mit aktiv 0, Protokoll mit altem NULL und neuem Text', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_sperrhinweis_setzen($modul, 'Gesperrt bis Klärung', '', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Speichern fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $z = test_zeile($pdo, $modul);
    pruefe($z !== null && (string) $z['aktiv'] === '0', 'Zeile fehlt oder ist nicht deaktiviert');
    pruefe($z['sperrhinweis'] === 'Gesperrt bis Klärung', 'Sperr-Hinweis wurde nicht in der Spalte gespeichert');
    $p = test_protokoll($pdo, $modul);
    pruefe(count($p) === 1, 'Erwartet 1 Protokollzeile, gefunden: ' . count($p));
    pruefe($p[0]['alter_wert'] === null, 'alter_wert muss NULL sein (Zeile neu angelegt)');
    pruefe((string) $p[0]['neuer_wert'] === '0', 'neuer_wert muss 0 sein (Freischaltung unveraendert)');
    pruefe($p[0]['alt_text'] === null, 'alt_text muss NULL sein (vorher kein Text)');
    pruefe($p[0]['neu_text'] === 'Gesperrt bis Klärung', 'neu_text fehlt oder ist falsch');
    pruefe($p[0]['benutzer'] === 'Testkonto', 'Benutzer fehlt oder ist falsch');
});

$ergebnisse[] = test_fall('Lesen liefert den Hinweis aus der Spalte', function () use ($modul, $pdo): void {
    $lesen = vc_modul_sperrhinweise_lesen(static fn (string $datei): PDO => $pdo);
    pruefe($lesen !== null, 'Lesefehler');
    pruefe(($lesen[$modul] ?? null) === 'Gesperrt bis Klärung', 'Gelesener Hinweis stimmt nicht');
});

$ergebnisse[] = test_fall('Textaenderung: Protokoll mit altem und neuem Text, Freischaltung unveraendert', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_sperrhinweis_setzen($modul, 'Neuer Text', 'Gesperrt bis Klärung', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Speichern fehlgeschlagen: ' . implode(' ', $r['fehler']));
    pruefe(test_zeile($pdo, $modul)['sperrhinweis'] === 'Neuer Text', 'Spalte nicht aktualisiert');
    $p = test_protokoll($pdo, $modul);
    pruefe(count($p) === 2, 'Erwartet 2 Protokollzeilen, gefunden: ' . count($p));
    pruefe((string) $p[1]['alter_wert'] === '0' && (string) $p[1]['neuer_wert'] === '0', 'Freischaltungswerte der Textaenderung sind falsch');
    pruefe($p[1]['alt_text'] === 'Gesperrt bis Klärung' && $p[1]['neu_text'] === 'Neuer Text', 'alt_text oder neu_text falsch');
});

$ergebnisse[] = test_fall('Gleicher Text: keine Schreibung, keine Protokollzeile', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_sperrhinweis_setzen($modul, 'Neuer Text', 'Neuer Text', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Gleicher Text meldet Fehler');
    pruefe(count(test_protokoll($pdo, $modul)) === 2, 'Protokollzeile ohne Textaenderung angelegt');
});

$ergebnisse[] = test_fall('Leerer Text entfernt den Hinweis, Protokoll mit neu_text NULL', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_sperrhinweis_setzen($modul, '   ', 'Neuer Text', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Entfernen fehlgeschlagen: ' . implode(' ', $r['fehler']));
    pruefe(test_zeile($pdo, $modul)['sperrhinweis'] === null, 'Spalte ist nach dem Leeren nicht NULL');
    $p = test_protokoll($pdo, $modul);
    pruefe(count($p) === 3, 'Erwartet 3 Protokollzeilen, gefunden: ' . count($p));
    pruefe($p[2]['alt_text'] === 'Neuer Text' && $p[2]['neu_text'] === null, 'alt_text oder neu_text beim Entfernen falsch');
});

$ergebnisse[] = test_fall('Aktivieren aendert den Hinweis nicht (E-26), Protokoll des Schalters ohne Text', function () use ($pdo, $modul, $register): void {
    $r = vc_modul_sperrhinweis_setzen($modul, 'Hinweis fuer Aktivierung', '', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Speichern fehlgeschlagen');
    $schalt = vc_modul_freischaltung_setzen($modul, true, 'Testkonto', false, $register);
    pruefe($schalt['ok'] === true, 'Aktivieren fehlgeschlagen: ' . implode(' ', $schalt['fehler']));
    $z = test_zeile($pdo, $modul);
    pruefe((string) $z['aktiv'] === '1', 'Freischaltung ist nicht aktiv');
    pruefe($z['sperrhinweis'] === 'Hinweis fuer Aktivierung', 'Aktivieren hat den Sperr-Hinweis veraendert');
    $p = test_protokoll($pdo, $modul);
    $letzte = $p[count($p) - 1];
    pruefe((string) $letzte['alter_wert'] === '0' && (string) $letzte['neuer_wert'] === '1', 'Schalter-Protokoll: Werte falsch');
    pruefe($letzte['alt_text'] === null && $letzte['neu_text'] === null, 'Schalter-Protokoll enthaelt Text');
});

$ergebnisse[] = test_fall('Zu langer Text (256 Zeichen): keine Aenderung, keine Protokollzeile', function () use ($pdo, $modul, $register): void {
    $vorher = test_zeile($pdo, $modul);
    $anzahl = count(test_protokoll($pdo, $modul));
    $r = vc_modul_sperrhinweis_setzen($modul, str_repeat('x', 256), 'Hinweis fuer Aktivierung', 'Testkonto', $register);
    pruefe($r['ok'] === false, 'Zu langer Text wurde gespeichert');
    pruefe(test_zeile($pdo, $modul) === $vorher, 'Zeile wurde trotz zu langem Text veraendert');
    pruefe(count(test_protokoll($pdo, $modul)) === $anzahl, 'Protokoll wurde trotz zu langem Text ergaenzt');
});

$ergebnisse[] = test_fall('Nicht registriertes Modul: keine Zeile, kein Protokoll', function () use ($pdo, $register): void {
    $fremd = 'fremd' . bin2hex(random_bytes(3));
    $r = vc_modul_sperrhinweis_setzen($fremd, 'Text', '', 'Testkonto', $register);
    pruefe($r['ok'] === false, 'Nicht registriertes Modul wurde gespeichert');
    pruefe(test_zeile($pdo, $fremd) === null, 'Zeile fuer nicht registriertes Modul angelegt');
    pruefe(test_protokoll($pdo, $fremd) === [], 'Protokoll fuer nicht registriertes Modul angelegt');
});

$ergebnisse[] = test_fall('Ohne Anmeldung: keine Aenderung', function () use ($pdo, $modul, $register): void {
    $vorher = test_zeile($pdo, $modul);
    $r = vc_modul_sperrhinweis_setzen($modul, 'Ohne Anmeldung', 'Hinweis fuer Aktivierung', null, $register);
    pruefe($r['ok'] === false, 'Ohne Anmeldung wurde gespeichert');
    pruefe(test_zeile($pdo, $modul) === $vorher, 'Zeile ohne Anmeldung veraendert');
});

// Schreibfehler: Die Protokollzeile schlaegt fehl (Benutzer mit 200 Zeichen, Spalte benutzer ist VARCHAR(128);
// im strikten SQL-Modus bricht der INSERT ab). Erwartet: Rueckmeldung "nicht gespeichert", Rollback, Hinweis unveraendert.
$ergebnisse[] = test_fall('Protokollschreibung schlaegt fehl: Rueckmeldung, Rollback, Hinweis unveraendert', function () use ($pdo, $modul, $register): void {
    $vorher = test_zeile($pdo, $modul);
    $anzahl = count(test_protokoll($pdo, $modul));
    $r = vc_modul_sperrhinweis_setzen($modul, 'Wird nicht gespeichert', 'Hinweis fuer Aktivierung', str_repeat('x', 200), $register);
    pruefe($r['ok'] === false, 'Fehlgeschlagenes Protokoll wurde als gespeichert gemeldet');
    pruefe($r['fehler'] === ['Der Sperr-Hinweis konnte nicht gespeichert werden.'], 'Rueckmeldung bei Protokollfehler ist falsch');
    pruefe(test_zeile($pdo, $modul) === $vorher, 'Sperr-Hinweis wurde trotz Protokollfehler veraendert (Rollback fehlt)');
    pruefe(count(test_protokoll($pdo, $modul)) === $anzahl, 'Protokollzeile trotz Fehler angelegt');
});

$ergebnisse[] = test_fall('Genau 255 Zeichen (Umlaute) werden gespeichert', function () use ($pdo, $modul, $register): void {
    $text = str_repeat('ö', 255);
    $r = vc_modul_sperrhinweis_setzen($modul, $text, 'Hinweis fuer Aktivierung', 'Testkonto', $register);
    pruefe($r['ok'] === true, 'Speichern von 255 Zeichen fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $s = $pdo->prepare('SELECT CHAR_LENGTH(sperrhinweis) FROM kern_module_freischaltung WHERE modul = ?');
    $s->execute([$modul]);
    pruefe((int) $s->fetchColumn() === 255, 'Spalte speichert nicht 255 Zeichen');
});

$ergebnisse[] = test_fall('Stand-Konflikt: veralteter gesehener Hinweis wird abgelehnt, nichts geschrieben', function () use ($pdo, $modul, $register): void {
    // Hinweis auf den Ausgangswert setzen, Seite oeffnen: der gesehene Stand ist der Ausgangswert.
    $ausgang = (string) (test_zeile($pdo, $modul)['sperrhinweis'] ?? '');
    $vorbereitung = vc_modul_sperrhinweis_setzen($modul, 'Konflikt Ausgang', $ausgang, 'Testkonto', $register);
    pruefe($vorbereitung['ok'] === true, 'Vorbereitung fehlgeschlagen: ' . implode(' ', $vorbereitung['fehler']));
    $gesehen = 'Konflikt Ausgang';
    // Ein anderer Benutzer speichert zuerst einen neuen Text (mit dem richtigen gesehenen Stand).
    $anderer = vc_modul_sperrhinweis_setzen($modul, 'Anderer Stand', $gesehen, 'Anderer Testnutzer', $register);
    pruefe($anderer['ok'] === true, 'Anderer Benutzer konnte nicht speichern: ' . implode(' ', $anderer['fehler']));
    $vorher = test_zeile($pdo, $modul);
    $anzahl = count(test_protokoll($pdo, $modul));
    // Veralteter Stand: der Benutzer hat noch "Konflikt Ausgang" gesehen und will "Mein Text" speichern.
    $r = vc_modul_sperrhinweis_setzen($modul, 'Mein Text', $gesehen, 'Testkonto', $register);
    pruefe($r['ok'] === false, 'Veralteter Stand wurde gespeichert');
    pruefe($r['fehler'] === ['Der Zustand wurde inzwischen geändert, bitte Seite neu laden.'], 'Konfliktmeldung ist nicht die vorgesehene Meldung');
    pruefe(test_zeile($pdo, $modul) === $vorher, 'Bei Konflikt wurde der Sperr-Hinweis veraendert');
    pruefe(test_zeile($pdo, $modul)['sperrhinweis'] === 'Anderer Stand', 'Der Hinweis des anderen Benutzers wurde ueberschrieben');
    pruefe(count(test_protokoll($pdo, $modul)) === $anzahl, 'Bei Konflikt wurde eine Protokollzeile geschrieben');
});

// ---------- Zusammenfassung ----------

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn (bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "Datenbanktest Sperr-Hinweis NICHT bestanden.\n";
    exit(1);
}
echo "Datenbanktest Sperr-Hinweis bestanden.\n";
exit(0);
