<?php
declare(strict_types=1);

// Tests fuer web/kern/gestaltung. Ausfuehrung: php tests/gestaltung_test.php
// Keine Abhaengigkeiten, keine Datenbank noetig.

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

// 12. Relative Luminanz mit bekannten Werten.
pruefe('Luminanz Schwarz ist 0', abs(DesignWerte::relativeLuminanz('#000000') - 0.0) < 0.0001);
pruefe('Luminanz Weiss ist 1', abs(DesignWerte::relativeLuminanz('#ffffff') - 1.0) < 0.0001);

// 13. Kontrastverhaeltnis mit bekannten Werten.
pruefe('Kontrast Schwarz auf Weiss ist 21:1', abs(DesignWerte::kontrastverhaeltnis('#000000', '#ffffff') - 21.0) < 0.01);
pruefe('Kontrast ist reihenfolgeunabhaengig', abs(DesignWerte::kontrastverhaeltnis('#ffffff', '#000000') - 21.0) < 0.01);
pruefe('Kontrast Gleiche Farben ist 1:1', abs(DesignWerte::kontrastverhaeltnis('#1f4e79', '#1f4e79') - 1.0) < 0.0001);

// 14. Ausreichender Kontrast: keine Warnung, kein Fehler.
$e = DesignWerte::pruefe(['farbe_text' => '#000000', 'farbe_hintergrund' => '#ffffff', 'farbe_primaer' => '#1576d6']);
pruefe('Ausreichender Kontrast: keine Fehler', $e['fehler'] === []);
pruefe('Ausreichender Kontrast: keine Warnungen', $e['warnungen'] === []);
pruefe('Rueckgabe enthaelt Schluessel warnungen', array_key_exists('warnungen', $e));
pruefe('Rueckgabe enthaelt weiterhin werte', ($e['werte']['farbe_text'] ?? null) === '#000000');

// 15. Unter der Schwelle: Wert gespeichert, Warnung vorhanden, kein Fehler.
$e = DesignWerte::pruefe(['farbe_text' => '#999999', 'farbe_hintergrund' => '#ffffff']);
pruefe('Unter Schwelle: kein Fehler', $e['fehler'] === []);
pruefe('Unter Schwelle: Wert bleibt erhalten', ($e['werte']['farbe_text'] ?? null) === '#999999');
pruefe('Unter Schwelle: Warnung fuer Text/Hintergrund vorhanden', isset($e['warnungen']['farbe_text/farbe_hintergrund']));

// 16. Grenzfall nahe 4,5:1. #767676 auf Weiss ca. 4,54:1 (besteht), #777777 ca. 4,48:1 (faellt durch).
$verhaeltnis = DesignWerte::kontrastverhaeltnis('#767676', '#ffffff');
pruefe('Grenzfall #767676 liegt bei ca. 4,54:1', $verhaeltnis >= 4.5 && $verhaeltnis < 4.6);
$e = DesignWerte::pruefe(['farbe_text' => '#767676', 'farbe_hintergrund' => '#ffffff']);
pruefe('Grenzfall #767676 ohne Warnung fuer Text/Hintergrund', !isset($e['warnungen']['farbe_text/farbe_hintergrund']));
$e = DesignWerte::pruefe(['farbe_text' => '#777777', 'farbe_hintergrund' => '#ffffff']);
pruefe('Grenzfall #777777 mit Warnung', isset($e['warnungen']['farbe_text/farbe_hintergrund']));

// 17. Textfarbe gegen Primaerfarbe wird ebenfalls geprueft.
$e = DesignWerte::pruefe(['farbe_text' => '#1a1a1a', 'farbe_primaer' => '#1f4e79']);
pruefe('Text auf Primaerfarbe wird geprueft (Warnung bei Unterschreitung)', isset($e['warnungen']['farbe_text/farbe_primaer']));

// 18. Fehlende Farben werden mit Standardwerten ergaenzt.
// Standard-Hintergrund ist Weiss, Standard-Primaer ist dunkel: nur das Paar Text/Primaer wird gewarnt.
$e = DesignWerte::pruefe(['farbe_text' => '#000000']);
pruefe('Fehlende Farben: Hintergrund aus Standard (Weiss) ergaenzt, keine Warnung fuer Text/Hintergrund', !isset($e['warnungen']['farbe_text/farbe_hintergrund']));
pruefe('Fehlende Farben: Primaer aus Standard ergaenzt, Warnung fuer Text/Primaer', isset($e['warnungen']['farbe_text/farbe_primaer']));

// 19. Leere Eingabe: keine Fehler.
$e = DesignWerte::pruefe([]);
pruefe('Leere Eingabe: keine Fehler', $e['fehler'] === []);

// 20. Vereinsfarben (E-37): leer ist zulaessig, sonst #RRGGBB.
$e = DesignWerte::pruefe(['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '#ABCDEF']);
pruefe('Vereinsfarbe leer ist zulaessig', $e['fehler'] === [] && ($e['werte']['vereinsfarbe_1'] ?? null) === '');
pruefe('Vereinsfarbe 2 wird klein geschrieben', ($e['werte']['vereinsfarbe_2'] ?? null) === '#abcdef');
$e = DesignWerte::pruefe(['vereinsfarbe_3' => 'red']);
pruefe('Vereinsfarbe ausserhalb #RRGGBB wird abgelehnt', isset($e['fehler']['vereinsfarbe_3']));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
