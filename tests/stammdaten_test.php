<?php
declare(strict_types=1);

// Tests fuer die Stammdaten-Seite im Adminbereich (Asana 1221612862750835).
// Ausfuehrung: php tests/stammdaten_test.php
// Keine Datenbank noetig. Geprueft werden: Formular-Aufbau, Stand-Pflicht, Ablauf nach dem Absenden
// (mit Attrappe statt Datenbank: keine Aenderung, Konflikt, Erfolg), Validierung,
// Auswirkungsanzeige (dauerhaft vor dem Speichern, geaenderte Felder markiert) und die Verdrahtung der Seite (Quelltext, schwach).
// NICHT geprueft (nur mit echter Datenbank, auf test.vereinscockpit.app): tatsaechliches Schreiben,
// Transaktion, Zeilensperre (FOR UPDATE), Protokolleintrag und Konflikt gegen die echte Tabelle.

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
pruefe('Formular ohne Aenderung: Auswirkung dauerhaft sichtbar', str_contains($html, '<h2>Auswirkung</h2>') && str_contains($html, 'Name des Vereins – Startseite: Seitentitel und Kopfzeile</li>') && !str_contains($html, '(geändert)'));
pruefe('Formular: Auswirkung steht vor dem Speichern-Knopf', strpos($html, '<h2>Auswirkung</h2>') < strpos($html, '<button type="submit">Speichern</button>'));

