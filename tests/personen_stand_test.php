<?php
declare(strict_types=1);

/*
 * Tests Stand-Pruefung Personen (Konzept Abschnitt 5, Punkt 5; Entscheidung 17.12.2026).
 * Stand ist der Vergleich der Werte, die der Benutzer beim Oeffnen gesehen hat. Bei einem Konflikt bleibt dieser Stand
 * (er wird nicht auf den aktuellen Datenbankwert gesetzt); der Konflikt wird gemeldet.
 * Ausfuehrung: php tests/personen_stand_test.php
 * Ohne Datenbank: reine Konfliktlogik und Quelltext-Pruefung von web/admin/personen.php (schwach: nur Strings).
 * NICHT getestet (nur mit Datenbank pruefbar, offen): Zeilensperre, Rollback, Konflikt gegen echte Datensaetze.
 * Nur erfundene Beispieldaten.
 */
require_once __DIR__ . '/../web/kern/personen.php';

$fehlgeschlagen = 0;

function stand_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

// Ausgangslage: Benutzer A oeffnet die Person und sieht den Stand S.
$stand = [
    'vorname' => 'Testperson',
    'nachname' => 'Alpha',
    'email' => 'alpha@example.test',
    'telefon' => '',
    'mitgliedsstatus' => 'aktiv',
    'austrittsdatum' => '',
];

// Benutzer B aendert inzwischen die E-Mail (Datenbank weicht vom Stand S ab).
$db = $stand;
$db['email'] = 'beta@example.test';

stand_pruefe('Fremde Aenderung blockiert nicht, wenn A nur das Telefon aendert', kern_personen_konflikt($db, $stand, ['telefon']) === []);
stand_pruefe('Eigene Aenderung an der E-Mail trifft auf die fremde Aenderung: Konflikt', kern_personen_konflikt($db, $stand, ['email']) === ['email']);

// Konzept 5.5: Nach dem Konflikt bleibt der Stand S. Ein erneutes Speichern mit Stand S prueft wieder gegen S und meldet wieder den Konflikt.
// Wuerde der Stand auf den neuen Datenbankwert gesetzt, lieferte dieselbe Pruefung keinen Konflikt mehr.
stand_pruefe('Erneutes Speichern mit unverändertem Stand S meldet den Konflikt weiter', kern_personen_konflikt($db, $stand, ['email']) === ['email']);
stand_pruefe('Ein Stand, der dem neuen Datenbankwert entspricht, waere konfliktfrei (Gegenprobe)', kern_personen_konflikt($db, $db, ['email']) === []);

// Bekannte Grenze (Konzept 5.5): A -> B -> A durch einen Dritten faellt nicht auf. Der Test dokumentiert das Verhalten.
$zurueck = $stand;
stand_pruefe('Bekannte Grenze: Rueckaenderung A -> B -> A ergibt keinen Konflikt', kern_personen_konflikt($zurueck, $stand, ['email']) === []);

// Quelltext-Pruefung der Seite: der Konflikt-Zweig setzt den Stand nicht neu.
$seite = (string) file_get_contents(__DIR__ . '/../web/admin/personen.php');
stand_pruefe('Seite: Konflikt-Zweig liest keinen neuen Datenbankstand mehr', strpos($seite, 'kern_personen_lesen($postId)') === false);
stand_pruefe('Seite: Konflikt-Zweig uebernimmt keinen Stand aus der Datenbank', strpos($seite, 'personen_stand_aus_zeile($aktuell') === false);
stand_pruefe('Seite: Stand bleibt der beim Oeffnen gesehene Wert aus dem Formular', strpos($seite, '$stand = personen_stand_aus_post($_POST);') !== false);
stand_pruefe('Seite: Konzept-Hinweis im Konflikt-Zweig vorhanden', strpos($seite, 'Konzept 5.5: Bei Konflikt bleibt der Stand') !== false);

// Schnittstelle: Konflikt wird vor dem Schreiben gegen den Stand geprueft (Quelltext, Reihenfolge).
$kern = (string) file_get_contents(__DIR__ . '/../web/kern/personen.php');
$p1 = strpos($kern, 'kern_personen_konflikt($zeile, $erwartet, $vomBenutzer)');
$p2 = strpos($kern, 'UPDATE kern_personen SET');
stand_pruefe('Schnittstelle: Konfliktpruefung steht vor dem UPDATE', $p1 !== false && $p2 !== false && $p1 < $p2);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Stand-Tests Personen bestanden.\n";
