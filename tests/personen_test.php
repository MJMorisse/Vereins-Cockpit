<?php
declare(strict_types=1);

/*
 * Tests Personenbasis (M2-03a), ohne Datenbank.
 * Nur erfundene Beispieldaten. Pruefbar ohne Datenbank: reine Logik, Fehlerfaelle vor dem ersten Datenbankzugriff,
 * Schnittstellenvertrag und Transaktionsreihenfolge (Quelltext).
 * Nur mit Datenbank pruefbar (offen, siehe Pull Request): Anlegen und Bearbeiten mit Schreibvorgang, Dublettenablehnung
 * durch die Datenbank (UNIQUE-Schluessel), Protokolleintrag in der Datenbank und Konflikt gegen den Datenbankstand.
 * M2-03.3: Feld austrittsdatum ergaenzt (Konzept Abschnitt 9, 21.12.2026); Austritt-Tests in tests/personen_austritt_test.php.
 */
require_once __DIR__ . '/../web/kern/personen.php';

$fehlgeschlagen = 0;

function personen_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

$gueltig = [
    'vorname' => 'Testperson',
    'nachname' => 'Alpha',
    'email' => 'alpha@example.test',
    'telefon' => '',
    'mitgliedsstatus' => 'aktiv',
    'austrittsdatum' => '',
];

personen_pruefe('gueltige Person ohne Fehler', kern_personen_pruefen($gueltig)['fehler'] === []);
personen_pruefe('Vorname ist Pflicht', kern_personen_pruefen(array_merge($gueltig, ['vorname' => '  ']))['fehler'] !== []);
personen_pruefe('Nachname ist Pflicht', kern_personen_pruefen(array_merge($gueltig, ['nachname' => '']))['fehler'] !== []);
personen_pruefe('E-Mail oder Telefon ist Pflicht', kern_personen_pruefen(array_merge($gueltig, ['email' => '']))['fehler'] !== []);
personen_pruefe('Telefon mit Telefonnummer-Format ist gueltig', kern_personen_pruefen(array_merge($gueltig, ['telefon' => '+49 (0) 123-456 789']))['fehler'] === []);
personen_pruefe('Telefon mit wenigen Ziffern wird abgelehnt', kern_personen_pruefen(array_merge($gueltig, ['telefon' => '12 34']))['fehler'] !== []);
personen_pruefe('ungueltige E-Mail wird abgelehnt', kern_personen_pruefen(array_merge($gueltig, ['email' => 'kein-at']))['fehler'] !== []);
personen_pruefe('Mitgliedsstatus ausserhalb der Liste wird abgelehnt', kern_personen_pruefen(array_merge($gueltig, ['mitgliedsstatus' => 'unbekannt']))['fehler'] !== []);
personen_pruefe('unbekanntes Feld wird abgelehnt', kern_personen_pruefen(array_merge($gueltig, ['geheim' => 'x']))['fehler'] !== []);
personen_pruefe('spitze Klammern werden abgelehnt', kern_personen_pruefen(array_merge($gueltig, ['nachname' => '<b>Alpha</b>']))['fehler'] !== []);
personen_pruefe('Dublettenschluessel ignoriert Schreibweise und Rand-Leerzeichen', kern_personen_dublettenschluessel(' Testperson ', 'ALPHA') === kern_personen_dublettenschluessel('testperson', 'alpha'));
personen_pruefe('verschiedene Namen ergeben verschiedene Schluessel', kern_personen_dublettenschluessel('Testperson', 'Alpha') !== kern_personen_dublettenschluessel('Testperson', 'Beta'));

$alt = ['vorname' => 'Testperson', 'nachname' => 'Alpha', 'email' => 'alpha@example.test', 'telefon' => null, 'mitgliedsstatus' => 'aktiv'];
$neu = $alt;
$neu['telefon'] = '0123 456789';
$aend = kern_personen_aenderungen($alt, $neu);
personen_pruefe('Aenderung eines Feldes wird fuer das Protokoll erfasst', count($aend) === 1 && $aend[0]['feld'] === 'telefon' && $aend[0]['alter_wert'] === null && $aend[0]['neuer_wert'] === '0123 456789');
personen_pruefe('leer gegen fehlend ist keine Aenderung', kern_personen_aenderungen(['telefon' => null], ['telefon' => '']) === []);
personen_pruefe('nur ausgewaehlte Felder werden verglichen', kern_personen_aenderungen($alt, array_merge($alt, ['email' => 'x@example.test']), ['telefon']) === []);
personen_pruefe('Konflikt, wenn der Stand abweicht', kern_personen_konflikt(['email' => 'b@example.test'], ['email' => 'a@example.test'], ['email']) === ['email']);
personen_pruefe('kein Konflikt bei unveraendertem Stand', kern_personen_konflikt(['email' => 'a@example.test'], ['email' => 'a@example.test'], ['email']) === []);
personen_pruefe('Konflikt nur fuer vom Benutzer geaenderte Felder', kern_personen_konflikt(['email' => 'a@example.test', 'telefon' => '9'], ['email' => 'a@example.test', 'telefon' => '1'], ['email']) === []);

// --- Anlegen: Fehlerfaelle vor dem ersten Datenbankzugriff (kein Verbindungsaufbau) ---
personen_pruefe('Anlegen ohne Benutzer wird abgelehnt', kern_personen_anlegen($gueltig, '')['ok'] === false);
personen_pruefe('Anlegen mit ueberlangem Benutzernamen wird abgelehnt', kern_personen_anlegen($gueltig, str_repeat('a', 129))['ok'] === false);
$ungueltig = kern_personen_anlegen(array_merge($gueltig, ['nachname' => '']), 'Testkonto');
personen_pruefe('Anlegen mit ungueltigen Angaben: ok=false, keine Dublette, Meldungen vorhanden', $ungueltig['ok'] === false && $ungueltig['dublette'] === false && $ungueltig['fehler'] !== []);
personen_pruefe('Anlegen ohne E-Mail und Telefon wird abgelehnt', kern_personen_anlegen(array_merge($gueltig, ['email' => '', 'telefon' => '']), 'Testkonto')['ok'] === false);

