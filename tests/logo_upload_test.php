<?php
declare(strict_types=1);

// Tests fuer web/kern/logo.php. Ausfuehrung: php tests/logo_upload_test.php
// Testdaten werden im Test erzeugt, keine echten Bilder, keine Personendaten, keine Datenbank.
// - PNG: 1x1-Pixel, base64 im Test.
// - JPG und WebP: ueber GD erzeugt (imagejpeg, imagewebp), falls GD vorhanden ist.
//   Ohne GD: kleine synthetische Fixtures (2x2 Pixel, einfarbig), damit der Test ohne GD laeuft.
// - SVG-Text und Fliesstext.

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

/** Erzeugt ein 2x2-JPG. Mit GD ueber imagejpeg, sonst Fixture. */
function testbild_jpg(): string
{
    if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
        $im = imagecreatetruecolor(2, 2);
        imagefill($im, 0, 0, imagecolorallocate($im, 30, 90, 160));
        ob_start();
        imagejpeg($im);
        $daten = (string) ob_get_clean();
        unset($im);
        if ($daten !== '') {
            return $daten;
        }
    }
    return (string) base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhsjHBYWICwgIyYnKSopGR8tMC0oMCUoKSj/2wBDAQcHBwoIChMKChMoGhYaKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCj/wAARCAACAAIDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDz+iiivsz5Y//Z', true);
}

/** Erzeugt ein 2x2-WebP. Mit GD ueber imagewebp, sonst Fixture. */
function testbild_webp(): string
{
    if (function_exists('imagecreatetruecolor') && function_exists('imagewebp')) {
        $im = imagecreatetruecolor(2, 2);
        imagefill($im, 0, 0, imagecolorallocate($im, 30, 90, 160));
        ob_start();
        imagewebp($im);
        $daten = (string) ob_get_clean();
        unset($im);
        if ($daten !== '') {
            return $daten;
        }
    }
    return (string) base64_decode('UklGRjgAAABXRUJQVlA4ICwAAADQAQCdASoCAAIAAUAmJaACdLoB+AADsAD+8dyP/OJY6nd0H//IL1b5tjQAAA==', true);
}

echo 'GD verfuegbar: ' . (function_exists('imagecreatetruecolor') ? 'ja' : 'nein') . "\n";

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);
$svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"><script>alert(1)</script></svg>';
$text = 'Dies ist kein Bild.';
$jpg = testbild_jpg();
$webp = testbild_webp();

pruefe('Testdaten: PNG-Erzeugung gelungen', is_string($png) && $png !== '');
pruefe('Testdaten: JPG ist erkennbar als jpg', kern_logo_erkennen($jpg) === 'jpg');
pruefe('Testdaten: WebP ist erkennbar als webp', kern_logo_erkennen($webp) === 'webp');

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

// 3. Endung und Bildinhalt muessen zusammenpassen
$e = kern_logo_pruefen('logo.jpg', strlen($png), $png);
pruefe('PNG-Inhalt mit Endung .jpg wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.webp', strlen($png), $png);
pruefe('PNG-Inhalt mit Endung .webp wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.png', strlen($jpg), $jpg);
pruefe('JPG-Inhalt mit Endung .png wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.png', strlen($webp), $webp);
pruefe('WebP-Inhalt mit Endung .png wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.jpg', strlen($webp), $webp);
pruefe('WebP-Inhalt mit Endung .jpg wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.gif', strlen($png), $png);
pruefe('Endung .gif wird abgelehnt, auch mit Bildinhalt', $e['ok'] === false);

