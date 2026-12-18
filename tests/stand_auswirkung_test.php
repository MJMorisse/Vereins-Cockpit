<?php
declare(strict_types=1);

// Tests fuer Stand-Pruefung (Konzept 5, Punkt 5) und Auswirkungsanzeige (Konzept 5, Punkt 3).
// Ausfuehrung: php tests/stand_auswirkung_test.php
// Keine Datenbank noetig. Getestet werden: die reine Konfliktlogik, die Auswirkungsanzeige,
// die Ablehnung ohne Stand (Funktionsaufruf, vor jeder Verbindung), das Entfernen einer neuen Datei
// bei fehlgeschlagenem Speichern (Funktionsaufruf ohne Datenbank), und die Verdrahtung im Logo-Formular.
// NICHT getestet: die Zeilensperre (FOR UPDATE), der Rollback in MariaDB und der Fall Konflikt mit
// echter Datenbank (kern_vereinsdaten_speichern liefert dann konflikt=true). Das wird auf Staging geprueft.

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

// Meldung bei Konflikt ist neutral und fordert zum erneuten Speichern auf
pruefe('Konfliktmeldung ist neutral und fordert zum erneuten Speichern auf', str_contains(KERN_VEREINSDATEN_KONFLIKT_MELDUNG, 'erneut speichern') && !str_contains(KERN_VEREINSDATEN_KONFLIKT_MELDUNG, 'Seite neu'));

// 2. Stand wird vor jeder Verbindung geprueft (ungueltige Angaben ergeben ok=false ohne DB-Zugriff)
$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', ['farbe_primaer' => '#000000']);
pruefe('Stand mit unbekanntem Schluessel: ok=false', $r['ok'] === false);
pruefe('Stand mit unbekanntem Schluessel: keine Konfliktmarkierung', !isset($r['konflikt']));

$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', ['logo_pfad' => ['kein', 'String']]);
pruefe('Stand mit ungueltigem Wert-Typ: ok=false', $r['ok'] === false);

// 2a. Geschriebener Schluessel fehlt im Stand: abgelehnt, vor jeder Verbindung.
$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', ['name' => null]);
pruefe('Schluessel wird geschrieben, fehlt aber im Stand: ok=false', $r['ok'] === false);
pruefe('Schluessel wird geschrieben, fehlt aber im Stand: keine Konfliktmarkierung', !isset($r['konflikt']));
pruefe('Schluessel wird geschrieben, fehlt aber im Stand: Meldung nennt den Schluessel', str_contains(implode(' ', $r['fehler']), 'logo_pfad'));

// 2b. Stand fehlt: Pflichtargument. Ohne Angabe bricht PHP ab (ArgumentCountError), vor jeder Verbindung.
$ohneStand = false;
try {
    kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test');
} catch (ArgumentCountError $e) {
    $ohneStand = true;
}
pruefe('Schnittstelle ohne Stand-Argument wird abgelehnt (ArgumentCountError)', $ohneStand);

// Leerer Stand (Feld im POST fehlt oder ist leer): ok=false, nichts geschrieben, vor jeder Verbindung.
$r = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/a.png'], 'ci-test', []);
pruefe('Leerer Stand: ok=false', $r['ok'] === false);
pruefe('Leerer Stand: keine Konfliktmarkierung', !isset($r['konflikt']));
pruefe('Leerer Stand: Meldung nennt den Stand', str_contains(implode(' ', $r['fehler']), 'Stand'));

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);

// Logo-Speichern ohne Stand: keine Datei, kein Pfad
$r = kern_logo_speichern($png, 'png', 'ci-test', []);
pruefe('Logo ohne Stand: ok=false', $r['ok'] === false);
pruefe('Logo ohne Stand: kein neuer Pfad geliefert', !isset($r['pfad']));

// 2c. Neue Datei wird entfernt, wenn das Speichern fehlschlaegt.
// Ohne Datenbank schlaegt die Verbindung fehl; der Pfad ist derselbe wie bei einem Konflikt.
// Nur ausfuehren, wenn keine Admin-DB-Konfiguration vorhanden ist. Sonst wuerde der Test echt schreiben.
if (is_file(vc_config_dir() . '/admin-db.env')) {
    echo 'Hinweis: Datei-Entfernungstest uebersprungen (admin-db.env im Konfigurationsordner vorhanden).' . PHP_EOL;
} else {
    $ordner = kern_logo_speicherordner();
    $ordner_angelegt = false;
    if (!is_dir($ordner)) {
        $ordner_angelegt = @mkdir($ordner, 0750, true);
    }
    pruefe('Datei-Entfernung: Upload-Ordner verfuegbar', is_dir($ordner));
    if (is_dir($ordner)) {
        $vorher = scandir($ordner);
        $r = kern_logo_speichern($png, 'png', 'ci-test', ['logo_pfad' => 'uploads/alt.png']);
        $nachher = scandir($ordner);
        pruefe('Datei-Entfernung: Speichern meldet ok=false', $r['ok'] === false);
        pruefe('Datei-Entfernung: neue Datei ist wieder entfernt (Ordnerinhalt unveraendert)', $vorher === $nachher);
        if ($ordner_angelegt) {
            @rmdir($ordner);
        }
    }
}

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

// 4. Verdrahtung (Quelltext-Pruefung, schwach: prueft nur Strings, kein Ablauf).
$formular = (string) file_get_contents(__DIR__ . '/../web/admin/logo.php');
pruefe('Logo-Formular: Stand-Feld vorhanden', str_contains($formular, 'name="stand_logo_pfad"'));
pruefe('Logo-Formular: Auswirkung wird angezeigt', str_contains($formular, 'kern_vereinsdaten_auswirkungen'));
pruefe('Logo-Formular: Stand wird an den Upload uebergeben', str_contains($formular, 'kern_logo_hochladen(is_array($datei) ? $datei : [], $benutzer, $erwartet)'));
pruefe('Logo-Formular: fehlender Stand wird abgelehnt', str_contains($formular, 'Der Stand des Logos fehlt'));
pruefe('Logo-Formular: neuer Stand nach Erfolg uebernommen', str_contains($formular, 'standLogo = (string) ($ergebnis'));

$kern = (string) file_get_contents(__DIR__ . '/../web/kern/logo.php');
pruefe('Logo-Speichern verlangt Stand (Pflicht)', str_contains($kern, 'function kern_logo_speichern(string $inhalt, string $endung, string $benutzer, array $erwartet)'));
pruefe('Logo-Speichern gibt Stand an Schnittstelle weiter', str_contains($kern, 'kern_vereinsdaten_speichern([\'logo_pfad\' => $neu], $benutzer, $erwartet)'));
pruefe('Logo-Speichern liefert neuen Pfad bei Erfolg', str_contains($kern, '=> $neu];'));

// Schnittstelle: Stand-Parameter Pflicht, Benutzer bleibt Pflicht
$schnitt = (string) file_get_contents(__DIR__ . '/../web/kern/vereinsdaten.php');
pruefe('Schnittstelle: Stand-Parameter ist Pflicht', str_contains($schnitt, 'function kern_vereinsdaten_speichern(array $werte, string $benutzer, array $erwartet): array'));
pruefe('Schnittstelle: Konflikt fuehrt zu Rollback und konflikt=true (Quelltext, schwach)', str_contains($schnitt, "'konflikt' => true") && str_contains($schnitt, '$pdo->rollBack();'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . ' fehlgeschlagen.' . PHP_EOL;
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . PHP_EOL;
}
exit($fehlgeschlagen === [] ? 0 : 1);
