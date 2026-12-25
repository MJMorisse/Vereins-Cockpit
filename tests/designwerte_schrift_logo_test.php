<?php
declare(strict_types=1);

// Tests M3-06: Schrift, Sekundaerfarbe und Logo-Ausrichtung auf den oeffentlichen Seiten (E-22 bis E-24).
// Ausfuehrung: php tests/designwerte_schrift_logo_test.php
// Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/CssVariablen.php';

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

/** True, wenn CssVariablen::ausgeben() die Eingabe mit InvalidArgumentException ablehnt. */
function wirft_ungueltig(array $werte): bool
{
    try {
        CssVariablen::ausgeben($werte);
        return false;
    } catch (InvalidArgumentException $ausnahme) {
        return true;
    }
}

$css = (string) file_get_contents(__DIR__ . '/../web/basis/style.css');
$standardAusgabe = CssVariablen::ausgeben(DesignWerte::STANDARD);
$bisherigerStapel = 'Arial, Helvetica, sans-serif';

// 1. Ausgabe mit Standardwerten: alle drei Gruppen stehen in :root.
pruefe('Ausgabe: Schrift Fliesstext mit bisherigem Stapel', str_contains($standardAusgabe, '--vc-schrift-fliesstext: ' . $bisherigerStapel . ';'));
pruefe('Ausgabe: Schrift Ueberschrift mit bisherigem Stapel', str_contains($standardAusgabe, '--vc-schrift-ueberschrift: ' . $bisherigerStapel . ';'));
pruefe('Ausgabe: Sekundaerfarbe Standard', str_contains($standardAusgabe, '--vc-farbe-sekundaer: #6b7785;'));
pruefe('Ausgabe: Logo-Ausrichtung Standard links', str_contains($standardAusgabe, '--vc-logo-ausrichtung: flex-start;'));
pruefe('Ausgabe: beginnt mit :root', str_starts_with($standardAusgabe, ":root {\n"));

// 2. Ausgabe uebernimmt geaenderte Werte.
$geaendert = CssVariablen::ausgeben([
    'schrift_fliesstext' => 'serif',
    'schrift_ueberschrift' => 'serif',
    'farbe_sekundaer' => '#112233',
    'logo_position' => 'mitte',
]);
pruefe('Geaendert: Fliesstext mit Serifenstapel', str_contains($geaendert, '--vc-schrift-fliesstext: Georgia, "Times New Roman", serif;'));
pruefe('Geaendert: Ueberschrift mit Serifenstapel', str_contains($geaendert, '--vc-schrift-ueberschrift: Georgia, "Times New Roman", serif;'));
pruefe('Geaendert: Sekundaerfarbe uebernommen', str_contains($geaendert, '--vc-farbe-sekundaer: #112233;'));
pruefe('Geaendert: Logo mitte entspricht center', str_contains($geaendert, '--vc-logo-ausrichtung: center;'));

// 3. Standardwerte: bisheriges Aussehen.
pruefe('Standard: Fliesstext-Schluessel ist arial', DesignWerte::STANDARD['schrift_fliesstext'] === 'arial');
pruefe('Standard: Ueberschrift-Schluessel ist arial', DesignWerte::STANDARD['schrift_ueberschrift'] === 'arial');
pruefe('Standard: Stapel arial entspricht dem bisherigen Stapel aus style.css', DesignWerte::SCHRIFTEN['arial'] === $bisherigerStapel);
pruefe('Standard: Sekundaerfarbe unveraendert #6b7785', DesignWerte::STANDARD['farbe_sekundaer'] === '#6b7785');
pruefe('Standard: Logo links', DesignWerte::STANDARD['logo_position'] === 'links');
pruefe('Standard: Standardwerte sind gueltig', DesignWerte::pruefe(DesignWerte::STANDARD)['fehler'] === []);
pruefe('Standard: leere Eingabe ergibt dieselbe Ausgabe wie die Standardwerte', CssVariablen::ausgeben([]) === $standardAusgabe);

