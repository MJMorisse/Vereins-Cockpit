<?php
declare(strict_types=1);

// Tests fuer die Rechte im Adminbereich (M2-07, Koordinator-Entscheidung 24.12.2026, Start: Rolle admin).
// Ausfuehrung: php tests/rechte_test.php
// Keine Datenbank, keine Sitzung. Prueft die reinen Regeln aus web/kern/rechte.php, die Seitenliste gegen web/admin/,
// das Menue, die Aktionen, das Verhalten ohne Recht (eigener PHP-Prozess, 403 ohne Inhalt) und das Fehlen von SQL.
// Testwerte sind Platzhalter.

require_once __DIR__ . '/../web/kern/rechte.php';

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

// 1. Rechte und Rolle admin
pruefe('Rechte: Start enthaelt nur admin', VC_RECHTE === ['admin']);
pruefe('Rolle admin hat das Recht admin', kern_recht_rolle_hat('admin', 'admin') === true);
pruefe('Rolle admin hat kein unbekanntes Recht', kern_recht_rolle_hat('admin', 'matrix') === false);

// 2. Konto ohne Rolle oder mit unbekannter Rolle hat kein Recht
foreach ([null, '', 'Admin', ' admin', 'admin ', 'verwaltung', 'nur-lesen'] as $testRolle) {
    pruefe('Ohne Recht: Rolle ' . var_export($testRolle, true) . ' sieht index.php nicht',
        kern_recht_seite_erlaubt('index.php', $testRolle) === false);
}

// 3. Seitenliste gegen web/admin/: jede Adminseite ist eingetragen, jede eingetragene Seite existiert
$seiten = glob(__DIR__ . '/../web/admin/*.php');
pruefe('Seitenliste: web/admin enthaelt PHP-Dateien', is_array($seiten) && $seiten !== []);
foreach (is_array($seiten) ? $seiten : [] as $pfad) {
    $name = basename($pfad);
    if (str_ends_with($name, '_lib.php')) {
        continue; // Bausteine, keine Seiten
    }
    pruefe("Seitenliste: $name ist eingetragen", array_key_exists($name, VC_SEITEN_RECHTE));
}
foreach (VC_SEITEN_RECHTE as $seite => $recht) {
    pruefe("Seitenliste: $seite existiert in web/admin", is_file(__DIR__ . '/../web/admin/' . $seite));
    if ($recht === 'admin') {
        pruefe("Seitenliste: admin sieht $seite", kern_recht_seite_erlaubt($seite, 'admin') === true);
    }
}

// 4. Anmeldung und Abmeldung brauchen kein Recht; unbekannte Seiten sind gesperrt
pruefe('Ohne Anmeldung: login.php erreichbar', kern_recht_seite_erlaubt('login.php', null) === true);
pruefe('Ohne Anmeldung: logout.php erreichbar', kern_recht_seite_erlaubt('logout.php', null) === true);
pruefe('Unbekannte Seite ist gesperrt, auch fuer admin', kern_recht_seite_erlaubt('unbekannt.php', 'admin') === false);
pruefe('Pfad statt Dateiname ist gesperrt', kern_recht_seite_erlaubt('../kern/rechte.php', 'admin') === false);

// 5. Menue: nur Punkte mit Recht
$menue = [
    ['seite' => 'stammdaten.php', 'text' => 'Stammdaten'],
    ['seite' => 'benutzer.php', 'text' => 'Benutzer'],
    ['seite' => 'unbekannt.php', 'text' => 'Unbekannt'],
];
pruefe('Menue: admin sieht die beiden bekannten Punkte', count(kern_recht_menue($menue, 'admin')) === 2);
pruefe('Menue: unbekannte Seite wird nie angezeigt',
    !in_array('unbekannt.php', array_column(kern_recht_menue($menue, 'admin'), 'seite'), true));
