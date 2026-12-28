<?php
declare(strict_types=1);

// Tests fuer die Vereinsfarben (M3-07): Ableitung, Validierung und Obergrenze.
// Ausfuehrung: php tests/vereinsfarben_test.php
// Keine Datenbank noetig. Speicherwege mit Datenbank: tests/designwerte_speicher_test.php.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/CssVariablen.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignSpeicher.php';

$fehlgeschlagen = [];
$anzahl = 0;

function vf_pruefe(string $name, bool $bedingung): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = $name;
    }
}

$std = DesignWerte::STANDARD;

// 1. Ohne Vereinsfarbe 1: Standardwerte fuer Primaer, Sekundaer und Akzent (E-37).
$a = DesignWerte::ableiten(['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '']);
vf_pruefe('Ohne V1: Primaer ist Standard', $a['farbe_primaer'] === $std['farbe_primaer']);
vf_pruefe('Ohne V1: Sekundaer ist Standard', $a['farbe_sekundaer'] === $std['farbe_sekundaer']);
vf_pruefe('Ohne V1: Akzent ist Standard', $a['farbe_akzent'] === $std['farbe_akzent']);

// 2. Nur Vereinsfarbe 1: alle drei Rollen uebernehmen sie.
$a = DesignWerte::ableiten(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '']);
vf_pruefe('Nur V1: Primaer = V1', $a['farbe_primaer'] === '#112233');
vf_pruefe('Nur V1: Sekundaer uebernimmt V1', $a['farbe_sekundaer'] === '#112233');
vf_pruefe('Nur V1: Akzent uebernimmt V1', $a['farbe_akzent'] === '#112233');

// 3. V1 und V2: Sekundaer = V2, Akzent fehlt und uebernimmt V1.
$a = DesignWerte::ableiten(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '#445566', 'vereinsfarbe_3' => '']);
vf_pruefe('V1+V2: Sekundaer = V2', $a['farbe_sekundaer'] === '#445566');
vf_pruefe('V1+V2: Akzent uebernimmt V1', $a['farbe_akzent'] === '#112233');

// 4. V1 und V3: Sekundaer uebernimmt V1, Akzent = V3.
$a = DesignWerte::ableiten(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '#778899']);
vf_pruefe('V1+V3: Sekundaer uebernimmt V1', $a['farbe_sekundaer'] === '#112233');
vf_pruefe('V1+V3: Akzent = V3', $a['farbe_akzent'] === '#778899');

// 5. Alle drei: Zuordnung 1 = Primaer, 2 = Sekundaer, 3 = Akzent.
$a = DesignWerte::ableiten(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '#445566', 'vereinsfarbe_3' => '#778899']);
vf_pruefe('Drei Farben: Primaer = V1', $a['farbe_primaer'] === '#112233');
vf_pruefe('Drei Farben: Sekundaer = V2', $a['farbe_sekundaer'] === '#445566');
vf_pruefe('Drei Farben: Akzent = V3', $a['farbe_akzent'] === '#778899');

// 6. Hex-Werte werden kleingeschrieben uebernommen.
$e = DesignWerte::pruefe(['vereinsfarbe_1' => '#ABCDEF']);
vf_pruefe('Grossbuchstaben werden normalisiert', $e['fehler'] === [] && $e['werte']['vereinsfarbe_1'] === '#abcdef');

