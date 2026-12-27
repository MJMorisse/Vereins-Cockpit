<?php
declare(strict_types=1);

// M4-01 Seiten fertigstellen: statische Pruefungen fuer die oeffentlichen Seiten. Ohne Datenbank, ohne HTTP.
// Ausfuehrung: php tests/seiten_m4_01_test.php
// Nicht hier geprueft (Laufzeit noetig): HTTP-Status 200/404 je Seite, Darstellung bei 360 px, Tastaturbedienung.
// Diese Punkte bleiben Teil der Pruefung im Pull Request.

$wurzel = dirname(__DIR__);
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

function lese(string $pfad): string
{
    $inhalt = @file_get_contents($pfad);
    return $inhalt === false ? '' : $inhalt;
}

$seiten = ['index.php', 'aktuelles.php', 'kontakt.php', 'impressum.php', 'datenschutz.php'];
foreach ($seiten as $seite) {
    $pfad = $wurzel . '/web/' . $seite;
    $quelltext = lese($pfad);
    pruefe("Seite $seite: Datei vorhanden", is_file($pfad));
    pruefe("Seite $seite: gemeinsame Vorlage eingebunden", str_contains($quelltext, "require_once __DIR__ . '/basis/vorlage.php';"));
    pruefe("Seite $seite: Ausgabe ueber vc_seite_html", str_contains($quelltext, 'vc_seite_html('));
    pruefe("Seite $seite: keine eigene h1 im Quelltext", preg_match('/<h1[\s>]/i', $quelltext) === 0);
    pruefe("Seite $seite: kein fester Text im Code (Inhalte aus der Datenbank)", !str_contains($quelltext, '<p'));
    pruefe("Seite $seite: kein SQL in der Seitendatei", preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b|PDO/', $quelltext) === 0);
    pruefe("Seite $seite: kein Vereinsname fest im Code", !str_contains($quelltext, 'Seckenhausen') && !str_contains($quelltext, 'TSG '));
}

// Aktuelles: unbekannter oder unveroeffentlichter Eintrag liefert 404, Lesefehler 503 (nie 404).
$aktuelles = lese($wurzel . '/web/aktuelles.php');
pruefe('Aktuelles: unbekannter Eintrag liefert 404', str_contains($aktuelles, 'http_response_code(404)'));
pruefe('Aktuelles: Lesefehler liefert 503, nicht 404', str_contains($aktuelles, 'http_response_code(503)'));

// Kontakt: kein Formular in der Ausgabe.
$seitenFunktionen = lese($wurzel . '/web/basis/seiten.php');
pruefe('Kontakt: kein Formular in der Ausgabe', !str_contains($seitenFunktionen, '<form'));

// Vorlage: Menue in fester Reihenfolge, aktive Seite markiert, genau eine h1-Ausgabe, Maskierung ueber vc_e.
// Seit M4-10 Teil 2c liegt das Menue in web/kern/gestaltung/templates/menue.php (VC_MENUE, vc_menue_html).
$vorlage = lese($wurzel . '/web/basis/vorlage.php');
$menue = lese($wurzel . '/web/kern/gestaltung/templates/menue.php');
pruefe('Vorlage: bindet templates/menue.php ein', str_contains($vorlage, "require_once __DIR__ . '/../kern/gestaltung/templates/menue.php';"));
$reihe = ['start', 'aktuelles', 'kontakt', 'impressum', 'datenschutz'];
$lage = [];
foreach ($reihe as $id) {
    $lage[] = strpos($menue, "['id' => '" . $id . "'");
}
$geordnet = true;
foreach ($lage as $i => $position) {
    if ($position === false || ($i > 0 && $position <= $lage[$i - 1])) {
        $geordnet = false;
    }
}
pruefe('Menue: Reihenfolge in VC_MENUE', $geordnet);
pruefe('Menue: aktive Seite markiert (aria-current)', str_contains($menue, 'aria-current="page"'));
pruefe('Vorlage: genau eine h1-Ausgabe', substr_count($vorlage, "'<h1>'") === 1);
pruefe('Vorlage: Ausgaben maskiert ueber vc_e', str_contains($vorlage, 'function vc_e(') && str_contains($vorlage, 'ENT_QUOTES'));

// 404 fuer unbekannte Pfade: Staging-Konfiguration (nur lesen).
$nginx = lese($wurzel . '/deploy/nginx/vc-staging.conf');
pruefe('404: unbekannte Pfade auf Staging (try_files ... =404)', str_contains($nginx, 'try_files $uri $uri/ =404;'));

// Gestaltung: zentrale Datei, Variablen, sichtbarer Fokus, keine feste Breite ueber 360 px.
$css = lese($wurzel . '/web/basis/style.css');
pruefe('CSS: zentrale Variablen in :root', str_contains($css, ':root') && str_contains($css, '--farbe-akzent'));
pruefe('CSS: sichtbarer Fokus (focus-visible)', str_contains($css, 'focus-visible'));
pruefe('CSS: kein min-width', !str_contains($css, 'min-width'));
preg_match_all('/(?<![-\w])width:\s*(\d+)px/', $css, $treffer);
$breit = array_filter($treffer[1], static fn (string $px): bool => (int) $px > 360);
pruefe('CSS: keine feste Breite ueber 360 px', $breit === []);
pruefe('CSS: keine Ausdruecke oder Imports', !str_contains($css, 'expression(') && !str_contains($css, '@import'));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