// 4. Bildendung ohne Bildinhalt
$e = kern_logo_pruefen('logo.png', strlen($text), $text);
pruefe('Text mit Endung .png wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('logo.webp', 0, '');
pruefe('leere Datei wird abgelehnt', $e['ok'] === false);

// 5. Erlaubte Dateien werden angenommen (PNG, JPG, WebP)
$e = kern_logo_pruefen('logo.png', strlen($png), $png);
pruefe('PNG mit Endung .png wird angenommen', $e['ok'] === true && $e['endung'] === 'png' && $e['fehler'] === []);

$e = kern_logo_pruefen('LOGO.PNG', strlen($png), $png);
pruefe('Endung .PNG in Grossbuchstaben wird angenommen', $e['ok'] === true);

$e = kern_logo_pruefen('logo.jpg', strlen($jpg), $jpg);
pruefe('JPG mit Endung .jpg wird angenommen', $e['ok'] === true && $e['endung'] === 'jpg' && $e['fehler'] === []);

$e = kern_logo_pruefen('Logo.JPG', strlen($jpg), $jpg);
pruefe('JPG mit Endung .JPG wird angenommen', $e['ok'] === true);

$e = kern_logo_pruefen('logo.webp', strlen($webp), $webp);
pruefe('WebP mit Endung .webp wird angenommen', $e['ok'] === true && $e['endung'] === 'webp' && $e['fehler'] === []);

$e = kern_logo_pruefen('Logo.WebP', strlen($webp), $webp);
pruefe('WebP mit Endung .WebP wird angenommen', $e['ok'] === true);

// 6. .jpeg ist nicht mehr erlaubt (auch mit JPG-Inhalt)
$e = kern_logo_pruefen('logo.jpeg', strlen($jpg), $jpg);
pruefe('Endung .jpeg mit JPG-Inhalt wird abgelehnt', $e['ok'] === false);

$e = kern_logo_pruefen('LOGO.JPEG', strlen($jpg), $jpg);
pruefe('Endung .JPEG wird abgelehnt', $e['ok'] === false);

// 7. Fehlermeldungen nennen weder Dateiname noch Pfad
$e = kern_logo_pruefen('geheim_name.jpg', strlen($png), $png);
$meldung = implode(' ', $e['fehler']);
pruefe('Fehlermeldung enthaelt keinen Dateinamen', $e['ok'] === false && !str_contains($meldung, 'geheim_name') && !str_contains($meldung, '/'));

// 8. Hilfsfunktionen
pruefe('Endung jpg ist erlaubt', kern_logo_endung_erlaubt('Foto.Jpg') === true);
pruefe('Endung webp ist erlaubt', kern_logo_endung_erlaubt('x.WEBP') === true);
pruefe('Endung jpeg ist nicht erlaubt', kern_logo_endung_erlaubt('x.jpeg') === false);
pruefe('Endung svg ist nicht erlaubt', kern_logo_endung_erlaubt('x.svg') === false);
pruefe('erkennen: Text ergibt null', kern_logo_erkennen($text) === null);
pruefe('erkennen: SVG ergibt null', kern_logo_erkennen($svg) === null);
pruefe('erkennen: PNG ergibt png', kern_logo_erkennen($png) === 'png');
pruefe('Pfad uploads/abc.png ist gueltig', kern_logo_pfad_gueltig('uploads/abc.png') === true);
pruefe('Pfad uploads/abc.jpg ist gueltig', kern_logo_pfad_gueltig('uploads/abc.jpg') === true);
pruefe('Pfad uploads/abc.webp ist gueltig', kern_logo_pfad_gueltig('uploads/abc.webp') === true);
pruefe('Pfad uploads/abc.jpeg ist ungueltig', kern_logo_pfad_gueltig('uploads/abc.jpeg') === false);
pruefe('Pfad uploads/abc.svg ist ungueltig', kern_logo_pfad_gueltig('uploads/abc.svg') === false);
pruefe('Pfad mit .. ist ungueltig', kern_logo_pfad_gueltig('uploads/../abc.png') === false);
pruefe('Mime fuer jpg ist image/jpeg', kern_logo_mime('jpg') === 'image/jpeg');
pruefe('Mime fuer webp ist image/webp', kern_logo_mime('webp') === 'image/webp');
pruefe('Mime fuer jpeg ist octet-stream (nicht mehr erlaubt)', kern_logo_mime('jpeg') === 'application/octet-stream');
pruefe('Mime fuer unbekannt ist octet-stream', kern_logo_mime('svg') === 'application/octet-stream');
pruefe('Datei-Pfad ohne gueltigen Eintrag ist null', kern_logo_datei_pfad('uploads/../abc.png') === null);
pruefe('Datei-Pfad mit absolutem Pfad ist null', kern_logo_datei_pfad('/etc/passwd') === null);

// 9. Alte Logo-Datei nach dem Ersetzen: nur innerhalb uploads/ und nur vorhandene Dateien
pruefe('Alte Datei: kein alter Wert, nichts loeschen', kern_logo_alte_datei_loeschen(null, 'uploads/neu.png') === false);
pruefe('Alte Datei: leerer Wert, nichts loeschen', kern_logo_alte_datei_loeschen('', 'uploads/neu.png') === false);
pruefe('Alte Datei: gleicher Pfad wie neu, nichts loeschen', kern_logo_alte_datei_loeschen('uploads/neu.png', 'uploads/neu.png') === false);
pruefe('Alte Datei: Verzeichnissprung wird nicht geloescht', kern_logo_alte_datei_loeschen('uploads/../../etc/passwd', 'uploads/neu.png') === false);
pruefe('Alte Datei: absoluter Pfad wird nicht geloescht', kern_logo_alte_datei_loeschen('/etc/passwd', 'uploads/neu.png') === false);
pruefe('Alte Datei: falsche Endung wird nicht geloescht', kern_logo_alte_datei_loeschen('uploads/alt.svg', 'uploads/neu.png') === false);
pruefe('Alte Datei: nicht vorhandene Datei gibt false', kern_logo_alte_datei_loeschen('uploads/gibt_es_nicht.png', 'uploads/neu.png') === false);

// 9b. Positivfall: vorhandene alte Logo-Datei im Upload-Ordner wird geloescht
$ordner = kern_logo_speicherordner();
$ordner_angelegt = false;
if (!is_dir($ordner)) {
    $ordner_angelegt = @mkdir($ordner, 0750, true);
}
pruefe('Test-Upload-Ordner ist verfuegbar', is_dir($ordner));
if (is_dir($ordner)) {
    $alt_name = 'ci-test-alt-' . bin2hex(random_bytes(8)) . '.png';
    $alt_pfad = $ordner . '/' . $alt_name;
    file_put_contents($alt_pfad, $png);
    pruefe('Positivfall: Testdatei im Upload-Ordner angelegt', is_file($alt_pfad));
    $geloescht = kern_logo_alte_datei_loeschen('uploads/' . $alt_name, 'uploads/neu.png');
    pruefe('Positivfall: Loeschen meldet true', $geloescht === true);
    pruefe('Positivfall: alte Datei ist danach weg', !file_exists($alt_pfad));
    if (file_exists($alt_pfad)) {
        @unlink($alt_pfad);
    }
    if ($ordner_angelegt) {
        @rmdir($ordner);
    }
}

// 9c. Negativfall: Pfad ausserhalb des Upload-Ordners wird nicht geloescht
$aussen = tempnam(sys_get_temp_dir(), 'logo_test_');
if ($aussen !== false) {
    file_put_contents($aussen, 'kein Logo');
    pruefe('Negativfall: absoluter Pfad ausserhalb wird nicht geloescht', kern_logo_alte_datei_loeschen($aussen, 'uploads/neu.png') === false);
    pruefe('Negativfall: Datei ausserhalb existiert noch (absoluter Pfad)', is_file($aussen));
    pruefe('Negativfall: Verzeichnissprung auf Datei ausserhalb wird nicht geloescht', kern_logo_alte_datei_loeschen('uploads/../' . basename($aussen), 'uploads/neu.png') === false);
    pruefe('Negativfall: Datei ausserhalb existiert noch (Verzeichnissprung)', is_file($aussen));
    @unlink($aussen);
}

// 10. Upload ohne echte Datei (kein is_uploaded_file) wird abgelehnt
$r = kern_logo_hochladen(['error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => '', 'name' => 'logo.png', 'size' => 0], 'ci-test', ['logo_pfad' => null]);
pruefe('Upload ohne Datei wird abgelehnt', $r['ok'] === false);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
