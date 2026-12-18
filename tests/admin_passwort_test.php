<?php
declare(strict_types=1);

// Tests fuer web/kern/admin_passwort.php und die Migration 0003 (kern_admin_benutzer).
// Ausfuehrung: php tests/admin_passwort_test.php
// Keine Datenbank noetig. Die Tabelle selbst wird nur als SQL-Datei geprueft, nicht gegen MariaDB.

require_once __DIR__ . '/../web/kern/admin_passwort.php';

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

// 1. Mindestlaenge
pruefe('Passwort mit 11 Zeichen ist ein Fehler', kern_admin_passwort_pruefen(str_repeat('a', 11)) !== []);
pruefe('Passwort mit 12 Zeichen ist gueltig', kern_admin_passwort_pruefen(str_repeat('a', 12)) === []);
pruefe('leeres Passwort ist ein Fehler', kern_admin_passwort_pruefen('') !== []);
pruefe('12 Zeichen mit Umlauten sind gueltig', kern_admin_passwort_pruefen(str_repeat('ä', 12)) === []);
pruefe('11 Zeichen mit Umlauten sind ein Fehler', kern_admin_passwort_pruefen(str_repeat('ä', 11)) !== []);

// 1b. Obergrenze 72 Bytes (bcrypt). Abgelehnt, nicht gekuerzt.
pruefe('Passwort mit 72 Bytes ist gueltig', kern_admin_passwort_pruefen(str_repeat('a', 72)) === []);
pruefe('Passwort mit 73 Bytes ist ein Fehler', kern_admin_passwort_pruefen(str_repeat('a', 73)) !== []);
pruefe('36 Umlaute (72 Bytes) sind gueltig', kern_admin_passwort_pruefen(str_repeat('ä', 36)) === []);
pruefe('37 Umlaute (74 Bytes) sind ein Fehler', kern_admin_passwort_pruefen(str_repeat('ä', 37)) !== []);
$meldungen = kern_admin_passwort_pruefen(str_repeat('a', 73));
pruefe('Meldung zur 72-Byte-Grenze nennt die Grenze', count($meldungen) === 1 && str_contains($meldungen[0], '72 Bytes'));
$abgelehnt = false;
try {
    kern_admin_passwort_hash(str_repeat('a', 73));
} catch (InvalidArgumentException $e) {
    $abgelehnt = true;
}
pruefe('Hash bei 73 Bytes wird verweigert (keine Kuerzung)', $abgelehnt);

// 2. Hash (Testwerte, keine echten Zugangsdaten)
$klar = 'Testpasswort-1234';
$hash = kern_admin_passwort_hash($klar);
pruefe('Hash ist nicht der Klartext', $hash !== $klar);
pruefe('password_verify bestaetigt das richtige Passwort', password_verify($klar, $hash));
pruefe('password_verify lehnt falsches Passwort ab', !password_verify('Testpasswort-1235', $hash));
pruefe('Hilfsfunktion: richtiges Passwort wird bestaetigt', kern_admin_passwort_pruefen_gegen_hash($klar, $hash));
pruefe('Hilfsfunktion: falsches Passwort wird abgelehnt', !kern_admin_passwort_pruefen_gegen_hash('falsch-falsch-123', $hash));
pruefe('Hash passt in VARCHAR(255)', strlen($hash) <= 255);
pruefe('zwei Hashes desselben Passworts unterscheiden sich (Salz)', kern_admin_passwort_hash($klar) !== $hash);

// 3. Hash wird bei zu kurzem Passwort verweigert
$abgelehnt = false;
try {
    kern_admin_passwort_hash('kurz');
} catch (InvalidArgumentException $e) {
    $abgelehnt = true;
}
pruefe('Hash bei zu kurzem Passwort wird verweigert', $abgelehnt);

// 4. Benutzername (Eindeutigkeit wird in der Datenbank per UNIQUE erzwungen, nicht hier)
pruefe('leerer Benutzername ist ein Fehler', kern_admin_benutzername_pruefen('') !== []);
pruefe('Benutzername mit 64 Zeichen ist gueltig', kern_admin_benutzername_pruefen(str_repeat('b', 64)) === []);
pruefe('Benutzername mit 65 Zeichen ist ein Fehler', kern_admin_benutzername_pruefen(str_repeat('b', 65)) !== []);
pruefe('Benutzername vc_admin ist gueltig', kern_admin_benutzername_pruefen('vc_admin') === []);

// 4b. Benutzername wird klein geschrieben: "Anna" gilt als "anna".
pruefe('Anna wird zu anna', kern_admin_benutzername_normalisieren('Anna') === 'anna');
pruefe('Leerzeichen am Rand werden entfernt', kern_admin_benutzername_normalisieren('  Anna ') === 'anna');
pruefe('Grossbuchstaben in Umlauten werden klein', kern_admin_benutzername_normalisieren('ÄRZTIN') === 'ärztin');
pruefe('Pruefung arbeitet auf der normalisierten Form (64 Grossbuchstaben sind gueltig)', kern_admin_benutzername_pruefen(str_repeat('B', 64)) === []);
pruefe('Pruefung arbeitet auf der normalisierten Form (65 Grossbuchstaben sind ein Fehler)', kern_admin_benutzername_pruefen(str_repeat('B', 65)) !== []);

// 4c. Zeichensatz: nur a-z, 0-9, Punkt, Bindestrich, Unterstrich.
pruefe('Umlaut im Benutzernamen ist ein Fehler', kern_admin_benutzername_pruefen('müller') !== []);
pruefe('Grosser Umlaut (nach Kleinschreibung) ist ein Fehler', kern_admin_benutzername_pruefen('Ärztin') !== []);
pruefe('Leerzeichen innen ist ein Fehler', kern_admin_benutzername_pruefen('anna müller') !== []);
pruefe('Schraegstrich ist ein Fehler', kern_admin_benutzername_pruefen('anna/admin') !== []);
pruefe('Sonderzeichen @ ist ein Fehler', kern_admin_benutzername_pruefen('anna@verein') !== []);
pruefe('Ziffern, Punkt, Bindestrich und Unterstrich sind gueltig', kern_admin_benutzername_pruefen('anna.b-c_d9') === []);
pruefe('Leerzeichen am Rand werden vor der Pruefung entfernt', kern_admin_benutzername_pruefen('  anna  ') === []);

// 5. Migration 0003: Tabelle und Spalten vorhanden, keine verbotenen Woerter (wie bei 0002).
$migration = __DIR__ . '/../db/migrations/0003_admin_benutzer.sql';
$sql = is_file($migration) ? (string) file_get_contents($migration) : '';
pruefe('Migration 0003 ist vorhanden', $sql !== '');
pruefe('Migration legt kern_admin_benutzer an', str_contains($sql, 'CREATE TABLE kern_admin_benutzer'));
foreach (['id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', 'benutzername VARCHAR(64) NOT NULL', 'passwort_hash VARCHAR(255) NOT NULL', 'aktiv TINYINT(1) NOT NULL DEFAULT 1', 'angelegt_am DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'UNIQUE KEY uq_kern_admin_benutzername (benutzername)'] as $spalte) {
    pruefe('Migration 0003 enthaelt: ' . $spalte, str_contains($sql, $spalte));
}
pruefe('Migration 0003 enthaelt keine verbotenen Woerter', preg_match('/DROP|DELETE|TRUNCATE/i', $sql) !== 1);

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
