<?php
declare(strict_types=1);

// Quelltext-Pruefung (M2-04, Entscheidung 1A vom 23.12.2026): Die Protokollzeile der Zuordnung
// Person zu Mannschaft wird ueber web/kern/personen.php geschrieben, nicht direkt aus web/kern/mannschaften.php.
// Ausfuehrung: php tests/mannschaften_protokoll_weg_test.php
// Keine Datenbank noetig. Geprueft wird nur der Quelltext.
// NICHT getestet: die echte Abfrage gegen MariaDB. Das wird auf vc_staging geprueft.
// Testdaten sind frei erfunden; es gibt keine Personendaten.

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

/* Text einer Funktion aus dem Quelltext (bis zur schliessenden Klammer in eigener Zeile). */
function funktion_text(string $quelle, string $name): string
{
    $start = strpos($quelle, 'function ' . $name . '(');
    if ($start === false) {
        return '';
    }
    $ende = strpos($quelle, "\n}\n", $start);
    return $ende === false ? substr($quelle, $start) : substr($quelle, $start, $ende - $start + 3);
}

$personen = (string) file_get_contents(__DIR__ . '/../web/kern/personen.php');
$mannschaften = (string) file_get_contents(__DIR__ . '/../web/kern/mannschaften.php');
$schreibweg = 'kern_personen_mannschaft_protokollieren(';
$protokollInsert = 'INSERT INTO kern_personen_protokoll';

// Schreibweg in personen.php: schreibt die Protokollzeile Feld 'mannschaft'.
$weg = funktion_text($personen, 'kern_personen_mannschaft_protokollieren');
pruefe('personen.php: Schreibfunktion vorhanden', $weg !== '');
pruefe('personen.php: Schreibfunktion schreibt kern_personen_protokoll', str_contains($weg, $protokollInsert));
pruefe('personen.php: Feld mannschaft', str_contains($weg, "'mannschaft'"));

// Zuordnen und Entfernen: kein direkter Schreibzugriff auf das Personenprotokoll, sondern der Schreibweg.
foreach (['kern_mannschaften_zuordnen', 'kern_mannschaften_entfernen'] as $name) {
    $text = funktion_text($mannschaften, $name);
    pruefe($name . ': vorhanden', $text !== '');
    pruefe($name . ': schreibt nicht direkt in kern_personen_protokoll', !str_contains($text, 'kern_personen_protokoll'));
    pruefe($name . ': ruft personen.php-Schreibweg auf', str_contains($text, $schreibweg));
}

// Gesamter Quelltext von mannschaften.php: keine eigene Protokollzeile fuer Personen.
pruefe('mannschaften.php: kein INSERT in kern_personen_protokoll', !str_contains($mannschaften, $protokollInsert));
pruefe('mannschaften.php: bindet personen.php ein', str_contains($mannschaften, "require_once __DIR__ . '/personen.php';"));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
