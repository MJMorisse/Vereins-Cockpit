<?php
declare(strict_types=1);

/*
 * Tests Personenbasis (M2-03a), reine Logik ohne Datenbank.
 * Nur erfundene Beispieldaten. Nicht abgedeckt (offen): Anlegen, Bearbeiten, Dublettenablehnung in der Datenbank
 * und der Protokolleintrag. Dafuer braucht es eine Testdatenbank mit Testkonto; siehe Pull Request.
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

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Personen-Tests bestanden.\n";
