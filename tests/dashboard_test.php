<?php
declare(strict_types=1);

// Tests fuer das Dashboard (M2-04): web/admin/dashboard_lib.php und web/admin/index.php.
// Ausfuehrung: php tests/dashboard_test.php
// Keine Datenbank noetig. Getestet werden: die Aufbereitung je Quelle (reine Funktionen, ohne Werte),
// das Zeitformat, die Platzhalter "folgt mit Modul", Anzeige der Zaehlungen und Leerzustaende im Quelltext,
// die Reihenfolge und die Schreibfreiheit (kein Schreib-SQL, nur ein Formular zur Abmeldung).
// NICHT getestet: Zaehlungen und Reihenfolge aus der echten Datenbank. Das wird auf vc_staging geprueft.
// Testdaten sind frei erfunden; es gibt keine Personendaten.

require_once __DIR__ . '/../web/admin/dashboard_lib.php';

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

$lib = (string) file_get_contents(__DIR__ . '/../web/admin/dashboard_lib.php');
$index = (string) file_get_contents(__DIR__ . '/../web/admin/index.php');

// 1. Aufbereitung je Quelle (Testdaten).
$z = vc_dashboard_zeile('vereinsdaten', ['schluessel' => 'kontakt_email', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Vereinsangaben: Bereich', $z['bereich'] === 'Vereinsangaben');
pruefe('Vereinsangaben: Feldname statt Schluessel', $z['was'] === 'Kontakt-E-Mail');

$z = vc_dashboard_zeile('seitentexte', ['schluessel' => 'impressum', 'feld' => 'text', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Seitentexte: Bereich', $z['bereich'] === 'Seitentexte');
pruefe('Seitentexte: Seite und Feld', $z['was'] === 'Impressum: Text');

$z = vc_dashboard_zeile('personen', ['feld' => 'mannschaft', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Personen-Zuordnung landet bei Mannschaften', $z['bereich'] === 'Mannschaften');
pruefe('Zuordnung: Feldname', $z['was'] === 'Zuordnung zu einer Mannschaft');

$z = vc_dashboard_zeile('personen', ['feld' => 'vorname', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Personen: Bereich', $z['bereich'] === 'Personen');
pruefe('Personen: Feld Vorname', $z['was'] === 'Vorname');

$z = vc_dashboard_zeile('trainingszeiten', ['feld' => 'wochentag', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Trainingszeiten: Bereich', $z['bereich'] === 'Trainingszeiten');
pruefe('Trainingszeiten: Feld Wochentag', $z['was'] === 'Wochentag');

$z = vc_dashboard_zeile('mannschaften', ['feld' => 'name', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Mannschaften-Protokoll: Bereich', $z['bereich'] === 'Mannschaften');
pruefe('Mannschaften-Protokoll: Feld Name', $z['was'] === 'Name');
pruefe('Mannschaften-Protokoll wird nicht als Trainingszeiten angezeigt', $z['bereich'] !== 'Trainingszeiten');
pruefe('Dashboard liest Mannschaften-Protokoll ueber die Kern-Funktion', str_contains($lib, 'kern_mannschaften_protokoll_letzte(VC_DASHBOARD_LIMIT)'));

pruefe('Unbekanntes Feld wird als Angabe angezeigt', vc_dashboard_feld('gibt_es_nicht') === 'Angabe');

// 2. Keine Werte in der Anzeige: genau vier Schluessel, keine alten oder neuen Werte.
$z = vc_dashboard_zeile('personen', ['feld' => 'email', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 10:00:00']);
pruefe('Zeile hat nur Bereich, Was, Zeitpunkt, Benutzer', array_keys($z) === ['bereich', 'was', 'zeitpunkt', 'benutzer']);
pruefe('Zeile enthaelt keinen alten oder neuen Wert', !array_key_exists('alter_wert', $z) && !array_key_exists('neuer_wert', $z));

// 3. Zeitformat.
pruefe('Zeitpunkt als TT.MM.JJJJ HH:MM', vc_dashboard_zeit('2026-12-23 09:01:30') === '23.12.2026 09:01');
pruefe('Unlesbarer Zeitpunkt bleibt unveraendert', vc_dashboard_zeit('kein Datum') === 'kein Datum');

// 4. Begrenzung der Liste.
pruefe('Liste auf 10 Eintraege begrenzt', VC_DASHBOARD_LIMIT === 10);

// 5. Platzhalter "folgt mit Modul" fuer Termine (M5-07) und Aufgaben (M5-10).
pruefe('Zwei Platzhalter "folgt mit Modul"', substr_count($index, 'folgt mit Modul') === 2);
pruefe('Platzhalter im Abschnitt Nächste Termine', preg_match('/id="h-termine".*?folgt mit Modul/s', $index) === 1);
pruefe('Platzhalter im Abschnitt Offene Aufgaben', preg_match('/id="h-aufgaben".*?folgt mit Modul/s', $index) === 1);

// 6. Zaehlungen und Leerzustaende (Quelltext der Startseite).
pruefe('Kacheln Personen, Mannschaften (aktiv), Trainingszeiten (aktiv)',
    str_contains($index, "'personen' => 'Personen'")
    && str_contains($index, "'mannschaften' => 'Mannschaften (aktiv)'")
    && str_contains($index, "'trainingszeiten' => 'Trainingszeiten (aktiv)'"));
pruefe('Zaehlung bei Lesefehler: gerade nicht verfügbar', str_contains($index, 'gerade nicht verfügbar'));
pruefe('Leerzustand Aenderungen', str_contains($index, 'Noch keine Änderungen protokolliert.'));
pruefe('Leerzustand Zaehlung 0', str_contains($index, 'Noch keine Einträge.'));
pruefe('Hinweis bei Lesefehler je Bereich', str_contains($index, 'Für diese Bereiche können die Änderungen gerade nicht geladen werden'));

// 7. Reihenfolge: neueste zuerst. Sortierung nach dem Rohzeitpunkt, vor der Formatierung.
pruefe('Reihenfolge: absteigend nach Zeitpunkt', str_contains($lib, "strcmp(\$b['zeitpunkt'], \$a['zeitpunkt'])"));
pruefe('Reihenfolge: Sortierung vor der Formatierung', strpos($lib, 'usort(') < strpos($lib, "vc_dashboard_zeit(\$z['zeitpunkt'])"));

// 8. Schreibfreiheit: kein Schreib-SQL, kein eigener Datenbankzugriff, nur ein Formular (Abmeldung).
$schreiben = '/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|DROP|ALTER|CREATE)\b/i';
pruefe('Schreibfreiheit: dashboard_lib.php ohne Schreib-SQL', preg_match($schreiben, $lib) !== 1);
pruefe('Schreibfreiheit: index.php ohne Schreib-SQL', preg_match($schreiben, $index) !== 1);
pruefe('Schreibfreiheit: dashboard_lib.php ohne eigenen Datenbankzugriff', !str_contains($lib, 'PDO') && preg_match('/\b(prepare|query|exec)\s*\(/', $lib) !== 1);
pruefe('Schreibfreiheit: genau ein Formular, das zur Abmeldung fuehrt', substr_count(strtolower($index), '<form') === 1 && str_contains($index, 'action="logout.php"'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
