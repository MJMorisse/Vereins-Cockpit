<?php
declare(strict_types=1);

// Tests fuer das Aenderungsprotokoll der Vereinsangaben (web/kern/vereinsdaten.php).
// Ausfuehrung: php tests/vereinsdaten_protokoll_test.php
// Keine Datenbank noetig. Getestet werden: die reine Aenderungslogik, die Pflicht zum Benutzer
// (Abbruch vor jeder Verbindung) und die Migration (Spalten, keine verbotenen Woerter).
// NICHT getestet: Transaktion, Zeilensperre (FOR UPDATE) und der INSERT gegen MariaDB in
// kern_vereinsdaten_speichern(). Das braucht eine Testdatenbank und wird auf Staging geprueft.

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

// 1. Unveraenderte Werte erzeugen keine Protokollzeile (leer und NULL gelten als gleich).
$a = kern_vereinsdaten_aenderungen(
    ['name' => 'Musterverein', 'kontakt_email' => null],
    ['name' => 'Musterverein', 'kontakt_email' => '']
);
pruefe('keine Aenderung ergibt keine Protokollzeile', $a === []);

// 2. Nur geaenderte Schluessel erscheinen, je einmal.
$a = kern_vereinsdaten_aenderungen(
    ['name' => 'Alt', 'kontakt_email' => 'x@example.org'],
    ['name' => 'Neu', 'kontakt_email' => 'x@example.org']
);
pruefe('genau ein geaenderter Schluessel ergibt genau eine Zeile', count($a) === 1);
pruefe('Zeile nennt den geaenderten Schluessel', ($a[0]['schluessel'] ?? null) === 'name');
pruefe('Zeile enthaelt alten Wert', ($a[0]['alter_wert'] ?? null) === 'Alt');
pruefe('Zeile enthaelt neuen Wert', ($a[0]['neuer_wert'] ?? null) === 'Neu');

// 3. Mehrere Aenderungen: eine Zeile je Schluessel.
$a = kern_vereinsdaten_aenderungen(
    ['name' => 'Alt', 'kontakt_telefon' => null],
    ['name' => 'Neu', 'kontakt_telefon' => '0123 456']
);
pruefe('zwei geaenderte Schluessel ergeben zwei Zeilen', count($a) === 2);

// 4. Neuer Schluessel ohne Altzeile: alter Wert ist NULL.
$a = kern_vereinsdaten_aenderungen([], ['name' => 'Neu']);
pruefe('neuer Schluessel hat alten Wert NULL', count($a) === 1 && $a[0]['alter_wert'] === null && $a[0]['neuer_wert'] === 'Neu');

// 5. Wert geleert: neuer Wert ist NULL.
$a = kern_vereinsdaten_aenderungen(['kontakt_email' => 'a@example.org'], ['kontakt_email' => '']);
pruefe('geleerter Wert hat neuen Wert NULL', count($a) === 1 && $a[0]['neuer_wert'] === null && $a[0]['alter_wert'] === 'a@example.org');

// 6. Benutzer fehlt: Abbruch vor jeder Verbindung.
// Der Parameter ist Pflicht. Ohne Angabe bricht PHP den Aufruf mit ArgumentCountError ab,
// bevor die Funktion ausgefuehrt wird, also ohne Datenbankverbindung.
$ohneBenutzer = false;
try {
    kern_vereinsdaten_speichern(['name' => 'Musterverein']);
} catch (ArgumentCountError $e) {
    $ohneBenutzer = true;
}
pruefe('Aufruf ohne Benutzer wird abgelehnt (ArgumentCountError)', $ohneBenutzer);

// Leerer Benutzer: Meldung kommt aus der Pruefung vor der Verbindung. Eine Verbindungsmeldung
// (admin-db.env fehlt in der CI) waere ein Fehler dieses Tests. Der Stand ist hier nur Pflichtargument;
// die Benutzerpruefung kommt vor der Stand-Pruefung.
$r = kern_vereinsdaten_speichern(['name' => 'Musterverein'], '', ['name' => null]);
pruefe('leerer Benutzer ist ok=false', $r['ok'] === false);
pruefe('leerer Benutzer: Meldung nennt Benutzer (vor Verbindung)', str_contains(implode(' ', $r['fehler']), 'Benutzer fehlt'));

$r = kern_vereinsdaten_speichern(['name' => 'Musterverein'], '   ', ['name' => null]);
pruefe('Benutzer nur aus Leerzeichen ist ok=false', $r['ok'] === false);

$r = kern_vereinsdaten_speichern(['name' => 'Musterverein'], str_repeat('b', 129), ['name' => null]);
pruefe('Benutzer mit 129 Zeichen ist ok=false', $r['ok'] === false);

// 7. Migration 0002: Tabelle und Spalten vorhanden, keine verbotenen Woerter.
$migration = __DIR__ . '/../db/migrations/0002_vereinsdaten_protokoll.sql';
$sql = is_file($migration) ? (string) file_get_contents($migration) : '';
pruefe('Migration 0002 ist vorhanden', $sql !== '');
pruefe('Migration legt kern_vereinsdaten_protokoll an', str_contains($sql, 'CREATE TABLE kern_vereinsdaten_protokoll'));
foreach (['id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', 'schluessel VARCHAR(64)', 'alter_wert TEXT NULL', 'neuer_wert TEXT NULL', 'benutzer VARCHAR(128)', 'zeitpunkt DATETIME'] as $spalte) {
    pruefe('Migration enthaelt: ' . $spalte, str_contains($sql, $spalte));
}
pruefe('Migration enthaelt keine verbotenen Woerter', preg_match('/DROP|DELETE|TRUNCATE/i', $sql) !== 1);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