pruefe('Menue: ohne Rolle leer', kern_recht_menue($menue, null) === []);
pruefe('Menue: Rolle verwaltung leer', kern_recht_menue($menue, 'verwaltung') === []);
pruefe('Menue: Reihenfolge bleibt erhalten',
    array_column(kern_recht_menue($menue, 'admin'), 'seite') === ['stammdaten.php', 'benutzer.php']);

// 6. Aktionen (Schaltflaechen)
pruefe('Aktion modul_schalten: admin erlaubt', kern_recht_aktion_erlaubt('modul_schalten', 'admin') === true);
pruefe('Aktion modul_schalten: ohne Rolle nicht', kern_recht_aktion_erlaubt('modul_schalten', null) === false);
pruefe('Aktion modul_schalten: Rolle verwaltung nicht', kern_recht_aktion_erlaubt('modul_schalten', 'verwaltung') === false);
pruefe('Aktion unbekannt: gesperrt', kern_recht_aktion_erlaubt('alles_loeschen', 'admin') === false);

// 7. Verhalten ohne Recht: 403 ohne Inhalt. Die Pruefung laeuft in einem eigenen PHP-Prozess ohne Datenbank.
// Erwartet: mit Recht wird die Seite fortgesetzt (Marke INHALT), ohne Recht endet die Ausgabe vor der Marke.
function vc_test_seite_ausgeben(string $seite, ?string $rolle): string
{
    $rechteDatei = realpath(__DIR__ . '/../web/kern/rechte.php');
    if ($rechteDatei === false) {
        return '';
    }
    $rollenText = $rolle === null ? 'null' : var_export($rolle, true);
    $code = 'require ' . var_export($rechteDatei, true) . '; '
        . 'kern_recht_seite_pruefen(' . var_export($seite, true) . ', ' . $rollenText . '); '
        . "echo 'INHALT';";
    $ausgabe = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
    return is_string($ausgabe) ? $ausgabe : '';
}

pruefe('Prozess: admin sieht die Seite (Marke INHALT)', str_contains(vc_test_seite_ausgeben('index.php', 'admin'), 'INHALT'));
pruefe('Prozess: Konto ohne Rolle bekommt keinen Inhalt', !str_contains(vc_test_seite_ausgeben('index.php', null), 'INHALT'));
pruefe('Prozess: Rolle verwaltung bekommt keinen Inhalt', !str_contains(vc_test_seite_ausgeben('index.php', 'verwaltung'), 'INHALT'));
pruefe('Prozess: unbekannte Seite bekommt keinen Inhalt', !str_contains(vc_test_seite_ausgeben('unbekannt.php', 'admin'), 'INHALT'));

// 8. Kein SQL in der Rechte-Datei und in den Adminseiten (Konzept Abschnitt 5.2). Eigentuemer-Register unberuehrt.
// SQL-Muster ohne Rücksicht auf Groß-/Kleinschreibung. Erkannt werden Aufrufe von prepare, query, exec und
// SQL-Schlüsselwörter in typischer Folge (z. B. SELECT ... FROM, DELETE FROM). So gilt HTML <select> oder CSS "select" nicht als SQL.
$sqlMuster = '/\b(SELECT\s+[\w\s,.*`]+?\s+FROM\s+\w|INSERT\s+INTO\s+\w|UPDATE\s+\w+\s+SET\s|DELETE\s+FROM\s+\w|TRUNCATE\s+TABLE\s|DROP\s+(TABLE|DATABASE|INDEX|VIEW)\s)|\b(prepare|query|exec)\s*\(/i';
$rechteText = file_get_contents(__DIR__ . '/../web/kern/rechte.php');
pruefe('Kein SQL in web/kern/rechte.php', is_string($rechteText) && preg_match($sqlMuster, $rechteText) === 0);
foreach (is_array($seiten) ? $seiten : [] as $pfad) {
    $inhalt = file_get_contents($pfad);
    pruefe('Kein SQL in web/admin/' . basename($pfad), is_string($inhalt) && preg_match($sqlMuster, $inhalt) === 0);
}

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