// Werte werden escaped
$html = stammdaten_formular_html(['name' => '<b>x</b>"', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => null, 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', []);
pruefe('Formular: Wert wird escaped', str_contains($html, '&lt;b&gt;x&lt;/b&gt;&quot;') && !str_contains($html, '<b>x'));
pruefe('Formular: fehlender Stand wird leer dargestellt', str_contains($html, 'name="stand_name" value=""'));

// Meldungen im Formular
$html = stammdaten_formular_html(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => 'A', 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', ['Testmeldung <x>']);
pruefe('Formular: Meldung wird escaped ausgegeben', str_contains($html, 'Testmeldung &lt;x&gt;'));

$html = stammdaten_formular_html(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => 'A', 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', [], ['name' => 'Neu', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456']);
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

$r = kern_vereinsdaten_speichern(['name' => 'Neu', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456'], 'ci-test', ['name' => 'Alt']);
pruefe('Stand fuer geschriebenen Schluessel fehlt: ok=false', $r['ok'] === false);

$meldung = STAMMDATEN_MELDUNG_STAND_FEHLT;
pruefe('Meldung bei fehlendem Stand verstaendlich (neu laden, nichts gespeichert)', str_contains($meldung, 'neu') && str_contains($meldung, 'nichts gespeichert'));

// --- Validierung ---
pruefe('Validierung: gueltige Angaben ohne Fehler', stammdaten_pruefen(['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456']) === []);
pruefe('Validierung: Name leer', str_contains(implode(' ', stammdaten_pruefen(['name' => '', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456'])), 'name darf nicht leer sein'));
pruefe('Validierung: Name nur Leerzeichen', str_contains(implode(' ', stammdaten_pruefen(['name' => '   ', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456'])), 'name darf nicht leer sein'));
pruefe('Validierung: Name mit spitzen Klammern', stammdaten_pruefen(['name' => 'A<b>', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456']) !== []);
pruefe('Validierung: E-Mail ungueltig', str_contains(implode(' ', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => 'kaputt', 'kontakt_telefon' => '0123 456'])), 'kontakt_email'));
pruefe('Validierung: E-Mail ohne Domain ungueltig', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => 'a@', 'kontakt_telefon' => '0123 456']) !== []);
pruefe('Validierung: E-Mail leer ist nach Kern-Regel erlaubt', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456']) === []);
pruefe('Kontakt: nur E-Mail genuegt', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '']) === []);
pruefe('Kontakt: nur Telefon genuegt', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456']) === []);
pruefe('Kontakt: ohne E-Mail und Telefon Fehler', in_array(STAMMDATEN_MELDUNG_KONTAKT_FEHLT, stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '  ']), true));
pruefe('Kontakt: Name fehlt und Kontakt fehlt: beides gemeldet', count(stammdaten_pruefen(['name' => '', 'kontakt_email' => '', 'kontakt_telefon' => ''])) >= 2);
pruefe('Validierung: Telefon mit Buchstaben', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => 'abc']) !== []);
pruefe('Validierung: Telefon mit Sonderzeichen', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => '+49 (0) 123/456-7']) === []);
pruefe('Validierung: Telefon zu lang', stammdaten_pruefen(['name' => 'A', 'kontakt_email' => '', 'kontakt_telefon' => str_repeat('1', 31)]) !== []);
pruefe('Validierung: mehrere Fehler werden gesammelt', count(stammdaten_pruefen(['name' => '', 'kontakt_email' => 'x', 'kontakt_telefon' => ''])) >= 2);

// Werte aus POST: fehlend oder kein Text wird zu ''
$werte = stammdaten_werte_aus_post(['name' => ['x'], 'kontakt_email' => 'a@b.de']);
pruefe('Werte aus POST: Array wird zu leer', $werte['name'] === '' && $werte['kontakt_email'] === 'a@b.de' && $werte['kontakt_telefon'] === '');

// --- Aenderungserkennung (reine Logik) ---
$basis = ['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'];
pruefe('Geaendert: keine Aenderung', stammdaten_geaendert($basis, $basis) === []);
pruefe('Geaendert: Leerzeichen am Rand zaehlt nicht', stammdaten_geaendert(['name' => ' TSG ', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'], $basis) === []);
pruefe('Geaendert: nur Telefon', stammdaten_geaendert(['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '999'], $basis) === ['kontakt_telefon']);
pruefe('Geaendert: null im Stand gilt als leer', stammdaten_geaendert(['name' => 'TSG', 'kontakt_email' => '', 'kontakt_telefon' => '0123 456'], ['name' => 'TSG', 'kontakt_email' => null, 'kontakt_telefon' => '0123 456']) === []);

// --- Ablauf nach dem Absenden (Attrappe statt Datenbank) ---
$post = [
    'stand_name' => 'TSG', 'stand_kontakt_email' => 'info@example.de', 'stand_kontakt_telefon' => '0123 456',
    'name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456',
];

$aufrufe = 0;
$attrappe = function (array $w, string $b, array $s) use (&$aufrufe): array {
    $aufrufe++;
    return ['ok' => true, 'fehler' => [], 'alt' => []];
};

$z = stammdaten_post_verarbeiten($post, 'ci-test', $attrappe);
pruefe('Unveraendert: Hinweis Keine Änderung', in_array(STAMMDATEN_MELDUNG_KEINE_AENDERUNG, $z['meldungen'], true) && str_contains(implode(' ', $z['meldungen']), 'Keine Änderung'));
pruefe('Unveraendert: kein Speicherversuch', $aufrufe === 0);
pruefe('Unveraendert: keine Erfolgsmeldung', !in_array(STAMMDATEN_MELDUNG_GESPEICHERT, $z['meldungen'], true) && $z['gespeichert'] === null);
pruefe('Unveraendert: Stand und Werte bleiben', $z['stand'] === ['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'] && $z['werte']['name'] === 'TSG');

$z = stammdaten_post_verarbeiten(array_merge($post, ['name' => ' TSG ']), 'ci-test', $attrappe);
pruefe('Unveraendert nur Leerzeichen: kein Speicherversuch', $aufrufe === 0 && in_array(STAMMDATEN_MELDUNG_KEINE_AENDERUNG, $z['meldungen'], true));

$z = stammdaten_post_verarbeiten(array_merge($post, ['name' => 'Ungueltig<']), 'ci-test', $attrappe);
pruefe('Ungueltig: kein Speicherversuch', $aufrufe === 0 && $z['gespeichert'] === null && $z['werte']['name'] === 'Ungueltig<');

$uebergeben = null;
$attrappeMitStand = function (array $w, string $b, array $s) use (&$aufrufe, &$uebergeben): array {
    $aufrufe++;
    $uebergeben = ['werte' => $w, 'benutzer' => $b, 'stand' => $s];
    return ['ok' => true, 'fehler' => [], 'alt' => []];
};
$aufrufe = 0;
$z = stammdaten_post_verarbeiten(array_merge($post, ['name' => 'Neu']), 'ci-test', $attrappeMitStand);
pruefe('Geaendert: genau ein Speicherversuch', $aufrufe === 1);
pruefe('Geaendert: Speicher bekommt Werte, Benutzer und Stand', $uebergeben !== null && $uebergeben['werte']['name'] === 'Neu' && $uebergeben['benutzer'] === 'ci-test' && $uebergeben['stand']['name'] === 'TSG');
pruefe('Geaendert: Erfolg mit Bestaetigung', in_array(STAMMDATEN_MELDUNG_GESPEICHERT, $z['meldungen'], true) && $z['gespeichert']['name'] === 'Neu');
pruefe('Geaendert: nach Erfolg laedt die Seite aus der Datenbank', $z['werte'] === null && $z['stand'] === null);

$ohneStand = $post;
unset($ohneStand['stand_kontakt_email']);
$aufrufe = 0;
$z = stammdaten_post_verarbeiten($ohneStand, 'ci-test', $attrappe);
pruefe('Fehlender Stand: Meldung und kein Speicherversuch', in_array(STAMMDATEN_MELDUNG_STAND_FEHLT, $z['meldungen'], true) && $z['stand'] === null && $aufrufe === 0);

// Konflikt: Eingabe bleibt, Stand wird auf den aktuellen Wert gesetzt
$konflikt = function (array $w, string $b, array $s): array {
    return [
        'ok' => false,
        'konflikt' => true,
        'fehler' => [KERN_VEREINSDATEN_KONFLIKT_MELDUNG],
        'alt' => ['name' => 'Andere', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'],
    ];
};
$z = stammdaten_post_verarbeiten(array_merge($post, ['name' => 'Eigen']), 'ci-test', $konflikt);
pruefe('Konflikt: eigene Eingabe bleibt', $z['werte'] !== null && $z['werte']['name'] === 'Eigen');
pruefe('Konflikt: Stand auf aktuellen Wert gesetzt', $z['stand'] !== null && $z['stand']['name'] === 'Andere' && $z['stand']['kontakt_telefon'] === '0123 456');
pruefe('Konflikt: Konfliktmeldung enthalten', in_array(KERN_VEREINSDATEN_KONFLIKT_MELDUNG, $z['meldungen'], true));
pruefe('Konflikt: Hinweis, dass die Eingabe bleibt', in_array(STAMMDATEN_HINWEIS_KONFLIKT, $z['meldungen'], true));
pruefe('Konflikt: keine Erfolgsmeldung', $z['gespeichert'] === null && !in_array(STAMMDATEN_MELDUNG_GESPEICHERT, $z['meldungen'], true));

$html = stammdaten_formular_html($z['werte'], $z['stand'], 'T', $z['meldungen']);
pruefe('Konflikt im Formular: Eingabe im Feld', str_contains($html, 'name="name" maxlength="100" value="Eigen"'));
pruefe('Konflikt im Formular: Stand ist der aktuelle Wert', str_contains($html, 'name="stand_name" value="Andere"'));
pruefe('Konflikt im Formular: geaenderter Name markiert', str_contains($html, 'Name des Vereins – Startseite: Seitentitel und Kopfzeile <strong>(geändert)</strong>'));
pruefe('Konflikt im Formular: unveraenderter Telefon nicht markiert', str_contains($html, 'Kontakt-Telefon – Startseite: Fußzeile (Telefon)</li>') && !str_contains($html, 'Kontakt-Telefon – Startseite: Fußzeile (Telefon) <strong>'));
pruefe('Konfliktmeldung neutral (Wortlaut)', KERN_VEREINSDATEN_KONFLIKT_MELDUNG === 'Die Angaben wurden inzwischen von jemand anderem geändert. Bitte prüfen und erneut speichern.');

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

// --- Auswirkungsanzeige: dauerhaft, geaenderte Felder markiert ---
$stand3 = ['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'];
$html = stammdaten_formular_html(['name' => 'Neu', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'], $stand3, 'T', []);
pruefe('Auswirkung nur name: Kopfzeile markiert', str_contains($html, 'Name des Vereins – Startseite: Seitentitel und Kopfzeile <strong>(geändert)</strong>'));
pruefe('Auswirkung nur name: E-Mail-Fusszeile nicht markiert', str_contains($html, 'Kontakt-E-Mail – Startseite: Fußzeile (E-Mail)</li>') && !str_contains($html, 'Kontakt-E-Mail – Startseite: Fußzeile (E-Mail) <strong>'));
pruefe('Auswirkung nur name: Telefon-Fusszeile nicht markiert', !str_contains($html, 'Kontakt-Telefon – Startseite: Fußzeile (Telefon) <strong>'));

$html = stammdaten_formular_html(['name' => 'TSG', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '999'], $stand3, 'T', []);
pruefe('Auswirkung nur telefon: Telefon-Fusszeile markiert', str_contains($html, 'Kontakt-Telefon – Startseite: Fußzeile (Telefon) <strong>(geändert)</strong>'));
pruefe('Auswirkung nur telefon: Kopfzeile nicht markiert', !str_contains($html, 'Name des Vereins – Startseite: Seitentitel und Kopfzeile <strong>'));

$html = stammdaten_formular_html($stand3, $stand3, 'T', []);
pruefe('Auswirkung ohne Aenderung: Abschnitt bleibt, nichts markiert', str_contains($html, '<h2>Auswirkung</h2>') && !str_contains($html, '<strong>(geändert)</strong>'));

// --- Verdrahtung (Quelltext-Pruefung, schwach) ---
$seite = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten.php');
$lib = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten_lib.php');
pruefe('Seite: Anmeldung wird geprueft', str_contains($seite, 'vc_admin_angemeldet()') && str_contains($seite, "vc_admin_weiterleiten('login.php')"));
pruefe('Seite: CSRF wird geprueft', str_contains($seite, 'vc_admin_csrf_pruefen($gesendet, $token)'));
pruefe('Seite: Ablauf mit Kern-Schnittstelle als Speicher', str_contains($seite, 'stammdaten_post_verarbeiten(') && str_contains($seite, "'kern_vereinsdaten_speichern'"));
pruefe('Seite: kein direkter Schreibaufruf', !str_contains($seite, 'kern_vereinsdaten_speichern('));
pruefe('Lib: Speichern erst nach Aenderungspruefung', strpos($lib, 'stammdaten_geaendert($werte, $stand) === []') < strpos($lib, '$speichern($werte, $benutzer, $stand)'));
pruefe('Seite: kein JavaScript', !str_contains($seite, '<script'));
pruefe('Seite: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $seite) !== 1);
pruefe('Lib: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $lib) !== 1);

$index = (string) file_get_contents(__DIR__ . '/../web/admin/index.php');
pruefe('Startseite: Link auf stammdaten.php', str_contains($index, 'href="stammdaten.php"'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . ' fehlgeschlagen.' . PHP_EOL;
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . PHP_EOL;
}
exit($fehlgeschlagen === [] ? 0 : 1);
