<?php
declare(strict_types=1);

// Tests fuer die Vorschau der Designwerte (M3-03). Ausfuehrung: php tests/designvorschau_test.php
// Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/CssVariablen.php';
require_once __DIR__ . '/../web/kern/gestaltung/vorschau.php';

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

/* Prueft, ob die oeffnenden und schliessenden Tags der verwendeten Elemente paarweise passen. */
function tags_ausgeglichen(string $html): bool
{
    preg_match_all('/<(\/?)(div|nav|h2|h3|p|span|style|section)\b[^>]*>/i', $html, $treffer, PREG_SET_ORDER);
    $stapel = [];
    foreach ($treffer as $t) {
        $name = strtolower($t[2]);
        if ($t[1] === '/') {
            if (array_pop($stapel) !== $name) {
                return false;
            }
        } else {
            $stapel[] = $name;
        }
    }
    return $stapel === [];
}

/* True, wenn die Vorschau fuer diese Werte abgelehnt wird. */
function wird_abgelehnt(array $werte): bool
{
    try {
        vc_designvorschau_html($werte);
        return false;
    } catch (InvalidArgumentException $ausnahme) {
        return true;
    }
}

$html = vc_designvorschau_html(DesignWerte::STANDARD);

// 1. Standardwerte ergeben Stil und Seitenausschnitt.
pruefe('Vorschau mit Standardwerten enthaelt Stilblock', str_contains($html, '<style id="vc-designvorschau-stil">'));
pruefe('Vorschau enthaelt den Ausschnitt', str_contains($html, '<div class="vc-vorschau">'));
pruefe('Vorschau enthaelt Kopf, Navigation, Ueberschrift, Text, Akzent und Schaltflaeche',
    str_contains($html, 'vc-vorschau-kopf') && str_contains($html, 'vc-vorschau-nav')
    && str_contains($html, '<h3 class="vc-vorschau-ueberschrift">') && str_contains($html, 'vc-vorschau-text')
    && str_contains($html, 'vc-vorschau-akzent') && str_contains($html, 'vc-vorschau-knopf'));

// 2. Gueltiges HTML: Tag-Paarung der verwendeten Elemente.
pruefe('Tags sind paarweise geschlossen (Standardwerte)', tags_ausgeglichen($html));
pruefe('Tags sind paarweise geschlossen (geaenderte Werte)', tags_ausgeglichen(vc_designvorschau_html([
    'farbe_primaer' => '#abcdef', 'schrift_ueberschrift' => 'serif', 'logo_position' => 'rechts', 'abstand' => 'grosszuegig',
])));
pruefe('Tag-Pruefung erkennt kaputtes HTML', !tags_ausgeglichen('<div><p>Text</div>'));

// 3. Alle neun Variablen werden ausgegeben.
foreach ([
    '--vc-farbe-primaer: #1f4e79;',
    '--vc-farbe-sekundaer: #6b7785;',
    '--vc-farbe-akzent: #e0a100;',
    '--vc-farbe-text: #1a1a1a;',
    '--vc-farbe-hintergrund: #ffffff;',
    '--vc-schrift-ueberschrift: ',
    '--vc-schrift-fliesstext: ',
    '--vc-logo-ausrichtung: flex-start;',
    '--vc-abstand: 1rem;',
] as $teil) {
    pruefe('Vorschau enthaelt ' . $teil, str_contains($html, $teil));
}

// 4. Geaenderte Werte werden uebernommen.
$geaendert = vc_designvorschau_html([
    'farbe_primaer' => '#abcdef',
    'schrift_ueberschrift' => 'serif',
    'logo_position' => 'rechts',
    'abstand' => 'grosszuegig',
]);
pruefe('Geaenderte Farbe wird uebernommen', str_contains($geaendert, '--vc-farbe-primaer: #abcdef;'));
pruefe('Geaenderte Ueberschriftsschrift wird uebernommen', str_contains($geaendert, '--vc-schrift-ueberschrift: Georgia, "Times New Roman", serif;'));
pruefe('Geaenderte Logo-Ausrichtung wird uebernommen', str_contains($geaendert, '--vc-logo-ausrichtung: flex-end;'));
pruefe('Geaenderter Abstand wird uebernommen', str_contains($geaendert, '--vc-abstand: 1.5rem;'));

