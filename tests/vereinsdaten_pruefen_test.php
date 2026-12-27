<?php
declare(strict_types=1);

// Tests fuer web/kern/vereinsdaten.php (Pruefregeln und Logo-Regel).
// Ausfuehrung: php tests/vereinsdaten_pruefen_test.php
// Keine Datenbank noetig: die Datei oeffnet beim Laden keine Verbindung.

require_once __DIR__ . '/../web/kern/vereinsdaten.php';

$fehlgeschlagen = [];
$anzahl = 0;

function pruefe(string $name, bool $bedingung): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = $name;
    }
}

// 1. name
$e = kern_vereinsdaten_pruefen(['name' => '']);
pruefe('name leer ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['name' => str_repeat('a', 101)]);
pruefe('name mit 101 Zeichen ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['name' => '<b>Musterverein</b>']);
pruefe('name mit spitzen Klammern ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['name' => '  Musterverein e. V.  ']);
pruefe('name ok wird getrimmt und akzeptiert', $e['fehler'] === [] && ($e['werte']['name'] ?? null) === 'Musterverein e. V.');

// 2. kontakt_email
$e = kern_vereinsdaten_pruefen(['kontakt_email' => '']);
pruefe('email leer ist erlaubt', $e['fehler'] === [] && ($e['werte']['kontakt_email'] ?? null) === '');

$e = kern_vereinsdaten_pruefen(['kontakt_email' => 'info@example.org']);
pruefe('email ok wird akzeptiert', $e['fehler'] === []);

$e = kern_vereinsdaten_pruefen(['kontakt_email' => 'kein-mail@']);
pruefe('email ungueltig ist ein Fehler', $e['fehler'] !== []);

// 3. kontakt_telefon
$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '+49 (0) 123-456/78']);
pruefe('telefon ok wird akzeptiert', $e['fehler'] === []);

$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '0123 abc']);
pruefe('telefon mit Buchstaben ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => str_repeat('1', 31)]);
pruefe('telefon mit mehr als 30 Zeichen ist ein Fehler', $e['fehler'] !== []);

// E-06 (Konzept Abschnitt 9): Telefon mindestens 6 Ziffern. Leerzeichen und Trennzeichen zaehlen nicht mit.
$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '12345']);
pruefe('telefon mit 5 Ziffern ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '+(0) 12-3 4']);
pruefe('telefon mit 5 Ziffern (Sonderzeichen zaehlen nicht) ist ein Fehler', $e['fehler'] !== []);

$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '  012 345  ']);
pruefe('telefon mit 6 Ziffern ist ok und wird getrimmt', $e['fehler'] === [] && ($e['werte']['kontakt_telefon'] ?? null) === '012 345');

$e = kern_vereinsdaten_pruefen(['kontakt_telefon' => '']);
pruefe('telefon leer bleibt erlaubt (Kontakt-Pflicht prueft die Seite)', $e['fehler'] === [] && ($e['werte']['kontakt_telefon'] ?? null) === '');

// 4. logo_pfad (ueber kern_logo_pfad_gueltig)
pruefe('logo: uploads/logo.png ist gueltig', kern_logo_pfad_gueltig('uploads/logo.png') === true);
pruefe('logo: uploads/LOGO.WEBP ist gueltig', kern_logo_pfad_gueltig('uploads/LOGO.WEBP') === true);
pruefe('logo: uploads/logo.svg ist ungueltig (SVG entfernt)', kern_logo_pfad_gueltig('uploads/logo.svg') === false);
pruefe('logo: uploads/logo.exe ist ungueltig', kern_logo_pfad_gueltig('uploads/logo.exe') === false);
pruefe('logo: /etc/passwd ist ungueltig', kern_logo_pfad_gueltig('/etc/passwd') === false);
pruefe('logo: ../x.png ist ungueltig', kern_logo_pfad_gueltig('../x.png') === false);
pruefe('logo: https://evil/x.png ist ungueltig', kern_logo_pfad_gueltig('https://evil/x.png') === false);

// logo_pfad ueber die Pruefung
$e = kern_vereinsdaten_pruefen(['logo_pfad' => 'uploads/logo.svg']);
pruefe('logo_pfad mit svg ergibt Fehler in der Pruefung', $e['fehler'] !== []);

// 5. unbekannter Schluessel
$e = kern_vereinsdaten_pruefen(['farbe_primaer' => '#1f4e79']);
pruefe('unbekannter Schluessel ist ein Fehler', $e['fehler'] !== []);

// 6. Speichern bricht bei Pruefungsfehlern ab, bevor eine Verbindung aufgebaut wird.
// Stand ist hier nur Pflichtargument; die Pruefung der Werte greift vor jeder Verbindung.
$r = kern_vereinsdaten_speichern(['name' => ''], 'ci-test', ['name' => null]); // ci-test: Testwert, kein echter Benutzer
pruefe('speichern: Pruefungsfehler ergibt ok=false', $r['ok'] === false && $r['fehler'] !== []);

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . ' fehlgeschlagen.' . PHP_EOL;
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . PHP_EOL;
}
exit($fehlgeschlagen === [] ? 0 : 1);