// 7. Leere Vereinsfarben sind zulaessig (nicht gesetzt).
$e = DesignWerte::pruefe(['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '']);
vf_pruefe('Leere Vereinsfarben sind zulaessig', $e['fehler'] === []);

// 8. Ungueltige Hex-Werte werden je Feld abgewiesen.
foreach (['red', '#fff', '#12345g', '#1234567', 'url(x)', '#112233;}', ''] as $wert) {
    $e = DesignWerte::pruefe(['vereinsfarbe_2' => $wert]);
    if ($wert === '') {
        vf_pruefe('Leer ist bei V2 zulaessig (ohne V1 kein Fehler, nur Ableitung)', !isset($e['fehler']['vereinsfarbe_2']));
    } else {
        vf_pruefe('Ungueltige Vereinsfarbe wird abgewiesen: ' . $wert, isset($e['fehler']['vereinsfarbe_2']));
    }
}

// 9. Vereinsfarbe 2 oder 3 ohne Vereinsfarbe 1 wird abgewiesen.
$e = DesignWerte::pruefe(['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '#445566', 'vereinsfarbe_3' => '']);
vf_pruefe('V2 ohne V1 wird abgewiesen', isset($e['fehler']['vereinsfarbe_1']));
$e = DesignWerte::pruefe(['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '#778899']);
vf_pruefe('V3 ohne V1 wird abgewiesen', isset($e['fehler']['vereinsfarbe_1']));

// 10. Hoechstens drei Vereinsfarben: ein vierter Schluessel wird abgewiesen.
$e = DesignWerte::pruefe(['vereinsfarbe_4' => '#123456']);
vf_pruefe('Vierte Vereinsfarbe wird abgewiesen', isset($e['fehler']['vereinsfarbe_4']));
vf_pruefe('Genau drei Vereinsfarben-Schluessel', DesignWerte::VEREINSFARBEN === ['vereinsfarbe_1', 'vereinsfarbe_2', 'vereinsfarbe_3']);

// 11. Vervollstaendigen: abgeleitete Werte stehen in den Designwerten, die Vereinsfarben bleiben erhalten.
$v = DesignWerte::vervollstaendigen(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '#445566']);
vf_pruefe('Vervollstaendigt: Primaer aus V1', $v['farbe_primaer'] === '#112233');
vf_pruefe('Vervollstaendigt: Sekundaer aus V2', $v['farbe_sekundaer'] === '#445566');
vf_pruefe('Vervollstaendigt: Text bleibt Standard (E-37)', $v['farbe_text'] === $std['farbe_text']);
vf_pruefe('Vervollstaendigt: Hintergrund bleibt Standard (E-37)', $v['farbe_hintergrund'] === $std['farbe_hintergrund']);
vf_pruefe('Vervollstaendigt: V3 bleibt leer', $v['vereinsfarbe_3'] === '');

// 12. Eingegebene Primaerfarbe wird durch die Ableitung ersetzt (kein Override).
$v = DesignWerte::vervollstaendigen(['vereinsfarbe_1' => '', 'farbe_primaer' => '#abcdef']);
vf_pruefe('Altwert farbe_primaer wird nicht gegen Ableitung gewonnen', $v['farbe_primaer'] === $std['farbe_primaer']);

// 13. Ausgabe der CSS-Variablen folgt den Vereinsfarben.
$css = CssVariablen::ausgeben(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '#445566', 'vereinsfarbe_3' => '#778899']);
vf_pruefe('CSS: Primaer aus V1', str_contains($css, '--vc-farbe-primaer: #112233;'));
vf_pruefe('CSS: Sekundaer aus V2', str_contains($css, '--vc-farbe-sekundaer: #445566;'));
vf_pruefe('CSS: Akzent aus V3', str_contains($css, '--vc-farbe-akzent: #778899;'));

// 14. Auswirkung nennt den Bereich Vereinsfarben, keine Werte.
$texte = DesignSpeicher::auswirkungen(['vereinsfarbe_2']);
vf_pruefe('Auswirkung nennt Vereinsfarben', count($texte) === 1 && str_starts_with($texte[0], 'Vereinsfarben:'));

// 15. Aenderungsliste fuer Vereinsfarben: nur geaenderte Felder.
$aend = DesignSpeicher::aenderungen(
    ['vereinsfarbe_1' => '', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => ''],
    ['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '', 'vereinsfarbe_3' => '']
);
vf_pruefe('Aenderung: genau ein Feld', count($aend) === 1 && $aend[0]['schluessel'] === 'vereinsfarbe_1');

// 16. Schluesselliste fuer die Eingabe: Vereinsfarben statt Primaer/Sekundaer/Akzent.
$schl = DesignSpeicher::schluessel();
vf_pruefe('Eingabe enthaelt Vereinsfarben', in_array('vereinsfarbe_1', $schl, true) && in_array('vereinsfarbe_3', $schl, true));
vf_pruefe('Eingabe enthaelt keine abgeleiteten Farben', !in_array('farbe_primaer', $schl, true) && !in_array('farbe_akzent', $schl, true));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
