<?php
declare(strict_types=1);

// Tests fuer web/kern/gestaltung/templates/Templates.php (M4-10; E-30, E-33, E-34).
// Ausfuehrung: php tests/templates_test.php
// Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

$tpl_fehlgeschlagen = [];
$tpl_anzahl = 0;

function tpl_pruefe(string $name, bool $bedingung): void
{
    global $tpl_fehlgeschlagen, $tpl_anzahl;
    $tpl_anzahl++;
    if (!$bedingung) {
        $tpl_fehlgeschlagen[] = $name;
    }
}

/** True, wenn der Aufruf eine InvalidArgumentException wirft. */
function tpl_wirft(callable $aufruf): bool
{
    try {
        $aufruf();
        return false;
    } catch (InvalidArgumentException $ausnahme) {
        return true;
    }
}

$standard = DesignWerte::STANDARD;
$sport = Templates::startwerte('sport');
$schlicht = Templates::startwerte('schlicht');

// 1. Rueckfall: kein design gesetzt = heutige Darstellung (Freigabe 27.12.2026, Punkt 1).
tpl_pruefe('Rueckfall ohne design ist DesignWerte::STANDARD', Templates::startwerte(null) === $standard);
tpl_pruefe('Rueckfall ist nicht Schlicht', Templates::startwerte(null)['schrift_ueberschrift'] === 'arial');
tpl_pruefe('Auswahl ist genau sport, vereinsseite, schlicht', Templates::AUSWAHL === ['sport', 'vereinsseite', 'schlicht']);

// 2. Schlicht: Text #FFFFFF (E-38) und Ueberschrift (Serif) weichen ab.
$abweichend = [];
foreach ($standard as $schluessel => $wert) {
    if ($schlicht[$schluessel] !== $wert) {
        $abweichend[] = $schluessel;
    }
}
sort($abweichend);
tpl_pruefe('Schlicht weicht nur bei Text (E-38) und Ueberschrift ab', $abweichend === ['farbe_text', 'schrift_ueberschrift']);
tpl_pruefe('Schlicht: Ueberschrift serif', $schlicht['schrift_ueberschrift'] === 'serif');

// 3. Sport: vollstaendig und gueltig.
tpl_pruefe('Sport: alle Schluessel vorhanden', array_keys($sport) === array_keys($standard));
tpl_pruefe('Sport: Startwerte sind gueltig', DesignWerte::pruefe($sport)['fehler'] === []);
tpl_pruefe('Sport: Hintergrund ist weiss', $sport['farbe_hintergrund'] === '#ffffff');

// 4. Sport: alle Paare mindestens 4,5:1 (E-17, E-32).
tpl_pruefe('Sport: Text auf Hintergrund >= 4,5', Kontrast::verhaeltnis($sport['farbe_text'], $sport['farbe_hintergrund']) >= 4.5);
tpl_pruefe('Sport: Text auf Hauptfarbe >= 4,5', Kontrast::verhaeltnis($sport['farbe_text'], $sport['farbe_primaer']) >= 4.5);
tpl_pruefe('Sport: Knopf (Hintergrundfarbe auf Hauptfarbe) >= 4,5', Kontrast::verhaeltnis($sport['farbe_hintergrund'], $sport['farbe_primaer']) >= 4.5);
tpl_pruefe('Sport: Link (Hauptfarbe auf Hintergrund) >= 4,5', Kontrast::verhaeltnis($sport['farbe_primaer'], $sport['farbe_hintergrund']) >= 4.5);
tpl_pruefe('Sport: keine Kontrastwarnung bei den Paaren von sport', DesignWerte::pruefe($sport, 'sport')['warnungen'] === []);

// 5. Rueckfall: nur die bekannte Warnung Text auf Hauptfarbe (Standardfarben, E-17); Knopf und Link sind frei.
tpl_pruefe('Rueckfall: nur Warnung farbe_text/farbe_primaer', array_keys(DesignWerte::pruefe($standard)['warnungen']) === ['farbe_text/farbe_primaer']);

