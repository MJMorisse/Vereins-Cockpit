<?php
declare(strict_types=1);

// Tests fuer die oeffentlichen Seiten: Vorlage, Menue, Maskierung, Inhalte.
// Ausfuehrung: php tests/basis_seiten_test.php
// Keine Datenbank noetig. VC_CONFIG_DIR zeigt auf einen nicht vorhandenen Ordner, damit der Platzhalter "Ihr Verein" greift.
// Hinweis: Der HTTP-Status (200/404) je Seite wird nicht hier geprueft, sondern im Pull Request (Testseite).

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/basis/seiten.php';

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

$verein = ['name' => '<b>Test</b>', 'logo' => false, 'email' => 'info@example.invalid', 'telefon' => '0123 456789'];

// Menue in fester Reihenfolge
$menue = vc_menue_html('aktuelles');
$positionen = [];
foreach (['index.php', 'aktuelles.php', 'kontakt.php', 'impressum.php', 'datenschutz.php'] as $ziel) {
    $positionen[] = strpos($menue, 'href="' . $ziel . '"');
}
pruefe('Menue: feste Reihenfolge', $positionen === array_values(array_unique($positionen)) && $positionen[0] !== false && $positionen === array_values($positionen) && $positionen[0] < $positionen[1] && $positionen[1] < $positionen[2] && $positionen[2] < $positionen[3] && $positionen[3] < $positionen[4]);
pruefe('Menue: aktive Seite genau einmal markiert', substr_count($menue, 'aria-current="page"') === 1);
pruefe('Menue: markiert Aktuelles', preg_match('/href="aktuelles\.php"[^>]*aria-current="page"/', $menue) === 1);

// Genau ein h1 je Seite, fuer jede Seite im Menue
foreach (VC_MENUE as $eintrag) {
    $html = vc_seite_html($eintrag['id'], 'Titel ' . $eintrag['id'], $verein, '<p>Inhalt</p>');
    pruefe('Seite ' . $eintrag['id'] . ': genau ein h1', substr_count($html, '<h1') === 1);
    pruefe('Seite ' . $eintrag['id'] . ': Titel vorhanden', str_contains($html, '<title>'));
    pruefe('Seite ' . $eintrag['id'] . ': Sprunglink zum Inhalt', str_contains($html, 'href="#inhalt"'));
}

// Maskierung: Vereinsname aus Eingabe wird nie als HTML ausgegeben
$html = vc_seite_html('start', $verein['name'], $verein, '');
pruefe('Maskierung: Name ist escaped', str_contains($html, '&lt;b&gt;Test&lt;/b&gt;') && !str_contains($html, '<b>Test</b>'));

// Platzhalter bei fehlenden Vereinsangaben (kein Vereinsname im Code)
$angaben = vc_vereinsangaben();
pruefe('Platzhalter: Ihr Verein bei fehlender DB', $angaben['name'] === 'Ihr Verein');

// Freitext: kein HTML aus Eingaben, Absaetze
$frei = vc_freitext_html("<img src=x onerror=alert(1)>\n\nZweiter Absatz");
pruefe('Freitext: HTML wird maskiert', !str_contains($frei, '<img') && str_contains($frei, '&lt;img'));
pruefe('Freitext: zwei Absaetze', substr_count($frei, '<p>') === 2);

// Textseiten
pruefe('Textseite ohne Eintrag: sichtbarer Hinweis', str_contains(seite_text_inhalt_html(null), 'nicht verfügbar'));
pruefe('Textseite: Text wird gerendert', str_contains(seite_text_inhalt_html(['titel' => 'T', 'text' => 'Abschnitt eins']), 'Abschnitt eins'));

// Kontaktseite
$kontakt = seite_kontakt_inhalt_html(['titel' => 'K', 'text' => 'Einleitung'], $verein);
pruefe('Kontakt: Name maskiert', str_contains($kontakt, '&lt;b&gt;Test') && !str_contains($kontakt, '<b>Test'));
pruefe('Kontakt: E-Mail als mailto-Link', str_contains($kontakt, 'href="mailto:info@example.invalid"'));
pruefe('Kontakt: Telefon gerendert', str_contains($kontakt, '0123 456789'));
pruefe('Kontakt: Einleitung gerendert', str_contains($kontakt, 'Einleitung'));
$ohne = seite_kontakt_inhalt_html(null, ['name' => 'X', 'logo' => false, 'email' => '', 'telefon' => '']);
pruefe('Kontakt: fehlende Angaben als "nicht angegeben"', substr_count($ohne, 'nicht angegeben') === 2);
pruefe('Kontakt: kein Formular', !str_contains($kontakt, '<form'));

