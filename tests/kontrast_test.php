<?php
declare(strict_types=1);

// Tests fuer web/kern/gestaltung/kontrast.php (M3-04, Entscheidung E-17).
// Ausfuehrung: php tests/kontrast_test.php
// Keine Abhaengigkeiten, keine Datenbank noetig.

require_once __DIR__ . '/../web/kern/gestaltung/kontrast.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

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

// 12. Farbpaare je Vorlage (M4-10, Korrektur 1): nur die Paare, die das Template ausgibt.
$paareSoll = [
    'sport' => ['farbe_text/farbe_hintergrund', 'knopf/farbe_primaer', 'farbe_primaer/farbe_hintergrund', 'farbe_hintergrund/farbe_text'],
    'vereinsseite' => ['farbe_text/farbe_hintergrund', 'knopf/farbe_primaer', 'farbe_primaer/farbe_hintergrund', 'farbe_sekundaer/farbe_hintergrund'],
    'schlicht' => ['farbe_text/farbe_hintergrund', 'farbe_primaer/farbe_hintergrund', 'farbe_sekundaer/farbe_hintergrund'],
];
foreach ($paareSoll as $design => $schluessel) {
    kontrast_pruefe('Farbpaare ' . $design . ' entsprechen den ausgegebenen Paaren', array_keys(DesignWerte::kontrastPaare($design)) === $schluessel);
}
kontrast_pruefe('Schlicht prueft nicht Text auf Hauptfarbe', !isset(DesignWerte::kontrastPaare('schlicht')['farbe_text/farbe_primaer']));
kontrast_pruefe('Schlicht hat keinen Knopf-Paar', !isset(DesignWerte::kontrastPaare('schlicht')['knopf/farbe_primaer']));
kontrast_pruefe('Sport prueft den Fuss (Hintergrund auf Textfarbe)', isset(DesignWerte::kontrastPaare('sport')['farbe_hintergrund/farbe_text']));
kontrast_pruefe('Unbekannte Vorlage nutzt die bisherigen Paare', DesignWerte::kontrastPaare('klar') === DesignWerte::kontrastPaare(''));

// 13. Startwerte jedes Templates bestehen die Pruefung ohne Warnung (Text, Knopf, Link, Fuss, Nebenfarbe).
foreach (['sport', 'vereinsseite', 'schlicht'] as $design) {
    kontrast_pruefe('Startwerte ' . $design . ' ohne Kontrastwarnung', DesignWerte::pruefe(Templates::startwerte($design), $design)['warnungen'] === []);
}

// 14. Schlicht: Text auf Hauptfarbe (2,01:1 bei Standardfarben) wird bei Schlicht nicht geprueft, bei Rueckfall weiter.
$schlichtStandard = Templates::startwerte('schlicht');
kontrast_pruefe('Schlicht: Text auf Hauptfarbe ohne Warnung', !isset(DesignWerte::pruefe($schlichtStandard, 'schlicht')['warnungen']['farbe_text/farbe_primaer']));
kontrast_pruefe('Rueckfall: Text auf Hauptfarbe weiter gewarnt', isset(DesignWerte::pruefe(DesignWerte::STANDARD)['warnungen']['farbe_text/farbe_primaer']));

// 15. Sport: Fuss (Hintergrund auf Textfarbe) wird gewarnt, wenn er zu schwach ist (3,5:1).
$sportHell = array_merge(Templates::startwerte('sport'), ['farbe_text' => '#888888']);
kontrast_pruefe('Sport: Fuss mit 3,5:1 wird gewarnt', isset(DesignWerte::pruefe($sportHell, 'sport')['warnungen']['farbe_hintergrund/farbe_text']));

// 16. Knopf und Link mit Hauptfarbe: Warnung haengt von Hauptfarbe und Hintergrund ab, nicht nur von Weiss.
$sportGelb = array_merge(Templates::startwerte('sport'), ['farbe_primaer' => '#ffb000']);
kontrast_pruefe('Sport: Knopf mit weisser Schrift auf gelber Hauptfarbe (1,8:1) wird gewarnt', isset(DesignWerte::pruefe($sportGelb, 'sport')['warnungen']['knopf/farbe_primaer']));
kontrast_pruefe('Sport: Link (Hauptfarbe auf Weiss, 1,8:1) wird gewarnt', isset(DesignWerte::pruefe($sportGelb, 'sport')['warnungen']['farbe_primaer/farbe_hintergrund']));
$sportGelbSchwarz = array_merge($sportGelb, ['farbe_hintergrund' => '#000000']);
kontrast_pruefe('Sport: Knopf mit schwarzer Schrift auf gelber Hauptfarbe (11,5:1) ohne Warnung', !isset(DesignWerte::pruefe($sportGelbSchwarz, 'sport')['warnungen']['knopf/farbe_primaer']));