// 6. Speicherform: Werte, die dem Startwert entsprechen, werden nicht gespeichert.
tpl_pruefe('Overrides: Startwerte ergeben keine Overrides', Templates::overrides('sport', $sport) === []);
tpl_pruefe('Overrides: Rueckfall ohne Abweichung ist leer', Templates::overrides(null, $standard) === []);
tpl_pruefe('Overrides: serif bei Schlicht wird nicht gespeichert', Templates::overrides('schlicht', ['schrift_ueberschrift' => 'serif']) === []);

// 7. Speicherform: nur Abweichungen bleiben.
tpl_pruefe('Overrides: Abweichung wird gespeichert', Templates::overrides('sport', ['farbe_primaer' => '#ff0000']) === ['farbe_primaer' => '#ff0000']);
tpl_pruefe('Overrides: gleiche und abweichende Werte gemischt', Templates::overrides('sport', ['farbe_primaer' => '#1576d6', 'abstand' => 'kompakt']) === ['abstand' => 'kompakt']);
tpl_pruefe('Overrides: arial bei Schlicht ist Abweichung', Templates::overrides('schlicht', ['schrift_ueberschrift' => 'arial']) === ['schrift_ueberschrift' => 'arial']);

// 8. Vollstaendige Werte: Startwert, ueberschrieben durch die Overrides.
tpl_pruefe('vollstaendig ohne Overrides = Startwert', Templates::vollstaendig('sport', []) === $sport);
$mit = Templates::vollstaendig('sport', ['farbe_primaer' => '#ff0000']);
tpl_pruefe('vollstaendig: Override gewinnt, Rest bleibt Startwert', $mit['farbe_primaer'] === '#ff0000' && $mit['farbe_text'] === '#000000');
tpl_pruefe('vollstaendig: Rueckfall ohne design = Standard', Templates::vollstaendig(null, []) === $standard);

// 9. Rundreise: Overrides aus vollstaendigen Werten zurueckgewonnen ergeben dieselben Werte.
$voll = Templates::vollstaendig('schlicht', ['farbe_akzent' => '#123456']);
tpl_pruefe('Rundreise: vollstaendig(overrides(vollstaendig)) bleibt gleich', Templates::vollstaendig('schlicht', Templates::overrides('schlicht', $voll)) === $voll);

// 10. Fehler: nicht waehlbares Template und unbekannter Schluessel.
tpl_pruefe('Template vereinsseite ist waehlbar', !tpl_wirft(static fn () => Templates::startwerte('vereinsseite')));
$klubhaus = Templates::startwerte('vereinsseite');
tpl_pruefe('Vereinsseite (Klubhaus): Startwerte wie Sport (Arial, Farben wie Sport), Text #000000 (E-38)', array_diff_key($klubhaus, ['farbe_text' => '']) === array_diff_key($sport, ['farbe_text' => '']) && $klubhaus['farbe_text'] === '#000000');
tpl_pruefe('Unbekanntes Template wird abgelehnt', tpl_wirft(static fn () => Templates::startwerte('kachel')));
tpl_pruefe('Unbekannter Schlüssel in overrides wird abgelehnt', tpl_wirft(static fn () => Templates::overrides('sport', ['css' => 'body{}'])));

// 11. Fehlerbehebung (Test-Agent-Befund): Hex-Vergleich ohne Beachtung der Gross-/Kleinschreibung.
tpl_pruefe('Overrides: Hex in Grossbuchstaben entspricht dem Startwert -> keine Overrides', Templates::overrides('sport', ['farbe_primaer' => '#1576D6']) === []);
tpl_pruefe('Overrides: Hex in Grossbuchstaben als Abweichung wird kleingeschrieben gespeichert', Templates::overrides('sport', ['farbe_primaer' => '#FF0000']) === ['farbe_primaer' => '#ff0000']);

echo $tpl_anzahl . ' Pruefungen, ' . count($tpl_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($tpl_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($tpl_fehlgeschlagen === [] ? 0 : 1);
