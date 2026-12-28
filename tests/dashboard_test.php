<?php
declare(strict_types=1);

// Tests fuer das Dashboard (M2-04): web/admin/dashboard_lib.php und web/admin/index.php.
// Ausfuehrung: php tests/dashboard_test.php
// Keine Datenbank noetig. Getestet werden: die Aufbereitung je Quelle (reine Funktionen, ohne Werte),
// das Zeitformat, die Platzhalter "folgt mit Modul", Anzeige der Zaehlungen und Leerzustaende im Quelltext,
// die Reihenfolge und die Schreibfreiheit (kein Schreib-SQL; Formulare auf der Startseite nur zur Abmeldung und zur Modul-Freischaltung, Modul-Formular mit CSRF-Feld und Kern-Funktion).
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
pruefe('Block Letzte Änderungen steht nicht mehr auf der Übersicht', !str_contains($index, 'id="h-aenderungen"') && !str_contains($index, 'Noch keine Änderungen protokolliert.'));
pruefe('Leerzustand Zaehlung 0', str_contains($index, 'Noch keine Einträge.'));
pruefe('Kein Lesefehler-Hinweis zu Änderungen auf der Übersicht', !str_contains($index, 'Für diese Bereiche können die Änderungen gerade nicht geladen werden'));
pruefe('Menüpunkt Letzte Änderungen vorhanden (protokoll.php, Rechteprüfung)', str_contains($index, '<a href="protokoll.php">Letzte Änderungen</a>') && str_contains($index, "kern_recht_seite_erlaubt('protokoll.php'"));

// 7. Reihenfolge: neueste zuerst. Sortierung nach dem Rohzeitpunkt, vor der Formatierung.
pruefe('Reihenfolge: absteigend nach Zeitpunkt', str_contains($lib, "strcmp(\$b['zeitpunkt'], \$a['zeitpunkt'])"));
pruefe('Reihenfolge: Sortierung vor der Formatierung', strpos($lib, 'usort(') < strpos($lib, "vc_dashboard_zeit(\$z['zeitpunkt'])"));

// 8. Schreibfreiheit: kein Schreib-SQL, kein eigener Datenbankzugriff, nur ein Formular (Abmeldung).
$schreiben = '/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|DROP|ALTER|CREATE)\b/i';
pruefe('Schreibfreiheit: dashboard_lib.php ohne Schreib-SQL', preg_match($schreiben, $lib) !== 1);
pruefe('Schreibfreiheit: index.php ohne Schreib-SQL', preg_match($schreiben, $index) !== 1);
pruefe('Schreibfreiheit: dashboard_lib.php ohne eigenen Datenbankzugriff', !str_contains($lib, 'PDO') && preg_match('/\b(prepare|query|exec)\s*\(/', $lib) !== 1);
// Startseite: genau zwei Formulare. (a) Abmeldung (logout.php). (b) Modul-Freischaltung (index.php): nur mit CSRF-Feld,
// Pruefung vor dem Schreiben und Aufruf der Kern-Funktion vc_modul_freischaltung_setzen. Keine weiteren Schreibwege.
preg_match_all('/<form\b/i', $index, $alleFormulare);
pruefe('Schreibfreiheit: Startseite hat genau zwei Formulare', count($alleFormulare[0]) === 2);

$abmeldung = preg_match('/<form method="post" action="logout\.php">(.*?)<\/form>/s', $index, $treffer) === 1 ? $treffer[1] : null;
$modul = preg_match('/<form method="post" action="index\.php">(.*?)<\/form>/s', $index, $treffer) === 1 ? $treffer[1] : null;

pruefe('Schreibfreiheit: Abmeldeformular (POST auf logout.php) mit CSRF-Feld und Abmelden-Schaltflaeche',
    $abmeldung !== null && str_contains($abmeldung, 'name="csrf_token"') && str_contains($abmeldung, 'Abmelden'));
pruefe('Schreibfreiheit: Modul-Formular (POST auf index.php) hat CSRF-Feld',
    $modul !== null && str_contains($modul, 'name="csrf_token"'));
pruefe('Schreibfreiheit: Modul-Formular sendet nur aktion=modul_freischaltung',
    $modul !== null && str_contains($modul, 'name="aktion" value="modul_freischaltung"'));

// Verarbeitung des Modul-Formulars: nur der Block der POST-Auswertung, nicht die Anzeige.
$blockStart = strpos($index, "if (\$_SERVER['REQUEST_METHOD'] === 'POST' && vc_admin_post_text('aktion', 40) === 'modul_freischaltung')");
$blockEnde = strpos($index, "header('Cache-Control");
$modulBlock = $blockStart !== false && $blockEnde !== false && $blockEnde > $blockStart
    ? substr($index, $blockStart, $blockEnde - $blockStart)
    : '';
preg_match_all('/\b([a-z_][a-z0-9_]*)\s*\(/i', $modulBlock, $aufrufe);
$erlaubteAufrufe = ['if', 'vc_admin_post_text', 'vc_admin_csrf_pruefen', 'vc_modul_freischaltung_setzen', 'isset', 'is_string', 'implode'];
pruefe('Modul-Formular: Verarbeitung ruft nur CSRF-Pruefung, Eingabe und die Kern-Funktion auf',
    $modulBlock !== '' && array_diff(array_unique($aufrufe[1]), $erlaubteAufrufe) === []);
pruefe('Modul-Formular: Kern-Funktion genau einmal aufgerufen',
    substr_count($modulBlock, 'vc_modul_freischaltung_setzen(') === 1);
pruefe('Modul-Formular: Kern-Funktion nur im Erfolgszweig der CSRF-Pruefung',
    str_contains($modulBlock, 'if (!$csrfOk)')
    && strpos($modulBlock, 'if (!$csrfOk)') < strpos($modulBlock, 'vc_modul_freischaltung_setzen('));
pruefe('Schreibfreiheit: index.php ohne direkten Datenbankzugriff',
    !str_contains($index, 'PDO') && preg_match('/\b(prepare|query|exec)\s*\(/', $index) !== 1);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
