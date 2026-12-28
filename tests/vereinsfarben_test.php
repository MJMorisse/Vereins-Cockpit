<?php
declare(strict_types=1);

// Tests Vereinsfarben (M3-07.1, Entscheidungen E-37 und E-38). Ausfuehrung: php tests/vereinsfarben_test.php
// Keine Datenbank noetig. Die Uebernahme aus farbe_primaer/farbe_sekundaer laeuft im Speicherweg und wird in
// tests/db/designwerte_db_test.php (Fall 11) geprueft.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignSpeicher.php';
require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

$vf_fehlgeschlagen = [];
$vf_anzahl = 0;

function vf_pruefe(string $name, bool $bedingung): void
{
    global $vf_fehlgeschlagen, $vf_anzahl;
    $vf_anzahl++;
    if (!$bedingung) {
        $vf_fehlgeschlagen[] = $name;
    }
}

$vereinsfarben = DesignWerte::VEREINSFARBEN;

// 1. Genau drei Vereinsfarben, leer in den Standardwerten.
vf_pruefe('Genau drei Vereinsfarben', count($vereinsfarben) === 3);
vf_pruefe('Vereinsfarben sind in den Standardwerten leer', array_intersect_key(DesignWerte::STANDARD, array_flip($vereinsfarben)) === array_fill_keys($vereinsfarben, ''));

// 2. Pruefung: leer zulaessig, Hex normalisiert, Rest abgelehnt.
vf_pruefe('Leere Vereinsfarbe ist zulaessig', DesignWerte::pruefe(['vereinsfarbe_1' => ''])['fehler'] === []);
vf_pruefe('Vereinsfarbe wird klein geschrieben', (DesignWerte::pruefe(['vereinsfarbe_1' => '#ABCDEF'])['werte']['vereinsfarbe_1'] ?? null) === '#abcdef');
vf_pruefe('Vereinsfarbe ohne Hex wird abgelehnt', isset(DesignWerte::pruefe(['vereinsfarbe_1' => 'red'])['fehler']['vereinsfarbe_1']));

// 3. Ableitung ohne Vereinsfarbe 1: Startwert der Vorlage (kein Code-Standard fuer v2/v3).
$sportOhne = Templates::basis('sport', []);
vf_pruefe('Ohne Vereinsfarbe 1: Primaer aus Startwert Sport', $sportOhne['farbe_primaer'] === '#1576d6');
$sportNurV2 = Templates::basis('sport', ['vereinsfarbe_2' => '#112233']);
vf_pruefe('Vereinsfarbe 2 ohne 1 wird ignoriert', $sportNurV2['farbe_sekundaer'] === '#4d5a66');
vf_pruefe('Text im Startwert Sport ist #000000 (E-38)', $sportOhne['farbe_text'] === '#000000');
vf_pruefe('Text im Startwert Klubhaus ist #1a1a1a (E-38, keine Kontrastwarnung)', Templates::startwerte('vereinsseite')['farbe_text'] === '#1a1a1a');
vf_pruefe('Schlicht bleibt bei #1a1a1a', Templates::startwerte('schlicht')['farbe_text'] === '#1a1a1a');

// 4. Ableitung mit Vereinsfarbe 1: Primaer, Sekundaer und Akzent folgen der Vereinsfarbe 1 (E-37).
$nurV1 = Templates::basis('sport', ['vereinsfarbe_1' => '#ABCDEF']);
vf_pruefe('Vereinsfarbe 1 wirkt als Primaer', $nurV1['farbe_primaer'] === '#abcdef');
vf_pruefe('Fehlende Vereinsfarbe 2 uebernimmt Vereinsfarbe 1', $nurV1['farbe_sekundaer'] === '#abcdef');
vf_pruefe('Fehlende Vereinsfarbe 3 uebernimmt Vereinsfarbe 1', $nurV1['farbe_akzent'] === '#abcdef');
vf_pruefe('Text bleibt Startwert der Vorlage (E-38), Hintergrund Standard', $nurV1['farbe_text'] === '#000000' && $nurV1['farbe_hintergrund'] === '#ffffff');

// 5. Mit Vereinsfarbe 2 und 3.
$alle = Templates::basis(null, ['vereinsfarbe_1' => '#101010', 'vereinsfarbe_2' => '#202020', 'vereinsfarbe_3' => '#303030']);
vf_pruefe('Vereinsfarbe 2 wirkt als Sekundaer', $alle['farbe_sekundaer'] === '#202020');
vf_pruefe('Vereinsfarbe 3 wirkt als Akzent', $alle['farbe_akzent'] === '#303030');
vf_pruefe('Ohne Vorlage gilt der Code-Standard als Basis', Templates::basis(null, [])['farbe_primaer'] === DesignWerte::STANDARD['farbe_primaer']);

// 6. Overrides: Vereinsfarbe 1 wird gespeichert, eine gleiche Hauptfarbe nicht (E-34).
vf_pruefe(
    'Gleiche Hauptfarbe wie Vereinsfarbe 1 ist keine Abweichung',
    Templates::overrides('sport', ['vereinsfarbe_1' => '#abcdef', 'farbe_primaer' => '#abcdef']) === ['vereinsfarbe_1' => '#abcdef']
);
vf_pruefe(
    'Abweichender Akzent bleibt Detail-Override (E-36)',
    Templates::overrides('sport', ['vereinsfarbe_1' => '#abcdef', 'farbe_akzent' => '#000000']) === ['vereinsfarbe_1' => '#abcdef', 'farbe_akzent' => '#000000']
);

// 7. Vollstaendige Werte: Vereinsfarbe 1 steuert die Hauptfarbe.
$voll = Templates::vollstaendig('sport', ['vereinsfarbe_1' => '#abcdef']);
vf_pruefe('Vollstaendig: Hauptfarbe aus Vereinsfarbe 1', $voll['farbe_primaer'] === '#abcdef');

// 8. Auswirkung: Vereinsfarben nennen den Bereich Farben.
$aw = DesignSpeicher::auswirkungen(['vereinsfarbe_2']);
vf_pruefe('Vereinsfarbe nennt den Bereich Farben', count($aw) === 1 && str_starts_with($aw[0], 'Farben:'));

// 9. Dokumentation: E-38 steht in den Entscheidungen, E-37 verweist darauf.
$doku = (string) file_get_contents(__DIR__ . '/../docs/ENTSCHEIDUNGEN.md');
vf_pruefe('E-38 steht in docs/ENTSCHEIDUNGEN.md', str_contains($doku, '### E-38 '));
vf_pruefe('E-37 verweist auf E-38', preg_match('/### E-37 .*?E-38.*?### E-38 /s', $doku) === 1);

echo $vf_anzahl . ' Pruefungen, ' . count($vf_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($vf_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($vf_fehlgeschlagen === [] ? 0 : 1);
