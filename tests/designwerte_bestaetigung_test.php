<?php
declare(strict_types=1);

// Tests fuer die Bestaetigung vor dem Speichern der Designwerte (M4-10, Korrektur 2, Punkt 3).
// Ausfuehrung: php tests/designwerte_bestaetigung_test.php
// Keine Datenbank: der Schreibvorgang ist eine Attrappe, die nur die Aufrufe zaehlt.

require_once __DIR__ . '/../web/kern/gestaltung/bestaetigung.php';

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

$standard = DesignWerte::STANDARD;
$eingabe = $standard + ['design' => 'sport'];
$gesehen = $standard + ['design' => ''];

/** Schreibattrappe: zaehlt die Aufrufe und merkt sich die Argumente. */
$aufrufe = [];
$schreiben = function (array $e, array $g, string $b) use (&$aufrufe): array {
    $aufrufe[] = [$e, $g, $b];
    return ['ok' => true, 'konflikt' => false, 'fehler' => [], 'geaendert' => ['farbe_primaer']];
};

// 1. Ohne bestaetigt=1 wird nicht gespeichert.
$ergebnis = dw_bestaetigt_speichern($eingabe, $gesehen, 'Test', false, $schreiben);
pruefe('Ohne Bestaetigung wird nicht geschrieben', $aufrufe === []);
pruefe('Ohne Bestaetigung ist das Ergebnis kein Erfolg', $ergebnis['ok'] === false && $ergebnis['konflikt'] === false);
pruefe('Ohne Bestaetigung kommt die Hinweismeldung', $ergebnis['fehler'] === [DW_BESTAETIGUNG_MELDUNG]);

// 2. Mit bestaetigt=1 wird gespeichert.
$ergebnis = dw_bestaetigt_speichern($eingabe, $gesehen, 'Test', true, $schreiben);
pruefe('Mit Bestaetigung wird genau einmal geschrieben', count($aufrufe) === 1);
pruefe('Mit Bestaetigung gehen Eingabe, Stand und Benutzer unveraendert weiter', isset($aufrufe[0]) && $aufrufe[0] === [$eingabe, $gesehen, 'Test']);
pruefe('Mit Bestaetigung wird das Ergebnis des Schreibvorgangs zurueckgegeben', $ergebnis['ok'] === true && $ergebnis['geaendert'] === ['farbe_primaer']);

// 3. Ungueltige Vorlage wird abgelehnt, auch mit Bestaetigung. Der Schreibvorgang wird nie aufgerufen.
$aufrufe = [];
foreach (['klar', 'nacht', 'Sport', ' sport', 'sport;', '<script>'] as $ungueltig) {
    $ergebnis = dw_bestaetigt_speichern($standard + ['design' => $ungueltig], $gesehen, 'Test', true, $schreiben);
    pruefe('Ungueltige Vorlage ' . json_encode($ungueltig) . ' wird abgelehnt', $ergebnis['ok'] === false && $ergebnis['fehler'] === ['Vorlage: Wert ist nicht zulässig.']);
}
$ergebnis = dw_bestaetigt_speichern($standard, $gesehen, 'Test', true, $schreiben);
pruefe('Fehlende Vorlage wird abgelehnt', $ergebnis['ok'] === false);
pruefe('Ungueltige Vorlage: Schreibvorgang wird nie aufgerufen', $aufrufe === []);

// 3b. Zulaessige Vorlagen (leer, sport, vereinsseite, schlicht) werden durchgelassen.
foreach (['', 'sport', 'vereinsseite', 'schlicht'] as $zulaessig) {
    $ergebnis = dw_bestaetigt_speichern($standard + ['design' => $zulaessig], $gesehen, 'Test', true, $schreiben);
    pruefe('Zulaessige Vorlage ' . json_encode($zulaessig) . ' wird gespeichert', $ergebnis['ok'] === true);
}
pruefe('Zulaessige Vorlagen werden je einmal geschrieben', count($aufrufe) === 4);

// 4. Liste betroffener Seiten: gegen die Root-Seiten im Repo (web/*.php), nicht gegen die eigene Konstante.
$seitenDatei = [
    'index.php' => 'Startseite',
    'aktuelles.php' => 'Aktuelles',
    'kontakt.php' => 'Kontakt',
    'impressum.php' => 'Impressum',
    'datenschutz.php' => 'Datenschutz',
];
$webOrdner = __DIR__ . '/../web';
$rootSeiten = [];
foreach (glob($webOrdner . '/*.php') ?: [] as $pfad) {
    $name = basename($pfad);
    if ($name === 'logo_anzeigen.php') {
        continue; // Bildausgabe, keine Seite
    }
    $rootSeiten[] = $name;
}
sort($rootSeiten);
$erwarteteDateien = array_keys($seitenDatei);
sort($erwarteteDateien);
pruefe('Root-Seiten im Repo sind genau index, aktuelles, kontakt, impressum, datenschutz', $rootSeiten === $erwarteteDateien);

$seiten = dw_betroffene_seiten();
$sortiert = $seiten;
sort($sortiert);
$erwarteteBezeichnungen = array_values($seitenDatei);
sort($erwarteteBezeichnungen);
pruefe('Liste hat genau fuenf Seiten', count($seiten) === 5);
pruefe('Liste betroffener Seiten entspricht den Root-Seiten im Repo', $sortiert === $erwarteteBezeichnungen);
foreach ($seitenDatei as $datei => $bezeichnung) {
    pruefe('Root-Seite ' . $datei . ' existiert', is_file($webOrdner . '/' . $datei));
    pruefe('Seite ' . $bezeichnung . ' steht in der Liste', in_array($bezeichnung, $seiten, true));
}

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
