<?php
declare(strict_types=1);

// Tests fuer die Stammdaten-Seite im Adminbereich (Asana 1221612862750835).
// Ausfuehrung: php tests/stammdaten_test.php
// Keine Datenbank noetig. Getestet werden: Formular-Aufbau, Stand-Pflicht, Verhalten bei fehlendem Stand,
// Validierungsfaelle, Auswirkungszuordnung und die Verdrahtung der Seite (Quelltext, schwach).
// NICHT getestet: echtes Speichern, Zeilensperre und Konflikt mit Datenbank. Das wird auf test.vereinscockpit.app geprueft.

require_once __DIR__ . '/../web/admin/stammdaten_lib.php';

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

// --- Formular-Aufbau ---
$html = stammdaten_formular_html(
    ['name' => 'TSG Test', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'],
    ['name' => 'TSG Test', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'],
    'TOKEN123',
    []
);
pruefe('Formular: POST an stammdaten.php', str_contains($html, '<form method="post" action="stammdaten.php"'));
pruefe('Formular: CSRF-Feld mit Token', str_contains($html, 'name="csrf_token" value="TOKEN123"'));
pruefe('Formular: Stand-Feld fuer name', str_contains($html, 'name="stand_name" value="TSG Test"'));
pruefe('Formular: Stand-Feld fuer kontakt_email', str_contains($html, 'name="stand_kontakt_email" value="info@example.de"'));
pruefe('Formular: Stand-Feld fuer kontakt_telefon', str_contains($html, 'name="stand_kontakt_telefon" value="0123 456"'));
pruefe('Formular: Eingabefeld name mit Wert', str_contains($html, 'name="name" maxlength="100" value="TSG Test"'));
pruefe('Formular: Eingabefeld kontakt_email', str_contains($html, 'name="kontakt_email"'));
pruefe('Formular: Eingabefeld kontakt_telefon', str_contains($html, 'name="kontakt_telefon"'));
pruefe('Formular: Speichern-Schaltfläche', str_contains($html, '<button type="submit">Speichern</button>'));
pruefe('Formular: kein JavaScript', !str_contains($html, '<script'));

// Werte werden escaped
$html = stammdaten_formular_html(['name' => '<b>x</b>"', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => null, 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', []);
pruefe('Formular: Wert wird escaped', str_contains($html, '&lt;b&gt;x&lt;/b&gt;&quot;') && !str_contains($html, '<b>x'));
pruefe('Formular: fehlender Stand wird leer dargestellt', str_contains($html, 'name="stand_name" value=""'));

// Meldungen und Auswirkung im Formular
$html = stammdaten_formular_html(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => 'A', 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', ['Testmeldung <x>']);
pruefe('Formular: Meldung wird escaped ausgegeben', str_contains($html, 'Testmeldung &lt;x&gt;'));
pruefe('Formular: Auswirkung zeigt Kopfzeile', str_contains($html, 'Startseite: Seitentitel und Kopfzeile'));
pruefe('Formular: Auswirkung zeigt E-Mail in der Fusszeile', str_contains($html, 'Startseite: Fußzeile (E-Mail)'));
pruefe('Formular: Auswirkung zeigt Telefon in der Fusszeile', str_contains($html, 'Startseite: Fußzeile (Telefon)'));

$html = stammdaten_formular_html(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => 'A', 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', [], ['name' => 'Neu', 'kontakt_email' => '', 'kontakt_telefon' => '1']);
pruefe('Formular: Erfolg zeigt gespeicherte Werte', str_contains($html, 'Name des Vereins: Neu') && str_contains($html, 'Kontakt-E-Mail: (leer)'));

// --- Stand-Pflicht ---
$stand = stammdaten_stand_aus_post(['stand_name' => 'A', 'stand_kontakt_email' => '', 'stand_kontakt_telefon' => '0']);
pruefe('Stand: vollstaendig wird gelesen', $stand === ['name' => 'A', 'kontakt_email' => null, 'kontakt_telefon' => '0']);
pruefe('Stand: fehlendes Feld ergibt null', stammdaten_stand_aus_post(['stand_name' => 'A', 'stand_kontakt_email' => '']) === null);
pruefe('Stand: kein Text ergibt null', stammdaten_stand_aus_post(['stand_name' => ['x'], 'stand_kontakt_email' => '', 'stand_kontakt_telefon' => '']) === null);
pruefe('Stand: zu langer Wert ergibt null', stammdaten_stand_aus_post(['stand_name' => str_repeat('a', 2000), 'stand_kontakt_email' => '', 'stand_kontakt_telefon' => '']) === null);

// --- Verhalten bei fehlendem Stand (vor jeder Verbindung) ---
$r = kern_vereinsdaten_speichern(['name' => 'Neu'], 'ci-test', []);
pruefe('Leerer Stand: ok=false', $r['ok'] === false);
pruefe('Leerer Stand: keine Konfliktmarkierung', !isset($r['konflikt']));
pruefe('Leerer Stand: Meldung nennt den Stand', str_contains(implode(' ', $r['fehler']), 'Stand'));

$r = kern_vereinsdaten_speichern(['name' => 'Neu', 'kontakt_email' => '', 'kontakt_telefon' => '1'], 'ci-test', ['name' => 'Alt']);
pruefe('Stand fuer geschriebenen Schluessel fehlt: ok=false', $r['ok'] === false);

$meldung = STAMMDATEN_MELDUNG_STAND_FEHLT;
pruefe('Meldung bei fehlendem Stand verstaendlich (neu laden, nichts gespeichert)', str_contains($meldung, 'neu') && str_contains($meldung, 'nichts gespeichert'));

// --- Validierung ---
pruefe('Validierung: gueltige Angaben ohne Fehler', stammdaten_pruefen(['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456']) === []);
pruefe('Validierung: Name leer', count(stammdaten_pruefen(['name' => '', 'kontakt_email' => '', 'kontakt_telefon' => '1'])) >= 1 && str_contains(implode(' ', stammdaten_pruefen(['name' => '', 'kontakt_email' => '', 'kontakt_telefon' => '1'])), 'name darf nicht leer sein'));
pruefe('Validierung: Name nur Leerzeichen', str_contains(implode(' ', stammdaten_pruefen(['name' => '   ', 'kontakt_email' => '', 'kontakt_telefon' => '1'])), 'name darf nicht leer sein'));
pruefe('Validierung: Name mit spitzen Klammern', stammdaten_pruefen(['name' => 'A<b>', 'kontakt_email' => '', 'kontakt_telefon' => '1']) !== []);
pruefe('Validierung: E-Mail ungueltig', str_contains(implode(' ', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => 'kaputt', 'kontakt_telefon' => '1'])), 'kontakt_email'));
pruefe('Validierung: E-Mail ohne Domain ungueltig', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => 'a@', 'kontakt_telefon' => '1']) !== []);
pruefe('Validierung: E-Mail leer ist nach Kern-Regel erlaubt', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '1']) === []);
pruefe('Validierung: Telefon leer', in_array(STAMMDATEN_MELDUNG_TELEFON_LEER, stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '  ']), true));
pruefe('Validierung: Telefon mit Buchstaben', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => 'abc']) !== []);
pruefe('Validierung: Telefon mit Sonderzeichen', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '+49 (0) 123/456-7']) === []);
pruefe('Validierung: Telefon zu lang', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => str_repeat('1', 31)]) !== []);
pruefe('Validierung: mehrere Fehler werden gesammelt', count(stammdaten_pruefen(['name' => '', 'kontakt_email' => 'x', 'kontakt_telefon' => ''])) >= 3);

