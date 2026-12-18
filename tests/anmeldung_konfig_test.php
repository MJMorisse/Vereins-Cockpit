<?php
declare(strict_types=1);

// Tests fuer vc_admin_wert_bereinigen() und vc_admin_db_konfig() in web/admin/anmeldung_lib.php.
// Ausfuehrung: php tests/anmeldung_konfig_test.php
// Keine Datenbank noetig. Alle Testwerte sind frei erfunden und keine echten Zugangsdaten.

require_once __DIR__ . '/../web/admin/anmeldung_lib.php';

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

// 1. Reine Bereinigung eines Wertes
pruefe('doppelte Anfuehrungszeichen werden entfernt', vc_admin_wert_bereinigen('"Testwert1"') === 'Testwert1');
pruefe('einfache Anfuehrungszeichen werden entfernt', vc_admin_wert_bereinigen("'Testwert1'") === 'Testwert1');
pruefe('Wert ohne Anfuehrungszeichen bleibt unveraendert', vc_admin_wert_bereinigen('Testwert1') === 'Testwert1');
pruefe('Leerzeichen innen bleiben (ohne Anfuehrungszeichen)', vc_admin_wert_bereinigen('Test wert 1') === 'Test wert 1');
pruefe('Leerzeichen innen bleiben (doppelte Anfuehrungszeichen)', vc_admin_wert_bereinigen('"Test wert 1"') === 'Test wert 1');
pruefe('Leerzeichen innen bleiben (einfache Anfuehrungszeichen)', vc_admin_wert_bereinigen("'Test wert 1'") === 'Test wert 1');
pruefe('Leerzeichen am Rand werden vor dem Entfernen entfernt', vc_admin_wert_bereinigen('  "Testwert1"  ') === 'Testwert1');
pruefe('Anfuehrungszeichen im Inneren bleiben', vc_admin_wert_bereinigen('"Test\'wert"') === "Test'wert");
pruefe('Hashzeichen im Inneren bleibt', vc_admin_wert_bereinigen('"ab#cd"') === 'ab#cd');
pruefe('nur ein oeffnendes Anfuehrungszeichen bleibt', vc_admin_wert_bereinigen('"Testwert1') === '"Testwert1');
pruefe('ungleiche Anfuehrungszeichen bleiben', vc_admin_wert_bereinigen('"Testwert1\'') === '"Testwert1\'');
pruefe('einzelnes Anfuehrungszeichen bleibt', vc_admin_wert_bereinigen('"') === '"');
pruefe('leere Anfuehrungszeichen ergeben leeren Wert', vc_admin_wert_bereinigen('""') === '');
pruefe('Randfall: Wert in gleichen Anfuehrungszeichen am Anfang und Ende wird als Paar entfernt', vc_admin_wert_bereinigen('"abc"') === 'abc');

// 2. Einlesen der Konfigurationsdatei (temporaere Datei, Fehlerprotokoll in temporaere Datei umgeleitet)
$pfad = tempnam(sys_get_temp_dir(), 'vcadmkonf');
$logPfad = tempnam(sys_get_temp_dir(), 'vcadmlog');
ini_set('error_log', $logPfad);

// Mit Anfuehrungszeichen, Kommentar und Leerzeile
file_put_contents($pfad, "# Kommentar\nDB_HOST=localhost\n\nDB_NAME=\"Testdb 1\"\nDB_USER='Testnutzer 1'\nDB_PASS=\"Test pass 1\"\n");
$konfig = vc_admin_db_konfig($pfad);
pruefe('Konfig mit Anfuehrungszeichen wird gelesen', $konfig !== null);
pruefe('Host ohne Anfuehrungszeichen unveraendert', ($konfig['host'] ?? null) === 'localhost');
pruefe('Datenbankname in doppelten Anfuehrungszeichen bereinigt', ($konfig['name'] ?? null) === 'Testdb 1');
pruefe('Benutzer mit einfachen Anfuehrungszeichen bereinigt', ($konfig['user'] ?? null) === 'Testnutzer 1');
pruefe('Passwort mit doppelten Anfuehrungszeichen und Leerzeichen bereinigt', ($konfig['pass'] ?? null) === 'Test pass 1');

// Ohne Anfuehrungszeichen
file_put_contents($pfad, "DB_HOST=localhost\nDB_NAME=Testdb2\nDB_USER=Testnutzer2\nDB_PASS=Testpass2\n");
$konfig = vc_admin_db_konfig($pfad);
pruefe('Passwort ohne Anfuehrungszeichen bleibt unveraendert', ($konfig['pass'] ?? null) === 'Testpass2');

// Leeres Passwort in Anfuehrungszeichen gilt als fehlend
file_put_contents($pfad, "DB_HOST=localhost\nDB_NAME=Testdb3\nDB_USER=Testnutzer3\nDB_PASS=\"\"\n");
pruefe('leeres Passwort in Anfuehrungszeichen wird abgelehnt', vc_admin_db_konfig($pfad) === null);

// Fehlender Schluessel
file_put_contents($pfad, "DB_HOST=localhost\nDB_NAME=Testdb4\nDB_USER=Testnutzer4\n");
pruefe('fehlender DB_PASS wird abgelehnt', vc_admin_db_konfig($pfad) === null);

// Datei fehlt
pruefe('fehlende Datei wird abgelehnt', vc_admin_db_konfig($pfad . '.gibtesnicht') === null);

// 3. Fehlerprotokoll enthaelt keine Werte aus der Konfiguration
$log = (string) file_get_contents($logPfad);
pruefe('Protokoll enthaelt Fehlerzeilen mit Praefix vc-admin:', str_contains($log, 'vc-admin:'));
foreach (['Test pass 1', 'Testpass2', 'Testnutzer 1', 'Testnutzer2', 'Testnutzer4', 'Testdb 1', 'Testdb4'] as $geheim) {
    pruefe('Protokoll enthaelt keinen Konfigurationswert: ' . $geheim, !str_contains($log, $geheim));
}

ini_restore('error_log');
@unlink($pfad);
@unlink($logPfad);

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