// 4. style.css: Rueckfall je Variable entspricht dem bisherigen bzw. Standardwert.
$zuordnung = [
    ['--schrift-basis', '--vc-schrift-fliesstext', $bisherigerStapel],
    ['--schrift-ueberschrift', '--vc-schrift-ueberschrift', $bisherigerStapel],
    ['--farbe-sekundaer', '--vc-farbe-sekundaer', '#6b7785'],
    ['--logo-ausrichtung', '--vc-logo-ausrichtung', 'flex-start'],
];
foreach ($zuordnung as [$variable, $quelle, $rueckfall]) {
    pruefe('CSS: ' . $variable . ' liest ' . $quelle . ' mit Rueckfall ' . $rueckfall,
        str_contains($css, $variable . ': var(' . $quelle . ', ' . $rueckfall . ');'));
}
pruefe('CSS: Kopfbereich richtet das Logo mit --logo-ausrichtung aus',
    preg_match('/\.kopf\s*\{[^}]*justify-content:\s*var\(--logo-ausrichtung\);/', $css) === 1);
pruefe('CSS: h1 und h2 nutzen --schrift-ueberschrift',
    preg_match('/\bh1\s*\{[^}]*font-family:\s*var\(--schrift-ueberschrift\);/', $css) === 1
    && preg_match('/\bh2\s*\{[^}]*font-family:\s*var\(--schrift-ueberschrift\);/', $css) === 1);
pruefe('CSS: Sekundaerfarbe wird in keiner Regel verwendet (ohne sichtbare Wirkung, E-23)',
    preg_match('/var\(--farbe-sekundaer\)/', $css) === 0);
pruefe('CSS: keine Importe und keine externen Quellen', preg_match('/@import|url\(|https?:/i', $css) === 0);

// 5. Fehlerfall: Werte ausserhalb der Listen und Injektion werden abgelehnt.
pruefe('Fehler: Schrift als URL wird abgelehnt', wirft_ungueltig(['schrift_fliesstext' => 'https://fonts.example.org/x.css']));
pruefe('Fehler: freier Schriftname wird abgelehnt', wirft_ungueltig(['schrift_ueberschrift' => 'Comic Sans MS']));
pruefe('Fehler: Schrift in anderer Schreibweise wird abgelehnt', wirft_ungueltig(['schrift_fliesstext' => 'Arial']));
pruefe('Fehler: Injektion ueber Schrift wird abgelehnt', wirft_ungueltig(['schrift_fliesstext' => 'serif; } body { display: none']));
pruefe('Fehler: Schrift als Liste statt Text wird abgelehnt', wirft_ungueltig(['schrift_fliesstext' => ['serif']]));
pruefe('Fehler: Logo-Position ausserhalb der Liste', wirft_ungueltig(['logo_position' => 'oben']));
pruefe('Fehler: Logo-Position als CSS-Ausdruck', wirft_ungueltig(['logo_position' => 'flex-start; color: red']));
pruefe('Fehler: Sekundaerfarbe als Kurzform', wirft_ungueltig(['farbe_sekundaer' => '#fff']));
pruefe('Fehler: Sekundaerfarbe als Farbname', wirft_ungueltig(['farbe_sekundaer' => 'red']));
pruefe('Fehler: Sekundaerfarbe mit Ausbruch aus dem Stilblock', wirft_ungueltig(['farbe_sekundaer' => '#6b7785</style>']));
$pruefung = DesignWerte::pruefe(['schrift_fliesstext' => 'comic']);
pruefe('Fehler: Pruefung meldet den Schluessel schrift_fliesstext', isset($pruefung['fehler']['schrift_fliesstext']));

