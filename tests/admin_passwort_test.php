<?php
declare(strict_types=1);

// Tests fuer web/kern/admin_passwort.php.
// Ausfuehrung: php tests/admin_passwort_test.php
// Keine Datenbank noetig.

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

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