// 17. Kontrastwarnung je Template (M4-10, Korrektur 1): Warnungen nur fuer die Paare der Vorlage.
// Quelle der Paare: PAARE_JE_DESIGN in DesignWerte.php. Sport und Schlicht pruefen Text nicht gegen die Hauptfarbe.
$kontrast_grau = ['farbe_text' => '#777777'];
$kw = DesignWerte::pruefe($kontrast_grau, '')['warnungen'];
kontrast_pruefe('Ohne Vorlage: #777777 als Text auf Hauptfarbe gewarnt', isset($kw['farbe_text/farbe_primaer']));
kontrast_pruefe('Ohne Vorlage: #777777 als Text auf Weiss gewarnt', isset($kw['farbe_text/farbe_hintergrund']));
$kw = DesignWerte::pruefe($kontrast_grau, 'schlicht')['warnungen'];
kontrast_pruefe('Schlicht: Paar Text/Hauptfarbe wird nicht geprueft', !isset($kw['farbe_text/farbe_primaer']));
kontrast_pruefe('Schlicht: #777777 auf Weiss gewarnt', isset($kw['farbe_text/farbe_hintergrund']));
kontrast_pruefe(
    'Schlicht: Warnung mit Wert 4,48:1 und Mindestwert 4,5:1',
    ($kw['farbe_text/farbe_hintergrund'] ?? null) === 'Kontrast 4,48:1 liegt unter 4,5:1 (WCAG AA, Fliesstext).'
);
$kw = DesignWerte::pruefe($kontrast_grau, 'sport')['warnungen'];
kontrast_pruefe('Sport: Paar Text/Hauptfarbe nicht in der Paarliste, keine Warnung', !isset($kw['farbe_text/farbe_primaer']));
kontrast_pruefe('Sport: #777777 auf Weiss gewarnt', isset($kw['farbe_text/farbe_hintergrund']));
$kw = DesignWerte::pruefe($kontrast_grau, 'vereinsseite')['warnungen'];
kontrast_pruefe('Vereinsseite: Paar Text/Hauptfarbe nicht geprueft', !isset($kw['farbe_text/farbe_primaer']));
kontrast_pruefe('Vereinsseite: #777777 auf Weiss gewarnt', isset($kw['farbe_text/farbe_hintergrund']));

// Nebenfarbe (#9e9e9e auf Weiss, ca. 2,68:1): Vereinsseite und Schlicht pruefen das Paar, Sport nicht.
$kontrast_nebenfarbe = ['farbe_sekundaer' => '#9e9e9e'];
$kw = DesignWerte::pruefe($kontrast_nebenfarbe, 'vereinsseite')['warnungen'];
kontrast_pruefe('Vereinsseite: Nebenfarbe auf Weiss gewarnt', isset($kw['farbe_sekundaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe($kontrast_nebenfarbe, 'schlicht')['warnungen'];
kontrast_pruefe('Schlicht: Nebenfarbe auf Weiss gewarnt', isset($kw['farbe_sekundaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe($kontrast_nebenfarbe, 'sport')['warnungen'];
kontrast_pruefe('Sport: Nebenfarbe nicht geprueft', !isset($kw['farbe_sekundaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe(['farbe_sekundaer' => '#767676'], 'vereinsseite')['warnungen'];
kontrast_pruefe('Vereinsseite: Nebenfarbe #767676 (4,54:1) ohne Warnung', !isset($kw['farbe_sekundaer/farbe_hintergrund']));

// Hauptfarbe Gelb (#ffb000 auf Weiss, ca. 1,83:1): Knopf und Link. Schlicht hat keinen Knopf.
$kontrast_gelb = ['farbe_primaer' => '#ffb000'];
$kw = DesignWerte::pruefe($kontrast_gelb, 'vereinsseite')['warnungen'];
kontrast_pruefe('Vereinsseite: Knopf gewarnt', isset($kw['knopf/farbe_primaer']));
kontrast_pruefe('Vereinsseite: Link gewarnt', isset($kw['farbe_primaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe($kontrast_gelb, 'schlicht')['warnungen'];
kontrast_pruefe('Schlicht: keine Knopf-Warnung (kein Knopf-Paar)', !isset($kw['knopf/farbe_primaer']));
kontrast_pruefe('Schlicht: Link gewarnt', isset($kw['farbe_primaer/farbe_hintergrund']));

// 18. Abgeleitete Seitenfarben (E-37): pruefe() rechnet mit Primaer aus Vereinsfarbe 1, Sekundaer aus Vereinsfarbe 2
// (Fallback 1), sonst Vorlagen-Startwert bzw. Standard. Eingabe ist die rohe Eingabe, nicht vorab abgeleitet.
$kw = DesignWerte::pruefe(['vereinsfarbe_1' => '#ffb000'], 'sport')['warnungen'];
kontrast_pruefe('Vereinsfarbe 1 als Primaer: Knopf gewarnt (weiss auf #ffb000)', isset($kw['knopf/farbe_primaer']));
kontrast_pruefe('Vereinsfarbe 1 als Primaer: Link gewarnt', isset($kw['farbe_primaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe(['vereinsfarbe_1' => '#1576d6', 'vereinsfarbe_2' => '#ffffff'], 'vereinsseite')['warnungen'];
kontrast_pruefe('Vereinsfarbe 2 als Sekundaer: weiss auf weiss gewarnt', isset($kw['farbe_sekundaer/farbe_hintergrund']));
kontrast_pruefe('Vereinsfarbe 1 als Primaer (#1576d6): keine Knopf-Warnung', !isset($kw['knopf/farbe_primaer']));
$kw = DesignWerte::pruefe(['vereinsfarbe_1' => '#ffb000'], 'vereinsseite')['warnungen'];
kontrast_pruefe('Fallback: ohne Vereinsfarbe 2 wirkt Vereinsfarbe 1 als Sekundaer (gewarnt)', isset($kw['farbe_sekundaer/farbe_hintergrund']));
$kw = DesignWerte::pruefe([], 'sport')['warnungen'];
kontrast_pruefe('Ohne Vereinsfarbe 1: Vorlagen-Startwert Sport ohne Warnung', $kw === []);
$kw = DesignWerte::pruefe(['vereinsfarbe_1' => '#ffb000'], '')['warnungen'];
kontrast_pruefe('Ohne Vorlage: abgeleitete Primaer prueft Knopf und Link', isset($kw['knopf/farbe_primaer']) && isset($kw['farbe_primaer/farbe_hintergrund']));

echo $kontrast_anzahl . ' Pruefungen, ' . count($kontrast_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($kontrast_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($kontrast_fehlgeschlagen === [] ? 0 : 1);
