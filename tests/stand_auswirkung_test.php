<?php
declare(strict_types=1);

// Tests fuer Stand-Pruefung (Konzept 5, Punkt 5) und Auswirkungsanzeige (Konzept 5, Punkt 3).
// Ausfuehrung: php tests/stand_auswirkung_test.php
// Keine Datenbank noetig. Getestet werden: die reine Konfliktlogik, die Auswirkungsanzeige,
// die Pruefung des Stands vor jeder Verbindung und die Verdrahtung im Logo-Formular.
// NICHT getestet: die Zeilensperre (FOR UPDATE) und das Zurueckrollen gegen MariaDB. Das wird auf Staging geprueft.

require_once __DIR__ . '/../web/kern/logo.php';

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

// 1. Stand-Pruefung: reine Konfliktlogik
$k = kern_vereinsdaten_konflikt(['logo_pfad' => 'uploads/a.png'], ['logo_pfad' => 'uploads/a.png']);
pruefe('Gleicher Stand ergibt keinen Konflikt', $k === []);

// Zwei gleichzeitige Bearbeitungen: A oeffnet (sieht a.png), B speichert (b.png), A speichert erneut.
$k = kern_vereinsdaten_konflikt(['logo_pfad' => 'uploads/b.png'], ['logo_pfad' => 'uploads/a.png']);
pruefe('Zweite Speicherung mit altem Stand ergibt Konflikt bei logo_pfad', $k === ['logo_pfad']);

$k = kern_vereinsdaten_konflikt(['name' => 'Neu'], ['name' => 'Alt', 'logo_pfad' => '']);
pruefe('Konflikt wird je Schluessel gemeldet (nur name weicht ab)', $k === ['name']);

$k = kern_vereinsdaten_konflikt([], ['logo_pfad' => 'uploads/a.png']);
pruefe('Gesehenes Logo, das inzwischen fehlt, ergibt Konflikt', $k === ['logo_pfad']);

$k = kern_vereinsdaten_konflikt(['logo_pfad' => null], ['logo_pfad' => '']);
pruefe('NULL und leer gelten als gleicher Stand', $k === []);

$k = kern_vereinsdaten_konflikt(['logo_pfad' => 'uploads/a.png'], ['logo_pfad' => null]);
pruefe('Gesehen leer, inzwischen gesetzt: Konflikt', $k === ['logo_pfad']);

$k = kern_vereinsdaten_konflikt(['name' => 'X', 'logo_pfad' => 'uploads/a.png'], []);
pruefe('Ohne erwartete Schluessel kein Konflikt', $k === []);

// Meldung bei Konflikt ist eine Nutzermeldung
pruefe('Konfliktmeldung ist gesetzt und fordert zum Neuladen auf', str_contains(KERN_VEREINSDATEN_KONFLIKT_MELDUNG, 'neu'));

// 2. Stand wird vor jeder Verbindung geprueft (ungueltige Angaben ergeben ok=false ohne DB-Zugriff)
$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', ['farbe_primaer' => '#000000']);
pruefe('Stand mit unbekanntem Schluessel: ok=false', $r['ok'] === false);
pruefe('Stand mit unbekanntem Schluessel: keine Konfliktmarkierung', !isset($r['konflikt']));

$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', ['logo_pfad' => ['kein', 'String']]);
pruefe('Stand mit ungueltigem Wert-Typ: ok=false', $r['ok'] === false);

// 3. Auswirkungsanzeige
$a = kern_vereinsdaten_auswirkungen(['logo_pfad']);
pruefe('Logo: genau eine Stelle', count($a) === 1);
pruefe('Logo: Stelle ist die Startseite', str_contains($a[0] ?? '', 'Startseite'));
pruefe('Logo: Stelle nennt das Logo', str_contains($a[0] ?? '', 'Logo'));

$a = kern_vereinsdaten_auswirkungen(['name']);
pruefe('Name: Stelle nennt Kopfzeile der Startseite', count($a) === 1 && str_contains($a[0], 'Kopfzeile'));

$a = kern_vereinsdaten_auswirkungen(['kontakt_email', 'kontakt_telefon']);
pruefe('Kontakt: zwei Stellen in der Fusszeile', count($a) === 2 && str_contains($a[0], 'Fußzeile') && str_contains($a[1], 'Fußzeile'));

$a = kern_vereinsdaten_auswirkungen(['name', 'name']);
pruefe('Doppelte Schluessel ergeben keine doppelte Stelle', count($a) === 1);

$a = kern_vereinsdaten_auswirkungen(['farbe_primaer', 42]);
pruefe('Unbekannte Schluessel werden ausgelassen', $a === []);

$a = kern_vereinsdaten_auswirkungen([]);
pruefe('Ohne Schluessel keine Auswirkung', $a === []);

// 4. Verdrahtung: Logo-Formular zeigt die Auswirkung vor dem Hochladen und schickt den Stand mit
$formular = (string) file_get_contents(__DIR__ . '/../web/admin/logo.php');
pruefe('Logo-Formular: Stand-Feld vorhanden', str_contains($formular, 'name="stand_logo_pfad"'));
pruefe('Logo-Formular: Auswirkung wird angezeigt', str_contains($formular, 'kern_vereinsdaten_auswirkungen'));
pruefe('Logo-Formular: Stand wird an den Upload uebergeben', str_contains($formular, 'kern_logo_hochladen(is_array($datei) ? $datei : [], $benutzer, $erwartet)'));

// Speicherung: Stand-Parameter ist durchgereicht
$kern = (string) file_get_contents(__DIR__ . '/../web/kern/logo.php');
pruefe('Logo-Speichern nimmt optionalen Stand entgegen', str_contains($kern, 'function kern_logo_speichern(string $inhalt, string $endung, string $benutzer, ?array $erwartet = null)'));
pruefe('Logo-Speichern gibt Stand an Schnittstelle weiter', str_contains($kern, 'kern_vereinsdaten_speichern([\'logo_pfad\' => $neu], $benutzer, $erwartet)'));

// Schnittstelle: Stand-Parameter optional, Benutzer bleibt Pflicht
$schnitt = (string) file_get_contents(__DIR__ . '/../web/kern/vereinsdaten.php');
pruefe('Schnittstelle: Stand-Parameter ist optional', str_contains($schnitt, 'function kern_vereinsdaten_speichern(array $werte, string $benutzer, ?array $erwartet = null)'));
pruefe('Schnittstelle: Konflikt fuehrt zu Rollback und konflikt=true', str_contains($schnitt, "'konflikt' => true") && str_contains($schnitt, '$pdo->rollBack();'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
