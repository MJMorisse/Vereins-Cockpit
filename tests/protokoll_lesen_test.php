<?php
declare(strict_types=1);

// Tests fuer die Protokoll-Lesefunktionen des Dashboards (M2-04):
// kern_vereinsdaten_protokoll_letzte, kern_personen_protokoll_letzte,
// kern_seitentexte_protokoll_letzte, kern_trainingszeiten_protokoll_letzte,
// kern_mannschaften_protokoll_letzte.
// Ausfuehrung: php tests/protokoll_lesen_test.php
// Keine Datenbank noetig. Geprueft wird der Quelltext der Funktionen: nur SELECT auf die Protokolltabelle,
// neueste zuerst mit Begrenzung, keine Werte in den Spalten, leere Liste ist kein Lesefehler (null nur bei Fehler).
// NICHT getestet: die echte Abfrage gegen MariaDB (leere Tabelle, Reihenfolge bei gleichem Zeitpunkt). Das wird auf vc_staging geprueft.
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

$funktionen = [
    'kern_vereinsdaten_protokoll_letzte' => ['datei' => 'vereinsdaten.php', 'tabelle' => 'kern_vereinsdaten_protokoll'],
    'kern_personen_protokoll_letzte' => ['datei' => 'personen.php', 'tabelle' => 'kern_personen_protokoll'],
    'kern_seitentexte_protokoll_letzte' => ['datei' => 'seitentexte.php', 'tabelle' => 'kern_seitentexte_protokoll'],
    'kern_trainingszeiten_protokoll_letzte' => ['datei' => 'trainingszeiten.php', 'tabelle' => 'kern_trainingszeiten_protokoll'],
    'kern_mannschaften_protokoll_letzte' => ['datei' => 'mannschaften.php', 'tabelle' => 'kern_mannschaften_protokoll'],
];

// Spalten ohne Werte und ohne Inhalte: die Anzeige braucht sie nicht.
$verboten = ['alter_wert', 'neuer_wert', 'titel', 'text', 'wert', 'email', 'telefon', 'vorname', 'nachname'];

$dashboard = (string) file_get_contents(__DIR__ . '/../web/admin/dashboard_lib.php');

foreach ($funktionen as $name => $info) {
    $quelle = (string) file_get_contents(__DIR__ . '/../web/kern/' . $info['datei']);
    $text = funktion_text($quelle, $name);
    pruefe($name . ' ist vorhanden', $text !== '');

    // Nur lesen, nur die Protokolltabelle.
    pruefe($name . ': nur SELECT', preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|DROP|ALTER)\b/i', $text) !== 1);
    pruefe($name . ': liest ' . $info['tabelle'], str_contains($text, 'FROM ' . $info['tabelle']));

    // Spalten: alles zwischen SELECT und FROM der Protokolltabelle.
    preg_match('/SELECT (.+?) FROM ' . preg_quote($info['tabelle'], '/') . '/s', $text, $m);
    $spalten = $m[1] ?? '';
    pruefe($name . ': Spaltenliste gefunden', $spalten !== '');
    foreach ($verboten as $wort) {
        pruefe($name . ': Spalte ohne Wert (' . $wort . ')', preg_match('/\b' . $wort . '\b/', $spalten) !== 1);
    }

    // Reihenfolge und Begrenzung.
    pruefe($name . ': neueste zuerst, Tiebreaker id', str_contains($text, 'ORDER BY zeitpunkt DESC, id DESC'));
    pruefe($name . ': Begrenzung per LIMIT', str_contains($text, 'LIMIT '));
    pruefe($name . ': Grenze 1 bis 50', str_contains($text, 'max(1, min(50, $limit))'));

    // Leere Liste ist kein Lesefehler: Erfolg liefert fetchAll (bei leerer Tabelle []), Fehler liefert null.
    pruefe($name . ': Erfolg liefert fetchAll (leer = [])', str_contains($text, 'return $stmt->fetchAll();'));
    pruefe($name . ': Fehler liefert null', preg_match('/catch \(Throwable \$e\) \{.*?return null;/s', $text) === 1);

    // Das Dashboard ruft die Funktion auf.
    pruefe($name . ': wird vom Dashboard aufgerufen', str_contains($dashboard, $name . '('));
}

// Das Dashboard unterscheidet leere Liste und Lesefehler.
pruefe('Dashboard: null ist Lesefehler, [] ist keine Aenderung', str_contains($dashboard, 'if ($eintraege === null) {'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
