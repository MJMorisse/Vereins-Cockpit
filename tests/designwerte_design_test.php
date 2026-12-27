<?php
declare(strict_types=1);

// Tests fuer das Feld design (M4-10, Arbeitspaket 2b, Schritt a): Whitelist, Overrides, ungueltige Werte.
// Ausfuehrung: php tests/designwerte_design_test.php
// Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignSpeicher.php';
require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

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

/** Zeilen wie aus vc_design_werte (Rohwerte). */
function zeilen(array $paare): array
{
    $ergebnis = [];
    foreach ($paare as $schluessel => $wert) {
        $ergebnis[] = ['schluessel' => $schluessel, 'wert' => $wert];
    }
    return $ergebnis;
}

$vollstaendig = new ReflectionMethod(DesignSpeicher::class, 'vollstaendig');
$designAus = new ReflectionMethod(DesignSpeicher::class, 'designAus');
$rohZeilen = new ReflectionMethod(DesignSpeicher::class, 'rohZeilen');
$ohneKonstruktor = (new ReflectionClass(DesignSpeicher::class))->newInstanceWithoutConstructor();
$standard = DesignWerte::STANDARD;
$sport = Templates::startwerte('sport');

// 1. Whitelist: zulaessige Werte.
pruefe('Leerer Wert (keine Vorlage) ist zulaessig', DesignWerte::pruefeDesign('') === null);
pruefe('sport ist zulaessig', DesignWerte::pruefeDesign('sport') === null);
pruefe('vereinsseite ist zulaessig', DesignWerte::pruefeDesign('vereinsseite') === null);
pruefe('schlicht ist zulaessig', DesignWerte::pruefeDesign('schlicht') === null);

// 2. Whitelist: ungueltige Werte werden abgelehnt.
foreach (['klar', 'nacht', 'Sport', 'SPORT', ' sport', 'sport ', 'schlicht;', 'https://example.org/x.css', '<script>', "sport\n"] as $ungueltig) {
    pruefe('Ungueltiger Wert wird abgelehnt: ' . json_encode($ungueltig), DesignWerte::pruefeDesign($ungueltig) === 'Wert ist nicht zulässig.');
}

// 3. Whitelist stimmt mit der Auswahl der Templates ueberein.
pruefe('DesignWerte::DESIGNE entspricht Templates::AUSWAHL', DesignWerte::DESIGNE === Templates::AUSWAHL);
pruefe('Klar und Nacht sind nicht waehlbar (E-30)', !in_array('klar', DesignWerte::DESIGNE, true) && !in_array('nacht', DesignWerte::DESIGNE, true));

// 4. Feld design ist kein Stil-Schluessel: die Stilpruefung meldet es nicht als unbekannt, wenn es entfernt wurde.
pruefe('DESIGN_SCHLUESSEL ist design', DesignWerte::DESIGN_SCHLUESSEL === 'design');
pruefe('design gehoert nicht zu den neun Stilschluesseln', !array_key_exists('design', $standard));

// 5. Overrides: ohne gespeicherte Zeilen gilt der Startwert der Vorlage.
pruefe('Keine Zeilen, keine Vorlage: Standardwerte', $vollstaendig->invoke(null, []) === $standard);
pruefe('Vorlage sport ohne Overrides: Startwerte von sport',
    $vollstaendig->invoke(null, zeilen(['design' => 'sport'])) === $sport);

// 6. Overrides: gespeicherte Abweichung gewinnt ueber den Startwert der Vorlage.
$mit = $vollstaendig->invoke(null, zeilen(['design' => 'sport', 'farbe_primaer' => '#ff0000']));
pruefe('Override gewinnt ueber den Startwert der Vorlage', $mit['farbe_primaer'] === '#ff0000');
pruefe('Ohne Override bleibt der Startwert der Vorlage', $mit['farbe_text'] === $sport['farbe_text']);

// 7. Schlicht: Serif-Ueberschrift kommt aus der Vorlage, nicht aus dem Standard.
$schlicht = $vollstaendig->invoke(null, zeilen(['design' => 'schlicht']));
pruefe('Schlicht: Ueberschrift serif aus dem Startwert', $schlicht['schrift_ueberschrift'] === 'serif');

// 8. Leerer Marker-Wert zaehlt nicht als Override (vc_admin hat kein DELETE).
$marker = $vollstaendig->invoke(null, zeilen(['design' => 'sport', 'farbe_primaer' => '']));
pruefe('Leerer Wert ist kein Override, Startwert der Vorlage bleibt', $marker['farbe_primaer'] === $sport['farbe_primaer']);

