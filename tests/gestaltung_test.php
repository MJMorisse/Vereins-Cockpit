<?php
declare(strict_types=1);

// Tests fuer core/Gestaltung. Ausfuehrung: php tests/gestaltung_test.php
// Keine Abhaengigkeiten, keine Datenbank noetig.

require_once __DIR__ . '/../core/Gestaltung/DesignWerte.php';
require_once __DIR__ . '/../core/Gestaltung/CssVariablen.php';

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

// 1. Standardwerte sind gueltig.
$e = DesignWerte::pruefe(DesignWerte::STANDARD);
pruefe('Standardwerte sind gueltig', $e['fehler'] === []);

// 2. Hex-Farbe wird akzeptiert und klein geschrieben.
$e = DesignWerte::pruefe(['farbe_primaer' => '#1F4E79']);
pruefe('Hex-Farbe wird akzeptiert und normalisiert', $e['fehler'] === [] && $e['werte']['farbe_primaer'] === '#1f4e79');

// 3. Kurzform wird abgelehnt.
$e = DesignWerte::pruefe(['farbe_primaer' => '#fff']);
pruefe('Kurzform #fff wird abgelehnt', isset($e['fehler']['farbe_primaer']));

// 4. Farbnamen und Injektionsversuche werden abgelehnt.
$angriffe = ['red', 'url(http://example.org/x)', '#fff;}body{display:none', '<script>alert(1)</script>', '#1f4e79</style>', ''];
foreach ($angriffe as $angriff) {
    $e = DesignWerte::pruefe(['farbe_text' => $angriff]);
    pruefe('Farbe wird abgelehnt: ' . $angriff, isset($e['fehler']['farbe_text']) && $e['werte'] === []);
}

// 5. Unbekannte Schluessel (z. B. freies CSS) werden abgelehnt.
$e = DesignWerte::pruefe(['custom_css' => 'body{color:red}', 'farbe_primaer' => '#123456']);
pruefe('Unbekannter Schluessel wird abgelehnt', isset($e['fehler']['custom_css']));
pruefe('Gueltiger Wert neben ungueltigem Schluessel bleibt im Ergebnis', ($e['werte']['farbe_primaer'] ?? null) === '#123456');

// 6. Schriften nur aus der Whitelist.
$e = DesignWerte::pruefe(['schrift_ueberschrift' => 'https://fonts.example.org/x.css']);
pruefe('Schrift ausserhalb der Whitelist wird abgelehnt', isset($e['fehler']['schrift_ueberschrift']));
$e = DesignWerte::pruefe(['schrift_fliesstext' => 'serif']);
pruefe('Schrift aus der Whitelist wird akzeptiert', $e['fehler'] === []);

// 7. Nur Text als Wert.
$e = DesignWerte::pruefe(['farbe_primaer' => ['#000000']]);
pruefe('Nicht-Text-Werte werden abgelehnt', isset($e['fehler']['farbe_primaer']));

// 8. Logo-Position und Abstand nur aus der Liste.
$e = DesignWerte::pruefe(['logo_position' => 'oben', 'abstand' => 'riesig']);
pruefe('Logo-Position und Abstand nur aus Liste', isset($e['fehler']['logo_position'], $e['fehler']['abstand']));

// 9. CSS-Ausgabe mit Standardwerten enthaelt alle Variablen.
$css = CssVariablen::ausgeben(DesignWerte::STANDARD);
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
    pruefe('CSS enthaelt ' . $teil, str_contains($css, $teil));
}
pruefe('CSS beginnt mit :root', str_starts_with($css, ':root {'));

// 10. CSS-Ausgabe uebernimmt geaenderte Werte.
$css = CssVariablen::ausgeben([
    'farbe_primaer' => '#abcdef',
    'schrift_ueberschrift' => 'serif',
    'logo_position' => 'rechts',
    'abstand' => 'grosszuegig',
]);
pruefe('CSS uebernimmt Farbe', str_contains($css, '--vc-farbe-primaer: #abcdef;'));
pruefe('CSS uebernimmt Schriftstapel', str_contains($css, '--vc-schrift-ueberschrift: Georgia, "Times New Roman", serif;'));
pruefe('CSS uebernimmt Logo-Ausrichtung', str_contains($css, '--vc-logo-ausrichtung: flex-end;'));
pruefe('CSS uebernimmt Abstand', str_contains($css, '--vc-abstand: 1.5rem;'));

// 11. CSS-Ausgabe verweigert ungueltige Werte.
try {
    CssVariablen::ausgeben(['farbe_primaer' => '#fff;}</style>']);
    pruefe('CSS-Ausgabe verweigert ungueltige Werte', false);
} catch (InvalidArgumentException $ausnahme) {
    pruefe('CSS-Ausgabe verweigert ungueltige Werte', true);
}

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
