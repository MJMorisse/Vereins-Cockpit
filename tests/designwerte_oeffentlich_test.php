<?php
declare(strict_types=1);

// Tests fuer die Designwerte auf den oeffentlichen Seiten (M3-05). Ausfuehrung: php tests/designwerte_oeffentlich_test.php
// Keine Datenbank, keine Netzwerkzugriffe. VC_CONFIG_DIR zeigt auf einen nicht vorhandenen Ordner, damit der Lesefehler greift.

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/basis/vorlage.php';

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

$verein = ['name' => 'Testverein', 'logo' => false, 'email' => '', 'telefon' => ''];

// 1. Ausgabe: Stilblock steht nach der Verlinkung von style.css und vor </head>.
$html = vc_seite_html('start', 'Titel', $verein, '<p>x</p>', ['farbe_primaer' => '#abcdef', 'abstand' => 'grosszuegig']);
$pos_css = strpos($html, '<link rel="stylesheet" href="basis/style.css">');
$pos_stil = strpos($html, '<style id="vc-designwerte">');
$pos_kopf = strpos($html, '</head>');
pruefe('Ausgabe enthaelt style#vc-designwerte', $pos_stil !== false);
pruefe('Stilblock steht nach der Verlinkung von style.css', $pos_css !== false && $pos_stil !== false && $pos_stil > $pos_css);
pruefe('Stilblock steht vor </head>', $pos_stil !== false && $pos_kopf !== false && $pos_stil < $pos_kopf);
pruefe('Stilblock genau einmal', substr_count($html, '<style id="vc-designwerte">') === 1);
pruefe('Geaenderte Farbe wird ausgegeben', str_contains($html, '--vc-farbe-primaer: #abcdef;'));
pruefe('Geaenderter Abstand wird ausgegeben', str_contains($html, '--vc-abstand: 1.5rem;'));

// 2. Standardfall: Standardwerte ergeben die bisherigen Werte.
$std = vc_seite_html('start', 'Titel', $verein, '<p>x</p>', DesignWerte::STANDARD);
pruefe('Standardfall: Stilblock vorhanden', str_contains($std, '<style id="vc-designwerte">'));
pruefe('Standardfall: Primaerfarbe #1f4e79', str_contains($std, '--vc-farbe-primaer: #1f4e79;'));
pruefe('Standardfall: Text und Hintergrund', str_contains($std, '--vc-farbe-text: #1a1a1a;') && str_contains($std, '--vc-farbe-hintergrund: #ffffff;'));
pruefe('Standardfall: Abstand 1rem', str_contains($std, '--vc-abstand: 1rem;'));

// 3. Rueckfall in style.css entspricht den Standardwerten.
$css = (string) file_get_contents(__DIR__ . '/../web/basis/style.css');
$zuordnung = [
    ['--farbe-akzent', 'var(--vc-farbe-primaer, #1f4e79)', DesignWerte::STANDARD['farbe_primaer']],
    ['--farbe-text', 'var(--vc-farbe-text, #1a1a1a)', DesignWerte::STANDARD['farbe_text']],
    ['--farbe-hintergrund', 'var(--vc-farbe-hintergrund, #ffffff)', DesignWerte::STANDARD['farbe_hintergrund']],
    ['--abstand', 'var(--vc-abstand, 1rem)', DesignWerte::ABSTAENDE[DesignWerte::STANDARD['abstand']]],
];
foreach ($zuordnung as [$variable, $wert, $standard]) {
    pruefe('CSS: ' . $variable . ' verknuepft, Rueckfall = Standardwert',
        str_contains($css, $variable . ': ' . $wert . ';') && str_contains($wert, $standard));
}

// 4. Fehlerfall: Lesefehler liefert Standardwerte, ohne Ausnahme.
pruefe('Fehlerfall: Lesefehler liefert DesignWerte::STANDARD', dw_lesen_oeffentlich() === DesignWerte::STANDARD);
$ohne_angabe = vc_seite_html('start', 'Titel', $verein, '<p>x</p>');
pruefe('Fehlerfall: Seite ohne Angabe rendert mit Standardwerten', str_contains($ohne_angabe, '--vc-farbe-primaer: #1f4e79;'));
pruefe('Fehlerfall: Seite wird vollstaendig ausgegeben', str_contains($ohne_angabe, '<h1>Titel</h1>') && str_contains($ohne_angabe, '</html>'));

// 5. Ungueltige Werte: Rueckfall auf Standard, keine Injektion in den Stilblock.
$ungueltig = vc_seite_html('start', 'Titel', $verein, '<p>x</p>', ['farbe_primaer' => 'kaputt']);
pruefe('Ungueltige Werte: Seite wird ausgegeben', str_contains($ungueltig, '<h1>Titel</h1>'));
pruefe('Ungueltige Werte: Standardfarbe', str_contains($ungueltig, '--vc-farbe-primaer: #1f4e79;'));
$angriff = vc_seite_html('start', 'Titel', $verein, '<p>x</p>', ['farbe_text' => '#000000;}</style><script>x</script>']);
pruefe('Injektion: kein Script in der Ausgabe', !str_contains($angriff, '<script>x'));
pruefe('Injektion: genau ein schliessendes style-Tag (kein Ausbrechen)', substr_count($angriff, '</style>') === 1);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
