<?php
declare(strict_types=1);

/*
 * Datenbanktests Designwerte (M3-02). Eigentuemer: Kern.
 * Aufruf: php tests/db/designwerte_db_test.php
 * Pflicht-Umgebungsvariablen: VC_TEST_DB_HOST, VC_TEST_DB_NAME, VC_TEST_DB_USER, VC_TEST_DB_PASS.
 * Voraussetzung: eine Test-Datenbank (Name enthaelt "test", nicht "staging", "live" oder "prod").
 * Fehlen die Tabellen, legt der Test nur die Tabellen aus db/migrations/0016_design_werte.sql an und entfernt sie am Ende
 * wieder, damit die folgenden Tests (personen, trainingszeiten) eine unveraenderte Datenbank finden. Sind die Tabellen schon da,
 * bleiben sie unangetastet. Der Test arbeitet mit eigenen, zufaelligen Verein-IDs je Fall und loescht nur diese Zeilen.
 * Nur erfundene Daten. Zugangsdaten werden weder im Code noch in der Ausgabe gezeigt.
 * Nicht hier pruefbar: Rechte von vc_admin und vc_web (Vergabe durch den Projektinhaber, Pruefung auf Staging).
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
    fwrite(STDERR, 'ABBRUCH: Umgebungsvariable(n) fehlen oder sind leer: ' . implode(', ', $fehlend) . PHP_EOL);
    exit(1);
}

$repo = dirname(__DIR__, 2);
require_once $repo . '/web/kern/gestaltung/DesignWerte.php';
require_once $repo . '/web/kern/gestaltung/DesignSpeicher.php';

function dwdb_pruefe(bool $bedingung, string $meldung): void
{
    if (!$bedingung) {
        throw new RuntimeException($meldung);
    }
}

function dwdb_tabelle_da(PDO $pdo, string $tabelle): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->execute([$tabelle]);
    return (int) $s->fetchColumn() === 1;
}

function dwdb_protokoll(PDO $pdo, int $verein): array
{
    $s = $pdo->prepare('SELECT schluessel, alter_wert, neuer_wert, benutzer FROM kern_design_werte_protokoll WHERE verein_id = ? ORDER BY id');
    $s->execute([$verein]);
    return $s->fetchAll();
}

function dwdb_protokoll_anzahl(PDO $pdo, int $verein): int
{
    return count(dwdb_protokoll($pdo, $verein));
}

/* Rohzeilen eines Vereins als Schluessel => Wert (Design-Tests). */
function dwdb_zeilen(PDO $pdo, int $verein): array
{
    $s = $pdo->prepare('SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = ? ORDER BY schluessel');
    $s->execute([$verein]);
    $ergebnis = [];
    foreach ($s->fetchAll() as $zeile) {
        $ergebnis[(string) $zeile['schluessel']] = (string) $zeile['wert'];
    }
    return $ergebnis;
}

/* Direkter Schreibzugriff ohne Protokoll: simuliert eine dritte Aenderung zwischen Oeffnen und Speichern. */
function dwdb_fremd_schreiben(PDO $pdo, int $verein, string $schluessel, string $wert): void
{
    $s = $pdo->prepare('INSERT INTO vc_design_werte (verein_id, schluessel, wert) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE wert = VALUES(wert)');
    $s->execute([$verein, $schluessel, $wert]);
}

$eigeneIds = [];
function dwdb_neue_id(array &$eigeneIds): int
{
    $id = random_int(100000000, 4000000000);
    $eigeneIds[] = $id;
    return $id;
}

$ergebnisse = [];
function dwdb_fall(string $name, callable $fall): bool
{
    echo 'Test: ' . $name . PHP_EOL;
    try {
        $fall();
        echo 'BESTANDEN: ' . $name . PHP_EOL;
        return true;
    } catch (Throwable $e) {
        echo 'FEHLGESCHLAGEN: ' . $name . PHP_EOL . '    Grund: ' . $e->getMessage() . PHP_EOL;
        return false;
    }
}

$pdo = null;
$eigeneTabellen = false;
$lauf = bin2hex(random_bytes(4));
$alleOk = true;