// --- Bearbeiten: Fehlerfaelle und Feldvergleich vor dem Datenbankzugriff ---
personen_pruefe('Speichern ohne gueltige ID wird abgelehnt', kern_personen_speichern(0, $gueltig, 'Testkonto', $gueltig)['ok'] === false);
personen_pruefe('Speichern ohne Stand je Feld wird abgelehnt', kern_personen_speichern(1, $gueltig, 'Testkonto', ['vorname' => 'Testperson'])['ok'] === false);
personen_pruefe('Speichern ohne Benutzer wird abgelehnt', kern_personen_speichern(1, $gueltig, '', $gueltig)['ok'] === false);
$ungueltigBearbeiten = kern_personen_speichern(1, array_merge($gueltig, ['mitgliedsstatus' => 'unbekannt']), 'Testkonto', $gueltig);
personen_pruefe('Speichern mit ungueltigen Angaben: ok=false, kein Konflikt, Meldungen vorhanden', $ungueltigBearbeiten['ok'] === false && $ungueltigBearbeiten['konflikt'] === false && $ungueltigBearbeiten['fehler'] !== []);
$ohneAenderung = kern_personen_speichern(1, $gueltig, 'Testkonto', $gueltig);
personen_pruefe('Speichern ohne Aenderung: Erfolg, nichts geschrieben', $ohneAenderung['ok'] === true && $ohneAenderung['geaendert'] === [] && $ohneAenderung['konflikt'] === false);

// --- Protokoll: Feldvergleich (Konzept 5.4) ---
$leer = array_fill_keys(['vorname', 'nachname', 'email', 'telefon', 'mitgliedsstatus'], null);
$anlage = kern_personen_aenderungen($leer, $gueltig);
personen_pruefe('Feldvergleich gegen leeren Stand: nur gefuellte Felder, alter Wert leer', array_column($anlage, 'feld') === ['vorname', 'nachname', 'email', 'mitgliedsstatus'] && $anlage[0]['alter_wert'] === null);

// --- Dublette: Meldung und Eindeutigkeit (Schnittstellenvertrag, Quelltext) ---
$quelle = (string) file_get_contents(__DIR__ . '/../web/kern/personen.php');
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0007_personen.sql');
$protokollMigration = (string) file_get_contents(__DIR__ . '/../db/migrations/0008_personen_protokoll.sql');
personen_pruefe('Dublettenmeldung ist definiert', KERN_PERSONEN_MELDUNG_DUBLETTE !== '');
personen_pruefe('Dublettenschluessel ist in der Datenbank eindeutig (UNIQUE)', strpos($migration, 'UNIQUE KEY uq_kern_personen_dublette (dublettenschluessel)') !== false);
personen_pruefe('Anlegen prueft Dublette vorab und faengt Eindeutigkeitsfehler (23000) ab', strpos($quelle, 'WHERE dublettenschluessel = ? FOR UPDATE') !== false && strpos($quelle, "'23000'") !== false);

// --- Schnittstellenvertrag: Funktionen und Felder ---
foreach (['kern_personen_pruefen', 'kern_personen_anlegen', 'kern_personen_speichern', 'kern_personen_lesen', 'kern_personen_liste', 'kern_personen_aenderungen', 'kern_personen_konflikt'] as $funktion) {
    personen_pruefe('Schnittstelle vorhanden: ' . $funktion, function_exists($funktion));
}
personen_pruefe('Felder der Person sind festgelegt', KERN_PERSONEN_FELDER === ['vorname', 'nachname', 'email', 'telefon', 'mitgliedsstatus', 'austrittsdatum']);
personen_pruefe('Protokolltabelle und Spalten stehen in der Migration 0008', strpos($protokollMigration, 'CREATE TABLE kern_personen_protokoll') !== false && strpos($protokollMigration, 'alter_wert') !== false && strpos($protokollMigration, 'neuer_wert') !== false && strpos($protokollMigration, 'benutzer') !== false && strpos($protokollMigration, 'zeitpunkt') !== false);

// --- Protokoll in derselben Transaktion wie die Aenderung (Konzept 5.4, Quelltext-Reihenfolge) ---
$reihenfolge = static function (string $text, array $marken): bool {
    $pos = 0;
    foreach ($marken as $m) {
        $p = strpos($text, $m, $pos);
        if ($p === false) {
            return false;
        }
        $pos = $p + strlen($m);
    }
    return true;
};
personen_pruefe('Anlegen: Transaktion umfasst Person und Protokoll', $reihenfolge($quelle, [
    'function kern_personen_anlegen(', 'beginTransaction()', 'INSERT INTO kern_personen (', 'INSERT INTO kern_personen_protokoll', 'commit()',
]));
personen_pruefe('Anlegen: je Feld eine Protokollzeile', strpos($quelle, '$protokoll->execute([$id, $feld, null') !== false);
personen_pruefe('Speichern: Transaktion mit Sperre, Aenderung und Protokoll', $reihenfolge($quelle, [
    'function kern_personen_speichern(', 'beginTransaction()', 'FOR UPDATE', 'UPDATE kern_personen SET', 'INSERT INTO kern_personen_protokoll', 'commit()',
]));

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Personen-Tests bestanden.\n";
