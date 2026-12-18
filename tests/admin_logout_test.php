<?php
declare(strict_types=1);

// Tests fuer die Logout-Pruefung in web/admin/anmeldung_lib.php (Methode POST und CSRF-Token).
// Ausfuehrung: php tests/admin_logout_test.php
// Keine Datenbank, keine Sitzung. Token sind Platzhalter, keine echten Zugangsdaten.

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

$token = bin2hex(random_bytes(32));
$fremd = bin2hex(random_bytes(32));

pruefe('Logout: POST mit passendem Token erlaubt', vc_admin_logout_erlaubt('POST', $token, $token) === true);
pruefe('Logout: GET mit passendem Token abgelehnt', vc_admin_logout_erlaubt('GET', $token, $token) === false);
pruefe('Logout: PUT mit passendem Token abgelehnt', vc_admin_logout_erlaubt('PUT', $token, $token) === false);
pruefe('Logout: POST mit falschem Token abgelehnt', vc_admin_logout_erlaubt('POST', $fremd, $token) === false);
pruefe('Logout: POST ohne gesendeten Token abgelehnt', vc_admin_logout_erlaubt('POST', null, $token) === false);
pruefe('Logout: POST mit leerem Token abgelehnt', vc_admin_logout_erlaubt('POST', '', $token) === false);
pruefe('Logout: POST ohne Sitzungs-Token abgelehnt', vc_admin_logout_erlaubt('POST', $token, null) === false);
pruefe('Logout: POST mit leerem Sitzungs-Token abgelehnt', vc_admin_logout_erlaubt('POST', '', '') === false);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