try {
    $pdo = new PDO(
        'mysql:host=' . $zugang['VC_TEST_DB_HOST'] . ';dbname=' . $zugang['VC_TEST_DB_NAME'] . ';charset=utf8mb4',
        $zugang['VC_TEST_DB_USER'],
        $zugang['VC_TEST_DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );

    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if (stripos($dbName, 'test') === false || preg_match('/staging|live|prod/i', $dbName) === 1) {
        throw new RuntimeException('Der Test laeuft nur auf wegwerfbarer Test-Datenbank (Name enthaelt "test", aber nicht "staging", "live" oder "prod").');
    }

    $hatWerte = dwdb_tabelle_da($pdo, 'vc_design_werte');
    $hatProtokoll = dwdb_tabelle_da($pdo, 'kern_design_werte_protokoll');
    if ($hatWerte !== $hatProtokoll) {
        throw new RuntimeException('Nur eine der beiden Designwerte-Tabellen ist vorhanden. Abbruch ohne Aenderung.');
    }
    if (!$hatWerte) {
        $sql = (string) file_get_contents($repo . '/db/migrations/0016_design_werte.sql');
        if ($sql === '' || preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $sql) === 1) {
            throw new RuntimeException('Migration 0016 fehlt oder enthaelt eine unzulaessige Anweisung.');
        }
        $pdo->exec($sql);
        $eigeneTabellen = true;
    }
    echo $eigeneTabellen ? 'Tabellen angelegt (Migration 0016), werden am Ende entfernt.' . PHP_EOL : 'Designwerte-Tabellen vorhanden, bleiben unveraendert.' . PHP_EOL;

    $speicher = new DesignSpeicher($pdo);
    $standard = DesignWerte::STANDARD;
    $triggerName = 'dwdb_test_blockade_' . $lauf;

    // 1. Erstes Speichern: Wert in der Datenbank und genau eine Protokollzeile mit altem und neuem Wert.
    $ergebnisse[] = dwdb_fall('Erstes Speichern schreibt Wert und Protokollzeile', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $eingabe = $standard;
        $eingabe['farbe_primaer'] = '#123456';
        $e = $speicher->speichere($v, $eingabe, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === true && $e['geaendert'] === ['farbe_primaer'] && $e['fehler'] === [], 'Erstes Speichern ist nicht erfolgreich.');
        dwdb_pruefe($speicher->lade($v)['farbe_primaer'] === '#123456', 'Der neue Wert steht nicht in der Datenbank.');
        $p = dwdb_protokoll($pdo, $v);
        dwdb_pruefe(count($p) === 1, 'Es fehlt die Protokollzeile.');
        dwdb_pruefe($p[0]['schluessel'] === 'farbe_primaer' && $p[0]['alter_wert'] === '#1f4e79' && $p[0]['neuer_wert'] === '#123456' && $p[0]['benutzer'] === 'DB-Test', 'Protokollzeile hat falsche Werte.');
    }) && $alleOk;

    // 2. Speichern ohne Aenderung schreibt nichts.
    $ergebnisse[] = dwdb_fall('Speichern ohne Aenderung schreibt weder Wert noch Protokoll', function () use ($pdo, $speicher, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $aktuell = $speicher->lade($v);
        $e = $speicher->speichere($v, $aktuell, $aktuell, 'DB-Test');
        dwdb_pruefe($e['ok'] === true && $e['geaendert'] === [], 'Speichern ohne Aenderung meldet Aenderungen.');
        dwdb_pruefe(dwdb_protokoll_anzahl($pdo, $v) === 0, 'Protokoll wurde ohne Aenderung beschrieben.');
    }) && $alleOk;

    // 3. Stand-Schutz: Feld wurde von dritter Seite geaendert, Speichern wird abgewiesen.
    $ergebnisse[] = dwdb_fall('Stand-Schutz weist Speichern bei geaendertem Feld ab', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = $standard;
        $start['farbe_primaer'] = '#123456';
        $speicher->speichere($v, $start, $standard, 'DB-Test');
        $gesehen = $speicher->lade($v);
        dwdb_fremd_schreiben($pdo, $v, 'farbe_akzent', '#222222');
        $vorher = dwdb_protokoll_anzahl($pdo, $v);
        $eingabe = $gesehen;
        $eingabe['farbe_akzent'] = '#333333';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === false && $e['konflikt'] === true && $e['fehler'] === [DesignSpeicher::KONFLIKT_MELDUNG], 'Konflikt wurde nicht erkannt.');
        dwdb_pruefe($speicher->lade($v)['farbe_akzent'] === '#222222', 'Der Konfliktfall hat den Wert ueberschrieben.');
        dwdb_pruefe(dwdb_protokoll_anzahl($pdo, $v) === $vorher, 'Der Konfliktfall hat eine Protokollzeile geschrieben.');
    }) && $alleOk;

    // 4. Teilkonflikt: auch das unveraenderte Konfliktfeld blockiert alle Aenderungen.
    $ergebnisse[] = dwdb_fall('Teilkonflikt verwirft alle Aenderungen', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $gesehen = $standard;
        dwdb_fremd_schreiben($pdo, $v, 'farbe_akzent', '#222222');
        $eingabe = $standard;
        $eingabe['farbe_primaer'] = '#111111';
        $eingabe['farbe_akzent'] = '#333333';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['konflikt'] === true, 'Teilkonflikt wurde nicht erkannt.');
        dwdb_pruefe($speicher->lade($v)['farbe_primaer'] === '#1f4e79', 'Das nicht betroffene Feld wurde trotz Konflikt geschrieben.');
        dwdb_pruefe(dwdb_protokoll_anzahl($pdo, $v) === 0, 'Bei Teilkonflikt wurde protokolliert.');
    }) && $alleOk;

    // 5. Protokoll-Fehler: Wert wird zurueckgerollt, Meldung ist die Schreibfehler-Meldung.
    $ergebnisse[] = dwdb_fall('Protokoll-Fehler rollt den Wert zurueck', function () use ($pdo, $speicher, $standard, &$eigeneIds, $triggerName): void {
        $v = dwdb_neue_id($eigeneIds);
        $eingabe = $standard;
        $eingabe['farbe_primaer'] = '#654321';
        $pdo->exec('CREATE TRIGGER ' . $triggerName . ' BEFORE INSERT ON kern_design_werte_protokoll FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT = \'DB-Test: Protokoll blockiert\'');
        try {
            $e = $speicher->speichere($v, $eingabe, $standard, 'DB-Test');
        } finally {
            $pdo->exec('DROP TRIGGER IF EXISTS ' . $triggerName);
        }
        dwdb_pruefe($e['ok'] === false && $e['fehler'] === [DesignSpeicher::SPEICHER_MELDUNG], 'Schreibfehler wurde nicht gemeldet.');
        dwdb_pruefe($speicher->lade($v)['farbe_primaer'] === '#1f4e79', 'Der Wert wurde trotz fehlendem Protokoll geschrieben.');
    }) && $alleOk;

    // 6. Ungueltiger Wert: nichts geschrieben.
    $ergebnisse[] = dwdb_fall('Ungueltiger Wert schreibt nichts', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $eingabe = $standard;
        $eingabe['farbe_text'] = 'red';
        $e = $speicher->speichere($v, $eingabe, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === false && $e['konflikt'] === false && $e['fehler'] !== [], 'Ungueltiger Wert wurde nicht abgewiesen.');
        dwdb_pruefe(dwdb_protokoll_anzahl($pdo, $v) === 0, 'Ungueltiger Wert wurde protokolliert.');
        dwdb_pruefe($speicher->lade($v) === $standard, 'Ungueltiger Wert wurde gespeichert.');
    }) && $alleOk;

    // 7. Unbenutzter Verein: lade() liefert die Standardwerte.
    $ergebnisse[] = dwdb_fall('lade() liefert Standardwerte fuer unbenutzten Verein', function () use ($speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        dwdb_pruefe($speicher->lade($v) === $standard, 'Standardwerte fehlen fuer unbenutzten Verein.');
    }) && $alleOk;
    // 8. Vorlage sport mit einer Abweichung: gespeichert werden design und nur die Abweichung (Overrides).
    $ergebnisse[] = dwdb_fall('Vorlage speichert nur design und die Abweichung', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = Templates::startwerte('sport');
        $eingabe = $start;
        $eingabe['farbe_primaer'] = '#123456';
        $eingabe['design'] = 'sport';
        $e = $speicher->speichere($v, $eingabe, $standard + ['design' => ''], 'DB-Test');
        dwdb_pruefe($e['ok'] === true && $e['fehler'] === [], 'Speichern der Vorlage ist nicht erfolgreich.');
        dwdb_pruefe(dwdb_zeilen($pdo, $v) === ['design' => 'sport', 'farbe_primaer' => '#123456'], 'Gespeichert wurde mehr als design und die Abweichung.');
        dwdb_pruefe($speicher->lade($v)['farbe_text'] === $start['farbe_text'], 'Startwert der Vorlage fehlt beim Laden.');
    }) && $alleOk;

    // 9. Whitelist: unzulaessige Vorlage wird abgelehnt, nichts wird geschrieben.
    $ergebnisse[] = dwdb_fall('Unzulaessige Vorlage wird abgelehnt, nichts geschrieben', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        foreach (['klar', 'Sport', 'sport;'] as $ungueltig) {
            $v = dwdb_neue_id($eigeneIds);
            $e = $speicher->speichere($v, $standard + ['design' => $ungueltig], $standard + ['design' => ''], 'DB-Test');
            dwdb_pruefe($e['ok'] === false && $e['konflikt'] === false && $e['fehler'] === ['design: Wert ist nicht zulässig.'], 'Vorlage "' . $ungueltig . '" wurde nicht abgelehnt.');
            dwdb_pruefe(dwdb_zeilen($pdo, $v) === [], 'Vorlage "' . $ungueltig . '" wurde trotzdem geschrieben.');
        }
    }) && $alleOk;

    // 10. Templatewechsel (E-34): bestehende Overrides bleiben unveraendert.
    $ergebnisse[] = dwdb_fall('Templatewechsel laesst Overrides unveraendert', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $eingabe = Templates::startwerte('sport');
        $eingabe['farbe_primaer'] = '#123456';
        $eingabe['design'] = 'sport';
        $e = $speicher->speichere($v, $eingabe, $standard + ['design' => ''], 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Ausgangszustand konnte nicht gespeichert werden.');

        $gesehen = $speicher->lade($v) + ['design' => $speicher->ladeVorlage($v)];
        $wechsel = $gesehen;
        $wechsel['design'] = 'schlicht';
        $e = $speicher->speichere($v, $wechsel, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === true && $e['geaendert'] === ['design'], 'Templatewechsel meldet unerwartete Aenderungen.');
        dwdb_pruefe(dwdb_zeilen($pdo, $v) === ['design' => 'schlicht', 'farbe_primaer' => '#123456'], 'Overrides haben sich beim Templatewechsel geaendert.');
        dwdb_pruefe($speicher->lade($v)['schrift_ueberschrift'] === 'serif', 'Startwert der neuen Vorlage wirkt nicht.');
    }) && $alleOk;

    // 11. Uebernahme (E-37, E-38): gespeicherte farbe_primaer wird Vereinsfarbe 1, wenn diese leer ist.
    $ergebnisse[] = dwdb_fall('Uebernahme schreibt Vereinsfarbe 1 aus farbe_primaer', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = $standard;
        $start['farbe_primaer'] = '#123456';
        $e = $speicher->speichere($v, $start, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Ausgangszustand konnte nicht gespeichert werden.');
        // Benutzer aendert nur den Akzent; die Uebernahme laeuft im selben Speichervorgang.
        $gesehen = $speicher->lade($v);
        $eingabe = $gesehen;
        $eingabe['farbe_akzent'] = '#654321';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Speichern mit Uebernahme ist nicht erfolgreich.');
        $zeilen = dwdb_zeilen($pdo, $v);
        dwdb_pruefe(($zeilen['vereinsfarbe_1'] ?? null) === '#123456', 'Vereinsfarbe 1 wurde nicht uebernommen.');
        dwdb_pruefe(($zeilen['farbe_primaer'] ?? '') === '', 'Die alte Spalte farbe_primaer wurde nicht geleert.');
        $anzahl = array_count_values(array_column(dwdb_protokoll($pdo, $v), 'schluessel'));
        dwdb_pruefe(($anzahl['vereinsfarbe_1'] ?? 0) === 1 && ($anzahl['farbe_primaer'] ?? 0) === 1, 'Protokoll: je eine Zeile fuer die Uebernahme (vereinsfarbe_1) und fuer den Ausgangszustand (farbe_primaer) erwartet.');
        $lade = $speicher->lade($v);
        dwdb_pruefe($lade['farbe_primaer'] === '#123456', 'Die Hauptfarbe folgt nicht der Vereinsfarbe 1.');
        dwdb_pruefe($lade['farbe_sekundaer'] === '#123456', 'Fehlende Vereinsfarbe 2 uebernimmt nicht Vereinsfarbe 1.');
        dwdb_pruefe($lade['farbe_akzent'] === '#654321', 'Der geaenderte Akzent wurde nicht gespeichert.');
    }) && $alleOk;

    // 12. Uebernahme Vereinsfarbe 2 (E-37, E-38): gespeicherte farbe_sekundaer wird Vereinsfarbe 2, wenn diese leer ist; alte Spalte wird geleert, eine Protokollzeile.
    // Vereinsfarbe 1 ist gesetzt. Ohne Vereinsfarbe 1 gelten nach E-37 fuer die Seitenfarben die Standardwerte (Sekundaer folgt dann nicht Vereinsfarbe 2).
    // Die Uebernahme selbst (E-38) laeuft unabhaengig davon.
    $ergebnisse[] = dwdb_fall('Uebernahme schreibt Vereinsfarbe 2 aus farbe_sekundaer und leert die Spalte', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = $standard;
        $start['vereinsfarbe_1'] = '#112233';
        $start['farbe_sekundaer'] = '#654321';
        $e = $speicher->speichere($v, $start, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Ausgangszustand konnte nicht gespeichert werden.');
        $gesehen = $speicher->lade($v);
        $eingabe = $gesehen;
        $eingabe['farbe_akzent'] = '#445566';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Speichern mit Uebernahme ist nicht erfolgreich.');
        $zeilen = dwdb_zeilen($pdo, $v);
        dwdb_pruefe(($zeilen['vereinsfarbe_2'] ?? null) === '#654321', 'Vereinsfarbe 2 wurde nicht uebernommen.');
        dwdb_pruefe(($zeilen['farbe_sekundaer'] ?? '') === '', 'Die alte Spalte farbe_sekundaer wurde nicht geleert.');
        $anzahl = array_count_values(array_column(dwdb_protokoll($pdo, $v), 'schluessel'));
        dwdb_pruefe(($anzahl['vereinsfarbe_2'] ?? 0) === 1, 'Die Uebernahme hat nicht genau eine Protokollzeile fuer vereinsfarbe_2.');
        dwdb_pruefe(($anzahl['farbe_sekundaer'] ?? 0) === 1, 'Das Leeren von farbe_sekundaer wurde zusaetzlich protokolliert (erwartet: nur der Ausgangszustand).');
        $lade = $speicher->lade($v);
        dwdb_pruefe($lade['farbe_sekundaer'] === '#654321', 'Die Sekundaerfarbe folgt nicht der Vereinsfarbe 2.');
        dwdb_pruefe($lade['farbe_akzent'] === '#445566', 'Der geaenderte Akzent wurde nicht gespeichert.');
    }) && $alleOk;

    // 13. Gesetzte Vereinsfarbe 2 im Formular: keine Uebernahme, farbe_sekundaer bleibt unveraendert.
    $ergebnisse[] = dwdb_fall('Gesetzte Vereinsfarbe 2 im Formular verhindert die Uebernahme', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = $standard;
        $start['farbe_sekundaer'] = '#654321';
        $e = $speicher->speichere($v, $start, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Ausgangszustand konnte nicht gespeichert werden.');
        $gesehen = $speicher->lade($v);
        $eingabe = $gesehen;
        $eingabe['vereinsfarbe_2'] = '#abcdef';
        $eingabe['farbe_akzent'] = '#112233';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Speichern mit gesetzter Vereinsfarbe 2 ist nicht erfolgreich.');
        $zeilen = dwdb_zeilen($pdo, $v);
        dwdb_pruefe(($zeilen['vereinsfarbe_2'] ?? null) === '#abcdef', 'Die Formularangabe Vereinsfarbe 2 wurde nicht gespeichert.');
        dwdb_pruefe(($zeilen['farbe_sekundaer'] ?? '') === '#654321', 'farbe_sekundaer wurde trotz gesetzter Vereinsfarbe 2 geleert oder geaendert.');
        $anzahl = array_count_values(array_column(dwdb_protokoll($pdo, $v), 'schluessel'));
        dwdb_pruefe(($anzahl['farbe_sekundaer'] ?? 0) === 1, 'Es wurde eine Protokollzeile fuer farbe_sekundaer geschrieben.');
        dwdb_pruefe(($anzahl['vereinsfarbe_2'] ?? 0) === 1, 'Protokoll fuer vereinsfarbe_2 fehlt oder ist doppelt.');
    }) && $alleOk;

    // 14. Gespeicherte Vereinsfarbe 2: keine Uebernahme, farbe_sekundaer bleibt unveraendert.
    $ergebnisse[] = dwdb_fall('Gespeicherte Vereinsfarbe 2 verhindert die Uebernahme', function () use ($pdo, $speicher, $standard, &$eigeneIds): void {
        $v = dwdb_neue_id($eigeneIds);
        $start = $standard;
        $start['vereinsfarbe_2'] = '#111111';
        $start['farbe_sekundaer'] = '#654321';
        $e = $speicher->speichere($v, $start, $standard, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Ausgangszustand konnte nicht gespeichert werden.');
        $gesehen = $speicher->lade($v);
        $eingabe = $gesehen;
        $eingabe['farbe_akzent'] = '#112233';
        $e = $speicher->speichere($v, $eingabe, $gesehen, 'DB-Test');
        dwdb_pruefe($e['ok'] === true, 'Speichern bei gespeicherter Vereinsfarbe 2 ist nicht erfolgreich.');
        $zeilen = dwdb_zeilen($pdo, $v);
        dwdb_pruefe(($zeilen['vereinsfarbe_2'] ?? null) === '#111111', 'Die gespeicherte Vereinsfarbe 2 wurde ueberschrieben.');
        dwdb_pruefe(($zeilen['farbe_sekundaer'] ?? '') === '#654321', 'farbe_sekundaer wurde trotz gespeicherter Vereinsfarbe 2 geleert.');
        $anzahl = array_count_values(array_column(dwdb_protokoll($pdo, $v), 'schluessel'));
        dwdb_pruefe(($anzahl['farbe_sekundaer'] ?? 0) === 1, 'Es wurde eine Protokollzeile fuer farbe_sekundaer geschrieben.');
    }) && $alleOk;

} catch (Throwable $e) {
    $grund = $e instanceof RuntimeException ? $e->getMessage() : 'Datenbankfehler, Code ' . (string) $e->getCode();
    fwrite(STDERR, 'ABBRUCH: ' . get_class($e) . ': ' . $grund . PHP_EOL);
    $ergebnisse[] = false;
} finally {
    if ($pdo instanceof PDO) {
        try {
            if ($eigeneIds !== []) {
                $platzhalter = implode(',', array_fill(0, count($eigeneIds), '?'));
                $pdo->prepare('DELETE FROM vc_design_werte WHERE verein_id IN (' . $platzhalter . ')')->execute($eigeneIds);
                $pdo->prepare('DELETE FROM kern_design_werte_protokoll WHERE verein_id IN (' . $platzhalter . ')')->execute($eigeneIds);
            }
            if ($eigeneTabellen) {
                $pdo->exec('DROP TABLE IF EXISTS kern_design_werte_protokoll');
                $pdo->exec('DROP TABLE IF EXISTS vc_design_werte');
            }
        } catch (Throwable $e) {
            fwrite(STDERR, 'Aufraeumen fehlgeschlagen (Code ' . (string) $e->getCode() . '). Zeilen mit eigenen Verein-IDs koennen bleiben.' . PHP_EOL);
            $ergebnisse[] = false;
        }
    }
}

$fehlgeschlagen = count(array_filter($ergebnisse, static fn ($r): bool => $r === false));
echo PHP_EOL . 'Zusammenfassung: ' . (count($ergebnisse) - $fehlgeschlagen) . ' bestanden, ' . $fehlgeschlagen . ' fehlgeschlagen.' . PHP_EOL;
exit($fehlgeschlagen > 0 ? 1 : 0);
