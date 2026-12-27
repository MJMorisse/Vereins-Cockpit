<?php
declare(strict_types=1);

// Tests fuer web/kern/gestaltung/kontrast.php (M3-04, Entscheidung E-17).
// Ausfuehrung: php tests/kontrast_test.php
// Keine Abhaengigkeiten, keine Datenbank noetig.

require_once __DIR__ . '/../web/kern/gestaltung/kontrast.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';

$kontrast_fehlgeschlagen = [];
$kontrast_anzahl = 0;

function kontrast_pruefe(string $name, bool $bedingung): void
{
    global $kontrast_fehlgeschlagen, $kontrast_anzahl;
    $kontrast_anzahl++;
    if (!$bedingung) {
        $kontrast_fehlgeschlagen[] = $name;
    }
}

// 1. Schwarz auf Weiss ergibt 21:1.
kontrast_pruefe('Schwarz auf Weiss ist 21:1', abs(Kontrast::verhaeltnis('#000000', '#ffffff') - 21.0) < 0.01);

// 2. Reihenfolge der Farben ist egal.
kontrast_pruefe('Reihenfolge ist egal', abs(Kontrast::verhaeltnis('#ffffff', '#000000') - 21.0) < 0.01);

// 3. Gleiche Farben ergeben 1:1.
kontrast_pruefe('Gleiche Farben ergeben 1:1', abs(Kontrast::verhaeltnis('#1f4e79', '#1f4e79') - 1.0) < 0.0001);

// 4. Standardfarben: Text auf Hauptfarbe 2,01:1 ist Warnung.
$standard = Kontrast::bewerte('#1a1a1a', '#1f4e79');
kontrast_pruefe('Standard Text auf Hauptfarbe ist 2,01:1', Kontrast::formatiere($standard['verhaeltnis']) === '2,01');
kontrast_pruefe('Standard Text auf Hauptfarbe ist nicht ausreichend', $standard['ausreichend'] === false);

// 5. Text auf Weiss (Standard) ist ausreichend.
kontrast_pruefe('Standard Text auf Weiss ist ausreichend', Kontrast::bewerte('#1a1a1a', '#ffffff')['ausreichend'] === true);

// 6. Grenzfall Text 4,5:1: #767676 besteht, #777777 nicht.
kontrast_pruefe('#767676 auf Weiss besteht (Text)', Kontrast::bewerte('#767676', '#ffffff')['ausreichend'] === true);
kontrast_pruefe('#777777 auf Weiss besteht nicht (Text)', Kontrast::bewerte('#777777', '#ffffff')['ausreichend'] === false);

// 7. Grosser Text: Mindestwert 3:1. #898989 (ca. 3,5:1) besteht fuer grossen Text, nicht fuer Text.
kontrast_pruefe('#898989 besteht fuer grossen Text', Kontrast::bewerte('#898989', '#ffffff', 'gross')['ausreichend'] === true);
kontrast_pruefe('#898989 besteht nicht fuer Text', Kontrast::bewerte('#898989', '#ffffff')['ausreichend'] === false);

// 8. Mindestwerte.
kontrast_pruefe('Mindestwert Text ist 4,5', Kontrast::MINDEST_TEXT === 4.5);
kontrast_pruefe('Mindestwert grosser Text ist 3,0', Kontrast::MINDEST_GROSS === 3.0);

// 9. Ungueltige Eingaben werfen eine Ausnahme.
$ausnahmen = 0;
foreach ([['#fff', '#ffffff', 'text'], ['#000000', '#ffffff', 'klein'], ['red', '#ffffff', 'text']] as [$v, $h, $g]) {
    try {
        Kontrast::bewerte($v, $h, $g);
    } catch (InvalidArgumentException $ausnahme) {
        $ausnahmen++;
    }
}
kontrast_pruefe('Ungueltige Farbe und Groesse werfen InvalidArgumentException', $ausnahmen === 3);

// 10. Anzeige rundet kaufmaennisch auf zwei Stellen.
kontrast_pruefe('Anzeige 21,00', Kontrast::formatiere(21.0) === '21,00');
kontrast_pruefe('Anzeige rundet kaufmaennisch: 2,00905 wird 2,01', Kontrast::formatiere(2.0090496) === '2,01');
kontrast_pruefe('Anzeige 4,54 bleibt 4,54', Kontrast::formatiere(4.54) === '4,54');

// 11. DesignWerte nutzt dieselbe Berechnung und dieselbe Warnung.
$e = DesignWerte::pruefe(DesignWerte::STANDARD);
kontrast_pruefe('Standardwerte: keine Fehler', $e['fehler'] === []);
kontrast_pruefe(
    'Standardwerte: Warnung Text/Hauptfarbe mit Wert und Mindestwert',
    ($e['warnungen']['farbe_text/farbe_primaer'] ?? null) === 'Kontrast 2,01:1 liegt unter 4,5:1 (WCAG AA, Fliesstext).'
);
kontrast_pruefe('Standardwerte: keine Warnung Text/Hintergrund', !isset($e['warnungen']['farbe_text/farbe_hintergrund']));
kontrast_pruefe('Standardwerte: Wert bleibt erhalten (nicht blockierend)', ($e['werte']['farbe_primaer'] ?? null) === '#1f4e79');
kontrast_pruefe(
    'DesignWerte und Kontrast liefern denselben Wert',
    abs(DesignWerte::kontrastverhaeltnis('#767676', '#ffffff') - Kontrast::verhaeltnis('#767676', '#ffffff')) < 1e-12
);
// Ausreichende Farben: alle vier Paare (Text/Hintergrund, Text/Hauptfarbe, Knopf, Link) bestehen.
kontrast_pruefe(
    'Ausreichendes Paar: keine Warnung',
    DesignWerte::pruefe(['farbe_text' => '#000000', 'farbe_hintergrund' => '#ffffff', 'farbe_primaer' => '#1576d6'])['warnungen'] === []
);
// Knopf und Link (E-32): weisse Hauptfarbe verletzt beide Paare.
$hell = DesignWerte::pruefe(['farbe_primaer' => '#ffffff']);
kontrast_pruefe('Hauptfarbe weiss: Warnung Knopf', isset($hell['warnungen']['knopf/farbe_primaer']));
kontrast_pruefe('Hauptfarbe weiss: Warnung Link', isset($hell['warnungen']['farbe_primaer/farbe_hintergrund']));
kontrast_pruefe('Standardwerte: keine Warnung Knopf und Link', !isset($e['warnungen']['knopf/farbe_primaer']) && !isset($e['warnungen']['farbe_primaer/farbe_hintergrund']));

echo $kontrast_anzahl . ' Pruefungen, ' . count($kontrast_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($kontrast_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($kontrast_fehlgeschlagen === [] ? 0 : 1);
