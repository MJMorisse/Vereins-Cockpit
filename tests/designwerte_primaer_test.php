<?php
declare(strict_types=1);

// Primaerfarbe und Vereinsfarbe 1 (E-39): Ist Vereinsfarbe 1 gesetzt, gilt sie fuer die Primaerfarbe.
// Ein Primaer-Override wird dann ignoriert, bleibt aber in den Overrides erhalten.
// Ausfuehrung: php tests/designwerte_primaer_test.php. Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

$dpt_fehlgeschlagen = [];
$dpt_anzahl = 0;

function dpt_pruefe(string $name, bool $bedingung): void
{
    global $dpt_fehlgeschlagen, $dpt_anzahl;
    $dpt_anzahl++;
    if (!$bedingung) {
        $dpt_fehlgeschlagen[] = $name;
    }
}

// 1. Vereinsfarbe 1 gesetzt + Primaer-Override => Primaer = Vereinsfarbe 1 (alle Vorlagen und ohne Vorlage).
foreach (['sport', 'vereinsseite', 'schlicht', null] as $design) {
    $name = $design ?? 'ohne Vorlage';
    $werte = Templates::vollstaendig($design, ['vereinsfarbe_1' => '#123456', 'farbe_primaer' => '#abcdef']);
    dpt_pruefe("$name: Vereinsfarbe 1 gesetzt, Primaer-Override ignoriert", $werte['farbe_primaer'] === '#123456');
}

// 2. Vereinsfarbe 1 leer + Primaer-Override => Primaer = Override.
$werte = Templates::vollstaendig('sport', ['farbe_primaer' => '#abcdef']);
dpt_pruefe('Vereinsfarbe 1 leer, Override gilt', $werte['farbe_primaer'] === '#abcdef');

// 3. Vereinsfarbe 1 leer, kein Override => Vorlagen-Startwert.
$werte = Templates::vollstaendig('sport', []);
dpt_pruefe('Vereinsfarbe 1 leer, ohne Override: Startwert der Vorlage', $werte['farbe_primaer'] === Templates::startwerte('sport')['farbe_primaer']);

// 4. Der Primaer-Override bleibt in den Overrides erhalten (wird nur ignoriert).
$overrides = Templates::overrides('sport', ['vereinsfarbe_1' => '#123456', 'farbe_primaer' => '#abcdef']);
dpt_pruefe('Primaer-Override bleibt bei gesetzter Vereinsfarbe 1 erhalten', ($overrides['farbe_primaer'] ?? '') === '#abcdef');

// 5. Sekundaer und Akzent bleiben unveraendert: Sekundaer-Override gilt weiter.
$werte = Templates::vollstaendig('sport', ['vereinsfarbe_1' => '#123456', 'farbe_primaer' => '#abcdef', 'farbe_sekundaer' => '#654321']);
dpt_pruefe('Sekundaer-Override gilt weiter (E-36, E-37)', $werte['farbe_sekundaer'] === '#654321');

echo $dpt_anzahl . ' Pruefungen, ' . count($dpt_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($dpt_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($dpt_fehlgeschlagen === [] ? 0 : 1);
