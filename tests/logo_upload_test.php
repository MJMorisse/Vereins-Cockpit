<?php
declare(strict_types=1);

// Tests fuer web/kern/logo.php. Ausfuehrung: php tests/logo_upload_test.php
// Testdaten werden im Test erzeugt: ein synthetisches 1x1-Pixel-PNG, SVG-Text und Fliesstext.
// Keine echten Bilder, keine Personendaten, keine Datenbank.

require_once __DIR__ . '/../web/kern/logo.php';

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

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);
$svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>alert(1)</script></svg>';
$text = 'Dies ist kein Bild.';

pruefe('Testdaten: PNG-Erzeugung gelungen', is_string($png) && $png !== '');

// 1. SVG wird abgelehnt (Endung und Inhalt)
$e = kern_logo_pruefen('logo.svg', strlen($svg), $svg);
pruefe('SVG mit Endung .svg wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.png', strlen($svg), $svg);
pruefe('SVG-Inhalt mit Endung .png wird abgelehnt', $e['ok'] === false);

// 2. Datei ueber 2 MB wird abgelehnt
$e = kern_logo_pruefen('logo.png', KERN_LOGO_MAX_BYTES + 1, $png);
pruefe('Groesse 2 MB + 1 Byte wird abgelehnt', $e['ok'] === false);

$gross = $png . str_repeat("\0", KERN_LOGO_MAX_BYTES);
$e = kern_logo_pruefen('logo.png', strlen($gross), $gross);
pruefe('Inhalt ueber 2 MB wird abgelehnt', $e['ok'] === false);

// 3. Falsche Endung mit echtem Bildinhalt
$e = kern_logo_pruefen('logo.jpg', strlen($png), $png);
pruefe('PNG-Inhalt mit Endung .jpg wird nach Inhalt als png erkannt', $e['ok'] === true && $e['endung'] === 'png');

$e = kern_logo_pruefen('logo.gif', strlen($png), $png);
pruefe('Endung .gif wird abgelehnt, auch mit Bildinhalt', $e['ok'] === false);

// 4. Bildendung ohne Bildinhalt
$e = kern_logo_pruefen('logo.png', strlen($text), $text);
pruefe('Text mit Endung .png wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.webp', 0, '');
pruefe('leere Datei wird abgelehnt', $e['ok'] === false);

// 5. Erlaubte Datei wird angenommen
$e = kern_logo_pruefen('logo.png', strlen($png), $png);
pruefe('PNG mit Endung .png wird angenommen', $e['ok'] === true && $e['endung'] === 'png' && $e['fehler'] === []);

$e = kern_logo_pruefen('LOGO.PNG', strlen($png), $png);
pruefe('Endung in Grossbuchstaben wird angenommen', $e['ok'] === true);

// 6. Hilfsfunktionen
pruefe('Endung jpg ist erlaubt', kern_logo_endung_erlaubt('Foto.Jpg') === true);
pruefe('Endung svg ist nicht erlaubt', kern_logo_endung_erlaubt('x.svg') === false);
pruefe('erkennen: Text ergibt null', kern_logo_erkennen($text) === null);
pruefe('erkennen: SVG ergibt null', kern_logo_erkennen($svg) === null);
pruefe('erkennen: PNG ergibt png', kern_logo_erkennen($png) === 'png');
pruefe('Pfad uploads/abc.png ist gueltig', kern_logo_pfad_gueltig('uploads/abc.png') === true);
pruefe('Pfad uploads/abc.svg ist ungueltig', kern_logo_pfad_gueltig('uploads/abc.svg') === false);
pruefe('Pfad mit .. ist ungueltig', kern_logo_pfad_gueltig('uploads/../abc.png') === false);
pruefe('Mime fuer jpg ist image/jpeg', kern_logo_mime('jpg') === 'image/jpeg');
pruefe('Mime fuer unbekannt ist octet-stream', kern_logo_mime('svg') === 'application/octet-stream');
pruefe('Datei-Pfad ohne gueltigen Eintrag ist null', kern_logo_datei_pfad('uploads/../abc.png') === null);

// 7. Upload ohne echte Datei (kein is_uploaded_file) wird abgelehnt
$r = kern_logo_hochladen(['error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => '', 'name' => 'logo.png', 'size' => 0], 'ci-test');
pruefe('Upload ohne Datei wird abgelehnt', $r['ok'] === false);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
