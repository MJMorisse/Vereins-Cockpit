<?php
declare(strict_types=1);

/*
 * Datenbanktests Personenbasis (M2-03a, Austritt M2-03.3). Eigentuemer: Kern.
 * Aufruf: php tests/db/personen_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Die Datenbank muss leer sein (Wegwerf-Datenbank). Der Test wendet die Migrationen aus db/migrations/
 * ueber PDO in Dateinamen-Reihenfolge an und bricht ab, wenn bereits Tabellen existieren. Er loescht nichts.
 * Geprueft wird web/kern/personen.php. Deren Verbindung liest admin-db.env aus VC_CONFIG_DIR. Der Test legt
 * dafuer ein temporaeres Verzeichnis an und entfernt es am Ende.
 * Nur erfundene Beispieldaten. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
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
    fwrite(STDERR, "Der Datenbanktest braucht VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER und VC_TEST_DB_PASS.\n");
    exit(1);
}

$repo = dirname(__DIR__, 2);
require_once $repo . '/web/kern/personen.php';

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
    $ordner = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vc-dbtest-' . bin2hex(random_bytes(6));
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

/* Wendet db/migrations/*.sql in Dateinamen-Reihenfolge an. Bricht ab, wenn die Datenbank nicht leer ist. */
function test_migrationen_anwenden(PDO $pdo, string $ordner): int
{
    $tabellen = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn();
    if ($tabellen > 0) {
        throw new RuntimeException('Die Datenbank ist nicht leer (' . $tabellen . ' Tabellen). Der Test braucht eine leere Wegwerf-Datenbank.');
    }
    $dateien = glob($ordner . '/*.sql');
    if ($dateien === false || $dateien === []) {
        throw new RuntimeException('Keine Migrationsdateien in db/migrations/ gefunden.');
    }
    sort($dateien, SORT_STRING);
    foreach ($dateien as $datei) {
        $name = basename($datei);
        if (preg_match('/^[0-9]{4}_[a-z0-9_]+\.sql$/', $name) !== 1) {
            throw new RuntimeException('Ungueltiger Migrationsdateiname: ' . $name);
        }
        $inhalt = (string) file_get_contents($datei);
        if (preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $inhalt) === 1
            && preg_match('/^-- BESTAETIGT-DURCH-PROJEKTINHABER/m', $inhalt) !== 1) {
            throw new RuntimeException($name . ' enthaelt DROP, DELETE oder TRUNCATE ohne Projektinhaber-Marker.');
        }
        $pdo->exec($inhalt);
    }
    return count($dateien);
}

function test_db_person(PDO $pdo, int $id): array
{
    $s = $pdo->prepare('SELECT * FROM kern_personen WHERE id = ?');
    $s->execute([$id]);
    $zeile = $s->fetch();
    if ($zeile === false) {
        throw new RuntimeException('Person ' . $id . ' ist in der Datenbank nicht vorhanden.');
    }
    return $zeile;
}

/* Stand im Sinne der Schnittstelle: nur die Personenfelder (KERN_PERSONEN_FELDER). */
function test_stand(array $person): array
{
    return array_intersect_key($person, array_flip(KERN_PERSONEN_FELDER));
}