// Aktuelles-Liste und Detail
pruefe('Aktuelles: leere Liste', str_contains(seite_aktuelles_liste_html([]), 'keine Meldungen'));
$liste = seite_aktuelles_liste_html([['id' => 7, 'titel' => '<script>x</script>', 'datum' => '2026-12-18', 'anreisser' => 'Anriss']]);
pruefe('Aktuelles: Titel maskiert', !str_contains($liste, '<script>') && str_contains($liste, '&lt;script&gt;'));
pruefe('Aktuelles: Link auf Detail', str_contains($liste, 'href="aktuelles.php?id=7"'));
pruefe('Aktuelles: Datum deutsch', str_contains($liste, '18.12.2026'));
$detail = seite_aktuelles_detail_html(['id' => 7, 'titel' => 'T', 'datum' => '2026-12-18', 'anreisser' => 'A', 'text' => '<script>alert(1)</script>']);
pruefe('Aktuelles-Detail: Text maskiert', !str_contains($detail, '<script>') && str_contains($detail, '&lt;script&gt;'));
pruefe('Datum: unlesbarer Wert unveraendert', seite_datum_de('kaputt') === 'kaputt');

// Startseite: hoechstens drei Meldungen, keine h1 im Inhalt
$vier = [];
for ($i = 1; $i <= 4; $i++) {
    $vier[] = ['id' => $i, 'titel' => 'T' . $i, 'datum' => '2026-12-0' . $i, 'anreisser' => 'A'];
}
$start = seite_start_inhalt_html($vier);
pruefe('Startseite: hoechstens drei Aktuelles-Links', substr_count($start, 'href="aktuelles.php?id=') === 3);
pruefe('Startseite: keine h1 im Inhalt', !str_contains($start, '<h1'));
pruefe('Startseite: leere Aktuelles-Liste', str_contains(seite_start_inhalt_html([]), 'Derzeit keine Meldungen'));

// Nicht gefunden
pruefe('404-Hinweis: Link zur Liste', str_contains(seite_nicht_gefunden_html(), 'aktuelles.php'));

// Mannschaften auf der Startseite (M4-05): nur Name, neutrale Hinweise, Platzhalter entfernt
$mannschaftenHtml = seite_start_inhalt_html([], [['name' => '<i>Alpha</i>', 'aktiv' => true], ['name' => 'Zweite', 'aktiv' => true]]);
pruefe('Startseite Mannschaften: Name maskiert', str_contains($mannschaftenHtml, '&lt;i&gt;Alpha&lt;/i&gt;') && !str_contains($mannschaftenHtml, '<i>Alpha</i>'));
$posAlpha = strpos($mannschaftenHtml, 'Alpha');
$posZweite = strpos($mannschaftenHtml, 'Zweite');
pruefe('Startseite Mannschaften: Reihenfolge der Liste', is_int($posAlpha) && is_int($posZweite) && $posAlpha < $posZweite);
pruefe('Startseite Mannschaften: leere Liste neutraler Hinweis', str_contains(seite_start_inhalt_html([], []), "Derzeit sind keine Mannschaften ver\u{00f6}ffentlicht."));
pruefe('Startseite Mannschaften: Lesefehler eigener Satz', str_contains(seite_start_inhalt_html([], null), "Die Mannschaften k\u{00f6}nnen derzeit nicht geladen werden."));
pruefe('Startseite Mannschaften: Platzhalter entfernt', !str_contains(seite_start_inhalt_html([], []), '<h2>Mannschaften</h2><p>folgt in K'));
pruefe('Startseite Mannschaften: Baustein enthaelt keine Kontaktangaben', preg_match('/mannschaften-liste.*?<\/ul>/s', $mannschaftenHtml, $mm) === 1 && preg_match('/@|telefon|training/i', $mm[0]) === 0);

// Sicherheitsguards im Quelltext
$kern = (string) file_get_contents(__DIR__ . '/../web/kern/aktuelles.php');
pruefe('Oeffentlich: nur veroeffentlichte Eintraege (Liste)', str_contains($kern, 'WHERE veroeffentlicht = 1 ORDER BY'));
pruefe('Oeffentlich: nur veroeffentlichte Eintraege (Einzel)', str_contains($kern, 'WHERE id = ? AND veroeffentlicht = 1'));

$basis = '';
foreach (array_merge(glob(__DIR__ . '/../web/basis/*.php') ?: [], glob(__DIR__ . '/../web/*.php') ?: []) as $datei) {
    $basis .= (string) file_get_contents($datei);
}
pruefe('Kein Vereinsname fest im Code (Seitendateien)', !str_contains($basis, 'Seckenhausen') && !str_contains($basis, 'TSG '));

$css = (string) file_get_contents(__DIR__ . '/../web/basis/style.css');
pruefe('CSS: zentrale Variablen vorhanden', str_contains($css, ':root') && str_contains($css, '--farbe-akzent'));
pruefe('CSS: keine Ausdruecke oder Imports', !str_contains($css, 'expression(') && !str_contains($css, '@import'));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