// 9. Ungueltige gespeicherte Vorlage faellt auf keine Vorlage zurueck (heutige Darstellung).
pruefe('Ungueltige gespeicherte Vorlage wird als leer gelesen', $designAus->invoke(null, ['design' => 'klar']) === '');
pruefe('Ungueltige gespeicherte Vorlage ergibt Standardwerte', $vollstaendig->invoke(null, zeilen(['design' => 'klar'])) === $standard);
pruefe('Gueltige Vorlage wird gelesen', $designAus->invoke(null, ['design' => 'vereinsseite']) === 'vereinsseite');
pruefe('Fehlende Vorlage wird als leer gelesen', $designAus->invoke(null, []) === '');

// 10. Ungueltiger Override-Wert wird verworfen, der Startwert bleibt.
$falsch = $vollstaendig->invoke(null, zeilen(['design' => 'sport', 'farbe_primaer' => 'rot']));
pruefe('Ungueltiger Override-Wert wird verworfen', $falsch['farbe_primaer'] === $sport['farbe_primaer']);

// 11. Rohzeilen enthalten design unveraendert (fuer Protokoll und Marker).
pruefe('rohZeilen behaelt design', $rohZeilen->invoke(null, zeilen(['design' => 'sport']))['design'] === 'sport');

// 12. speichere(): ungueltige Vorlage wird abgelehnt, ohne Datenbankzugriff.
$e = $ohneKonstruktor->speichere(1, $standard + ['design' => 'klar'], $standard + ['design' => ''], 'Test');
pruefe('speichere: ungueltige Vorlage wird abgelehnt, nichts geschrieben',
    $e['ok'] === false && $e['konflikt'] === false && $e['fehler'] === ['design: Wert ist nicht zulässig.']);

// 13. speichere(): ungueltiger gesehener Stand fuer design fuehrt zum Stand-Hinweis.
$e = $ohneKonstruktor->speichere(1, $standard + ['design' => ''], $standard + ['design' => 'klar'], 'Test');
pruefe('speichere: ungueltiger gesehener Stand fuer design', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::STAND_MELDUNG]);

// 14. speichere(): gleiche Vorlage in Eingabe und Stand ohne Aenderung ist Erfolg ohne Datenbank.
$e = $ohneKonstruktor->speichere(1, $sport + ['design' => 'sport'], $sport + ['design' => 'sport'], 'Test');
pruefe('speichere: unveraenderte Vorlage ist Erfolg ohne Aenderung', $e['ok'] === true && $e['geaendert'] === [] && $e['fehler'] === []);

// 15. speichere(): fehlendes design in der Eingabe gilt als gesehener Stand (keine Aenderung).
$e = $ohneKonstruktor->speichere(1, $standard, $standard + ['design' => ''], 'Test');
pruefe('speichere: fehlendes design in der Eingabe ist keine Aenderung', $e['ok'] === true && $e['geaendert'] === []);

// 16. Auswirkung nennt die Vorlage als eigenen Bereich.
pruefe('Auswirkung fuer design nennt Vorlage', DesignSpeicher::auswirkungen(['design']) === ['Vorlage: Die Änderung wirkt sich auf die Darstellung dieses Bereichs aus.']);

// 17. Templatewechsel (E-34), Lesesicht: Override bleibt, ohne Override gilt der Startwert des neuen Templates.
$vorWechsel = $vollstaendig->invoke(null, zeilen(['design' => 'sport', 'farbe_primaer' => '#123456']));
pruefe('Vor dem Wechsel: Override auf farbe_primaer gilt', $vorWechsel['farbe_primaer'] === '#123456');
$nachWechsel = $vollstaendig->invoke(null, zeilen(['design' => 'schlicht', 'farbe_primaer' => '#123456']));
pruefe('Templatewechsel: Override auf farbe_primaer bleibt', $nachWechsel['farbe_primaer'] === '#123456');
pruefe('Templatewechsel: ohne Override Startwert des neuen Templates (schrift_ueberschrift)',
    $nachWechsel['schrift_ueberschrift'] === Templates::startwerte('schlicht')['schrift_ueberschrift']);
pruefe('Templatewechsel: ohne Override Startwert des neuen Templates (farbe_sekundaer)',
    $vorWechsel['farbe_sekundaer'] === $sport['farbe_sekundaer']
    && $nachWechsel['farbe_sekundaer'] === Templates::startwerte('schlicht')['farbe_sekundaer']
    && $nachWechsel['farbe_sekundaer'] !== $vorWechsel['farbe_sekundaer']);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