function test_protokoll(PDO $pdo, int $id): array
{
    $s = $pdo->prepare('SELECT feld, alter_wert, neuer_wert, benutzer, zeitpunkt FROM kern_personen_protokoll WHERE person_id = ? ORDER BY id');
    $s->execute([$id]);
    return $s->fetchAll();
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
    $anzahl = test_migrationen_anwenden($pdo, $repo . '/db/migrations');
    echo 'Migrationen angewendet: ' . $anzahl . " Dateien.\n";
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

$ergebnisse = [];

$ergebnisse[] = test_fall('Anlegen und Lesen liefern gleiche Werte', function () use ($pdo): void {
    $werte = ['vorname' => 'Testperson', 'nachname' => 'Alpha', 'email' => 'alpha@example.test', 'telefon' => '+49 1234 567890', 'mitgliedsstatus' => 'aktiv'];
    $a = kern_personen_anlegen($werte, 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $l = kern_personen_lesen((int) $a['id']);
    pruefe($l['ok'] === true && is_array($l['person']), 'Lesen ueber die Schnittstelle fehlgeschlagen');
    foreach ($werte as $feld => $erwartet) {
        pruefe((string) $l['person'][$feld] === $erwartet, 'Feld ' . $feld . ' stimmt nach dem Lesen nicht');
    }
});

$ergebnisse[] = test_fall('Bearbeiten: geaendertes Feld steht in der Datenbank', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Bearbeiten', 'nachname' => 'Beta', 'email' => 'beta@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $id = (int) $a['id'];
    $stand = test_stand(test_db_person($pdo, $id));
    $neu = $stand;
    $neu['email'] = 'beta.neu@example.test';
    $r = kern_personen_speichern($id, $neu, 'Testkonto', $stand);
    pruefe($r['ok'] === true && $r['geaendert'] === ['email'], 'Speichern fehlgeschlagen: ' . implode(' ', $r['fehler']));
    pruefe(test_db_person($pdo, $id)['email'] === 'beta.neu@example.test', 'Geaendertes Feld steht nicht in der Datenbank');
});

$ergebnisse[] = test_fall('Doppelte Anlage wird abgelehnt (Vorabpruefung)', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Dublette', 'nachname' => 'Gamma', 'email' => 'gamma@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $b = kern_personen_anlegen(['vorname' => 'DUBLETTE', 'nachname' => ' gamma ', 'email' => 'gamma2@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($b['ok'] === false && $b['dublette'] === true, 'Doppelte Anlage (andere Schreibweise) wurde nicht abgelehnt');
    pruefe(implode(' ', $b['fehler']) === KERN_PERSONEN_MELDUNG_DUBLETTE, 'Meldung ist nicht die Dublettenmeldung');
    $z = $pdo->prepare('SELECT COUNT(*) FROM kern_personen WHERE dublettenschluessel = ?');
    $z->execute([kern_personen_dublettenschluessel('Dublette', 'Gamma')]);
    pruefe((int) $z->fetchColumn() === 1, 'Es entstand eine zweite Zeile fuer dieselbe Person');
});

$ergebnisse[] = test_fall('Doppelte Anlage: UNIQUE greift bei umgangener Vorabpruefung', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Umgehung', 'nachname' => 'Eta', 'email' => 'eta@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $schluessel = kern_personen_dublettenschluessel('Umgehung', 'ETA');
    $gelungen = false;
    try {
        // Vorabpruefung umgangen: direkter INSERT mit demselben Dublettenschluessel
        $i = $pdo->prepare('INSERT INTO kern_personen (vorname, nachname, email, telefon, mitgliedsstatus, dublettenschluessel, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
        $i->execute(['Umgehung', 'ETA', 'eta2@example.test', null, 'aktiv', $schluessel]);
        $gelungen = true;
    } catch (PDOException $e) {
        pruefe((string) $e->getCode() === '23000', 'Erwartet SQLSTATE 23000 (Eindeutigkeit), erhalten: ' . $e->getCode());
    }
    pruefe(!$gelungen, 'Die Datenbank hat die doppelte Zeile angenommen');
});

$ergebnisse[] = test_fall('Protokoll: Anlegen und Bearbeiten schreiben je Aenderung eine Zeile', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Protokoll', 'nachname' => 'Delta', 'email' => 'delta@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $id = (int) $a['id'];
    $zeilen = test_protokoll($pdo, $id);
    pruefe(count($zeilen) === 6, 'Nach dem Anlegen erwartet 6 Protokollzeilen (eine je Feld), gefunden: ' . count($zeilen));
    foreach ($zeilen as $z) {
        pruefe($z['alter_wert'] === null, 'Beim Anlegen ist der alte Wert nicht leer');
        pruefe($z['benutzer'] === 'Testkonto', 'Benutzer im Protokoll falsch');
        pruefe((string) $z['zeitpunkt'] !== '', 'Zeitpunkt im Protokoll fehlt');
    }
    $stand = test_stand(test_db_person($pdo, $id));
    $neu = $stand;
    $neu['mitgliedsstatus'] = 'passiv';
    $r = kern_personen_speichern($id, $neu, 'Testkonto', $stand);
    pruefe($r['ok'] === true && $r['geaendert'] === ['mitgliedsstatus'], 'Bearbeiten fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $zeilen = test_protokoll($pdo, $id);
    pruefe(count($zeilen) === 7, 'Nach dem Bearbeiten erwartet 7 Protokollzeilen, gefunden: ' . count($zeilen));
    $letzte = $zeilen[6];
    pruefe($letzte['feld'] === 'mitgliedsstatus' && $letzte['alter_wert'] === 'aktiv' && $letzte['neuer_wert'] === 'passiv', 'Protokollzeile zur Aenderung hat falsche Werte');
    pruefe($letzte['benutzer'] === 'Testkonto' && (string) $letzte['zeitpunkt'] !== '', 'Protokollzeile ohne Benutzer oder Zeitpunkt');
});

$ergebnisse[] = test_fall('Stand-Pruefung: veralteter Stand wird abgelehnt, nichts geschrieben', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Stand', 'nachname' => 'Epsilon', 'email' => 'epsilon@example.test', 'telefon' => '0123 456789', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $id = (int) $a['id'];
    $gesehen = test_stand(test_db_person($pdo, $id));
    // Anderer Benutzer speichert zuerst eine Aenderung am Telefon
    $anderer = $gesehen;
    $anderer['telefon'] = '0987 654321';
    $r1 = kern_personen_speichern($id, $anderer, 'Anderer Testnutzer', $gesehen);
    pruefe($r1['ok'] === true, 'Vorbereitung fehlgeschlagen: ' . implode(' ', $r1['fehler']));
    $vorher = count(test_protokoll($pdo, $id));
    // Veralteter Stand: der Benutzer hat noch die alte Telefonnummer gesehen
    $neu = $gesehen;
    $neu['telefon'] = '0111 222333';
    $r = kern_personen_speichern($id, $neu, 'Testkonto', $gesehen);
    pruefe($r['ok'] === false && $r['konflikt'] === true, 'Veralteter Stand wurde nicht abgelehnt');
    pruefe(test_db_person($pdo, $id)['telefon'] === '0987 654321', 'Bei Konflikt wurde die Datenbank trotzdem geaendert');
    pruefe(count(test_protokoll($pdo, $id)) === $vorher, 'Bei Konflikt wurde eine Protokollzeile geschrieben');
});

$ergebnisse[] = test_fall('Stand-Pruefung: Speichern ohne Aenderung schreibt nichts', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Ohne', 'nachname' => 'Zeta', 'email' => 'zeta@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $id = (int) $a['id'];
    $stand = test_stand(test_db_person($pdo, $id));
    $vorher = count(test_protokoll($pdo, $id));
    $geaendertVorher = test_db_person($pdo, $id)['geaendert_am'];
    $r = kern_personen_speichern($id, $stand, 'Testkonto', $stand);
    pruefe($r['ok'] === true && $r['geaendert'] === [], 'Speichern ohne Aenderung nicht ok oder schreibt Felder');
    pruefe(count(test_protokoll($pdo, $id)) === $vorher, 'Speichern ohne Aenderung hat eine Protokollzeile erzeugt');
    pruefe(test_db_person($pdo, $id)['geaendert_am'] === $geaendertVorher, 'Speichern ohne Aenderung hat den Datensatz veraendert');
});