// 6. Liste: genau die erlaubten Schluessel und Werte.
pruefe('Liste: Schriften sind genau serif, arial (Altwert systemsans nicht waehlbar, E-22)', array_keys(DesignWerte::SCHRIFTEN) === ['serif', 'arial']);
pruefe('Liste: Logo-Positionen sind genau links, mitte, rechts', array_keys(DesignWerte::LOGO_POSITIONEN) === ['links', 'mitte', 'rechts']);
pruefe('Liste: Logo-Werte sind flex-start, center, flex-end', array_values(DesignWerte::LOGO_POSITIONEN) === ['flex-start', 'center', 'flex-end']);
foreach (DesignWerte::SCHRIFTEN as $schluessel => $stapel) {
    pruefe('Liste: Schriftstapel ' . $schluessel . ' ohne URL oder Import', preg_match('/url\(|@import|https?:/i', $stapel) === 0);
    pruefe('Liste: Schrift ' . $schluessel . ' wird als Listenwert ausgegeben',
        str_contains(CssVariablen::ausgeben(['schrift_fliesstext' => $schluessel]), '--vc-schrift-fliesstext: ' . $stapel . ';'));
}
foreach (DesignWerte::LOGO_POSITIONEN as $schluessel => $wert) {
    pruefe('Liste: Logo ' . $schluessel . ' wird als Listenwert ausgegeben',
        str_contains(CssVariablen::ausgeben(['logo_position' => $schluessel]), '--vc-logo-ausrichtung: ' . $wert . ';'));
}

// 7. Sekundaerfarbe: gueltige Hex-Farben werden angenommen und klein geschrieben.
$normalisiert = DesignWerte::pruefe(['farbe_sekundaer' => '#ABCDEF']);
pruefe('Sekundaerfarbe: Grossschreibung wird normalisiert', $normalisiert['fehler'] === [] && $normalisiert['werte']['farbe_sekundaer'] === '#abcdef');
pruefe('Sekundaerfarbe: Ausgabe mit normalisierter Farbe', str_contains(CssVariablen::ausgeben(['farbe_sekundaer' => '#ABCDEF']), '--vc-farbe-sekundaer: #abcdef;'));

// 8. Altwert systemsans: Fallback auf den Arial-Stapel, kein eigener Stapel in der Ausgabe (E-22).
$altwert = CssVariablen::ausgeben(['schrift_fliesstext' => 'systemsans', 'schrift_ueberschrift' => 'systemsans']);
pruefe('Altwert systemsans: Fliesstext faellt auf Arial-Stapel zurueck', str_contains($altwert, '--vc-schrift-fliesstext: Arial, Helvetica, sans-serif;'));
pruefe('Altwert systemsans: Ueberschrift faellt auf Arial-Stapel zurueck', str_contains($altwert, '--vc-schrift-ueberschrift: Arial, Helvetica, sans-serif;'));
pruefe('Altwert systemsans: eigener Stapel wird nicht ausgegeben', !str_contains($altwert, 'system-ui'));
pruefe('Altwert systemsans: bleibt in DesignWerte::pruefe gueltig', DesignWerte::pruefe(['schrift_fliesstext' => 'systemsans'])['fehler'] === []);
pruefe('Altwert systemsans: nicht mehr in der Auswahl (E-22)', !array_key_exists('systemsans', DesignWerte::SCHRIFTEN));

// 9. Korrektur PR #130: Altwert systemsans wird beim Lesen zu arial (E-22). Ohne Datenbank.
require_once __DIR__ . '/../web/kern/gestaltung/designwerte_schnittstelle.php';
$gelesen = dw_altwerte_abbilden(['schrift_ueberschrift' => 'systemsans', 'schrift_fliesstext' => 'systemsans', 'farbe_primaer' => '#1f4e79']);
pruefe('Lesen: Altwert systemsans wird beim Lesen zu arial (Ueberschrift)', $gelesen['schrift_ueberschrift'] === 'arial');
pruefe('Lesen: Altwert systemsans wird beim Lesen zu arial (Fliesstext)', $gelesen['schrift_fliesstext'] === 'arial');
pruefe('Lesen: uebrige Werte bleiben unveraendert', $gelesen['farbe_primaer'] === '#1f4e79');
pruefe('Lesen: serif bleibt unveraendert', dw_altwerte_abbilden(['schrift_fliesstext' => 'serif'])['schrift_fliesstext'] === 'serif');
pruefe('Lesen: abgebildeter Altwert ergibt die Ausgabe des Arial-Stapels',
    str_contains(CssVariablen::ausgeben(dw_altwerte_abbilden(['schrift_fliesstext' => 'systemsans'])), '--vc-schrift-fliesstext: Arial, Helvetica, sans-serif;'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