// Werte aus POST: fehlend oder kein Text wird zu ''
$werte = stammdaten_werte_aus_post(['name' => ['x'], 'kontakt_email' => 'a@b.de']);
pruefe('Werte aus POST: Array wird zu leer', $werte['name'] === '' && $werte['kontakt_email'] === 'a@b.de' && $werte['kontakt_telefon'] === '');

// --- Auswirkungszuordnung ---
$a = kern_vereinsdaten_auswirkungen(['name']);
pruefe('Auswirkung name: Kopfzeile', $a === ['Startseite: Seitentitel und Kopfzeile']);
$a = kern_vereinsdaten_auswirkungen(['kontakt_email']);
pruefe('Auswirkung kontakt_email: Fusszeile E-Mail', $a === ['Startseite: Fußzeile (E-Mail)']);
$a = kern_vereinsdaten_auswirkungen(['kontakt_telefon']);
pruefe('Auswirkung kontakt_telefon: Fusszeile Telefon', $a === ['Startseite: Fußzeile (Telefon)']);
$a = kern_vereinsdaten_auswirkungen(STAMMDATEN_FELDER);
pruefe('Auswirkung alle Stammdaten: drei Stellen', count($a) === 3);
$a = kern_vereinsdaten_auswirkungen(['kontakt_telefon', 'kontakt_telefon']);
pruefe('Auswirkung doppelte Eingabe: keine doppelte Stelle', count($a) === 1);

// --- Verdrahtung (Quelltext, schwach) ---
$seite = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten.php');
pruefe('Seite: Anmeldung wird geprueft', str_contains($seite, 'vc_admin_angemeldet()') && str_contains($seite, "vc_admin_weiterleiten('login.php')"));
pruefe('Seite: CSRF wird geprueft', str_contains($seite, 'vc_admin_csrf_pruefen($gesendet, $token)'));
pruefe('Seite: Speichern nur ueber Kern-Schnittstelle', str_contains($seite, 'kern_vereinsdaten_speichern($werte, $benutzer, $stand)'));
pruefe('Seite: Stand-Fehlen wird abgefangen', str_contains($seite, 'STAMMDATEN_MELDUNG_STAND_FEHLT'));
pruefe('Seite: kein JavaScript', !str_contains($seite, '<script'));
pruefe('Seite: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $seite) !== 1);

$lib = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten_lib.php');
pruefe('Lib: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $lib) !== 1);

$index = (string) file_get_contents(__DIR__ . '/../web/admin/index.php');
pruefe('Startseite: Link auf stammdaten.php', str_contains($index, 'href="stammdaten.php"'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . ' fehlgeschlagen.' . PHP_EOL;
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . PHP_EOL;
}
exit($fehlgeschlagen === [] ? 0 : 1);