$ergebnisse[] = test_fall('Austritt: Status ausgetreten mit Datum, Datensatz bleibt, Protokoll je Feld', function () use ($pdo): void {
    $a = kern_personen_anlegen(['vorname' => 'Austritt', 'nachname' => 'Theta', 'email' => 'theta@example.test', 'telefon' => '', 'mitgliedsstatus' => 'aktiv'], 'Testkonto');
    pruefe($a['ok'] === true, 'Anlegen fehlgeschlagen: ' . implode(' ', $a['fehler']));
    $id = (int) $a['id'];
    $vorher = count(test_protokoll($pdo, $id));
    $stand = test_stand(test_db_person($pdo, $id));
    $neu = $stand;
    $neu['mitgliedsstatus'] = 'ausgetreten';
    $neu['austrittsdatum'] = '2026-12-31';
    $r = kern_personen_speichern($id, $neu, 'Testkonto', $stand);
    pruefe($r['ok'] === true && $r['geaendert'] === ['mitgliedsstatus', 'austrittsdatum'], 'Austritt fehlgeschlagen: ' . implode(' ', $r['fehler']));
    $person = test_db_person($pdo, $id);
    pruefe($person['mitgliedsstatus'] === 'ausgetreten' && (string) $person['austrittsdatum'] === '2026-12-31', 'Status oder Austrittsdatum nicht gespeichert');
    pruefe((int) $pdo->query('SELECT COUNT(*) FROM kern_personen WHERE id = ' . $id)->fetchColumn() === 1, 'Ausgetretene Person ist nicht mehr vorhanden');
    $zeilen = test_protokoll($pdo, $id);
    pruefe(count($zeilen) === $vorher + 2, 'Erwartet zwei neue Protokollzeilen (Status, Austrittsdatum), gefunden: ' . (count($zeilen) - $vorher));
    pruefe($zeilen[$vorher]['feld'] === 'mitgliedsstatus' && $zeilen[$vorher]['neuer_wert'] === 'ausgetreten', 'Protokollzeile Status falsch');
    pruefe($zeilen[$vorher + 1]['feld'] === 'austrittsdatum' && $zeilen[$vorher + 1]['alter_wert'] === null && $zeilen[$vorher + 1]['neuer_wert'] === '2026-12-31', 'Protokollzeile Austrittsdatum falsch');
});