// 5. Werte kommen nur aus den Listen: jede Auswahl erzeugt genau den Listenwert.
foreach (array_keys(DesignWerte::SCHRIFTEN) as $schluessel) {
    pruefe('Schrift ' . $schluessel . ' wird als Listenwert ausgegeben',
        str_contains(vc_designvorschau_html(['schrift_fliesstext' => $schluessel]),
            '--vc-schrift-fliesstext: ' . DesignWerte::SCHRIFTEN[$schluessel] . ';'));
}
foreach (DesignWerte::LOGO_POSITIONEN as $schluessel => $css) {
    pruefe('Logo-Position ' . $schluessel . ' wird als Listenwert ausgegeben',
        str_contains(vc_designvorschau_html(['logo_position' => $schluessel]), '--vc-logo-ausrichtung: ' . $css . ';'));
}
foreach (DesignWerte::ABSTAENDE as $schluessel => $css) {
    pruefe('Abstand ' . $schluessel . ' wird als Listenwert ausgegeben',
        str_contains(vc_designvorschau_html(['abstand' => $schluessel]), '--vc-abstand: ' . $css . ';'));
}

// 5a. Altwert systemsans (E-22): kein Listenwert mehr, wird auf den Arial-Stapel abgebildet.
pruefe('Altwert systemsans ist kein Listenwert', !array_key_exists('systemsans', DesignWerte::SCHRIFTEN));
pruefe('Altwert systemsans wird als Arial-Stapel ausgegeben (Fliesstext)',
    str_contains(vc_designvorschau_html(['schrift_fliesstext' => 'systemsans']), '--vc-schrift-fliesstext: Arial, Helvetica, sans-serif;'));
pruefe('Altwert systemsans wird als Arial-Stapel ausgegeben (Ueberschrift)',
    str_contains(vc_designvorschau_html(['schrift_ueberschrift' => 'systemsans']), '--vc-schrift-ueberschrift: Arial, Helvetica, sans-serif;'));
pruefe('Altwert systemsans wird nicht als eigener Stapel ausgegeben',
    !str_contains(vc_designvorschau_html(['schrift_fliesstext' => 'systemsans']), 'system-ui'));

// 6. Werte ausserhalb der Listen und freie Eingaben werden abgelehnt.
pruefe('Schrift als URL wird abgelehnt', wird_abgelehnt(['schrift_ueberschrift' => 'https://fonts.example.org/x.css']));
pruefe('Unbekannte Logo-Position wird abgelehnt', wird_abgelehnt(['logo_position' => 'oben']));
pruefe('Unbekannter Abstand wird abgelehnt', wird_abgelehnt(['abstand' => 'riesig']));
pruefe('Kurzform #fff wird abgelehnt', wird_abgelehnt(['farbe_primaer' => '#fff']));
pruefe('Injektion in Farbe wird abgelehnt', wird_abgelehnt(['farbe_text' => '#fff;}</style><script>alert(1)</script>']));
pruefe('Unbekannter Schluessel (freies CSS) wird abgelehnt', wird_abgelehnt(['custom_css' => 'body{color:red}']));
pruefe('Nicht-Text-Wert wird abgelehnt', wird_abgelehnt(['farbe_primaer' => ['#000000']]));

// 7. Escaping: Beispielname wird HTML-escaped, Tags bleiben intakt.
$angriff = vc_designvorschau_html(DesignWerte::STANDARD, '<b>x</b> & "y"</style><script>');
pruefe('Name wird escaped', str_contains($angriff, '&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot;&lt;/style&gt;&lt;script&gt;'));
pruefe('Name erzeugt keine rohen Tags', !str_contains($angriff, '<script') && !str_contains($angriff, '<b>x'));
pruefe('Tags bleiben nach Escaping paarweise', tags_ausgeglichen($angriff));
pruefe('Standardname ist Beispielverein', str_contains($html, 'Beispielverein'));

// 8. Nur Darstellung: keine externen Quellen, keine Bilder, keine Kontrastwarnung.
foreach (['http', 'url(', '@import', '<img', '<link', '<script', '<iframe', 'Kontrast', 'warnung'] as $verboten) {
    pruefe('Vorschau enthaelt nicht: ' . $verboten, !str_contains(strtolower($html), strtolower($verboten)));
}

// 9. Gleiche Eingabe ergibt gleiche Ausgabe.
pruefe('Ausgabe ist deterministisch', vc_designvorschau_html(DesignWerte::STANDARD) === $html);

// 10. Quelltext der Vorschau enthaelt keinen Datenbank- und keinen Netzzugriff.
$quelltext = (string) file_get_contents(__DIR__ . '/../web/kern/gestaltung/vorschau.php');
pruefe('Quelltext der Vorschau lesbar', $quelltext !== '');
pruefe('Quelltext ohne Datenbankzugriff', preg_match('/\b(PDO|mysqli|INSERT|UPDATE|DELETE|DROP|TRUNCATE|SELECT)\b/', $quelltext) !== 1);
pruefe('Quelltext ohne Netzzugriff', preg_match('/https?:|curl|fopen|file_get_contents\(/i', $quelltext) !== 1);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