$ergebnisse[] = test_fall('Lesefehler: Datenbank nicht verfuegbar gibt Meldung, kein PHP-Fehler', function () use ($konfigOrdner): void {
    global $zugang;
    // a) Datenbank nicht vorhanden (Ersatz fuer nicht erreichbare Datenbank)
    $falsch = test_konfig_ordner(
        $zugang['VC_TEST_DB_HOST'],
        'vc_gibt_es_nicht_' . bin2hex(random_bytes(4)),
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS']
    );
    // b) Konfigurationsdatei fehlt
    $leer = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vc-dbtest-leer-' . bin2hex(random_bytes(6));
    mkdir($leer, 0700);
    try {
        putenv('VC_CONFIG_DIR=' . $falsch);
        ob_start();
        $l = kern_personen_lesen(1);
        $liste = kern_personen_liste();
        $ausgabe = (string) ob_get_clean();
        pruefe($l['ok'] === false && $l['person'] === null, 'Lesen bei nicht verfuegbarer Datenbank meldet keinen Lesefehler');
        pruefe($liste === null, 'Liste bei nicht verfuegbarer Datenbank ist nicht null');
        pruefe(preg_match('/Warning|Fatal|Notice|Deprecated|Uncaught/i', $ausgabe) !== 1, 'PHP-Fehlermeldung in der Ausgabe');

        putenv('VC_CONFIG_DIR=' . $leer);
        ob_start();
        $l2 = kern_personen_lesen(1);
        $ausgabe2 = (string) ob_get_clean();
        pruefe($l2['ok'] === false, 'Fehlende admin-db.env wurde nicht als Lesefehler erkannt');
        pruefe(preg_match('/Warning|Fatal|Notice|Deprecated|Uncaught/i', $ausgabe2) !== 1, 'PHP-Fehlermeldung bei fehlender admin-db.env in der Ausgabe');
    } finally {
        putenv('VC_CONFIG_DIR=' . $konfigOrdner);
        test_konfig_entfernen($falsch);
        @rmdir($leer);
    }
});

// ---------- Zusammenfassung ----------

$gesamt = count($ergebnisse);
$fehl = count(array_filter($ergebnisse, static fn(bool $x): bool => $x === false));
echo "----------------------------------------------\n";
echo 'Tests insgesamt: ' . $gesamt . ', fehlgeschlagen: ' . $fehl . "\n";
if ($fehl !== 0) {
    echo "Datenbanktests NICHT bestanden.\n";
    exit(1);
}
echo "Alle Datenbanktests bestanden.\n";
exit(0);
