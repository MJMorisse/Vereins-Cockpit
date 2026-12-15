<?php
declare(strict_types=1);

// Tests fuer web/admin/anmeldung_lib.php: Passwortpruefung, CSRF-Token, Sperrlogik (rein), Konfig-Datei, Fehlerprotokoll (rein).
// Ausfuehrung: php tests/admin_login_test.php
// Keine Datenbank, keine Sitzung. Testpasswoerter sind Platzhalter, keine echten Zugangsdaten.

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

// 1. Passwortpruefung (password_verify ueber vc_admin_anmeldung_erlaubt)
$klar = 'Testpasswort-1234';
$hash = password_hash($klar, PASSWORD_DEFAULT);
$aktiv = ['id' => 1, 'benutzername' => 'admin1', 'passwort_hash' => $hash, 'aktiv' => '1'];
$inaktiv = ['id' => 2, 'benutzername' => 'admin2', 'passwort_hash' => $hash, 'aktiv' => '0'];

pruefe('Erfolg: aktiv und richtiges Passwort', vc_admin_anmeldung_erlaubt($aktiv, $klar) === true);
pruefe('Fehler: falsches Passwort', vc_admin_anmeldung_erlaubt($aktiv, 'Testpasswort-1235') === false);
pruefe('Fehler: leeres Passwort', vc_admin_anmeldung_erlaubt($aktiv, '') === false);
pruefe('inaktiv: richtiges Passwort wird abgelehnt', vc_admin_anmeldung_erlaubt($inaktiv, $klar) === false);
pruefe('inaktiv: falsches Passwort wird abgelehnt', vc_admin_anmeldung_erlaubt($inaktiv, 'falsch-falsch-123') === false);
pruefe('unbekanntes Konto wird abgelehnt', vc_admin_anmeldung_erlaubt(null, $klar) === false);
pruefe('leerer Hash wird abgelehnt', vc_admin_anmeldung_erlaubt(['aktiv' => 1, 'passwort_hash' => ''], $klar) === false);
pruefe('aktiv als int 1 wird akzeptiert', vc_admin_anmeldung_erlaubt(['aktiv' => 1, 'passwort_hash' => $hash], $klar) === true);

// 2. CSRF-Token
$token = bin2hex(random_bytes(32));
pruefe('CSRF: passender Token wird akzeptiert', vc_admin_csrf_pruefen($token, $token) === true);
pruefe('CSRF: falscher Token wird abgelehnt', vc_admin_csrf_pruefen(bin2hex(random_bytes(32)), $token) === false);
pruefe('CSRF: fehlender gesendeter Token wird abgelehnt', vc_admin_csrf_pruefen(null, $token) === false);
pruefe('CSRF: leerer gesendeter Token wird abgelehnt', vc_admin_csrf_pruefen('', $token) === false);
pruefe('CSRF: fehlender Sitzungs-Token wird abgelehnt', vc_admin_csrf_pruefen($token, null) === false);
pruefe('CSRF: leerer Sitzungs-Token wird abgelehnt', vc_admin_csrf_pruefen('', '') === false);

// 3. Sperrlogik (rein, neue Regel ueber vc_admin_sperre_aus_verlauf, Zeit in Unix-Sekunden)
$jetzt = 1_000_000;
$fehl = static fn (array $zeiten): array => array_map(
    static fn (int $z): array => ['erfolgreich' => false, 'zeit' => $z],
    $zeiten
);

pruefe('Sperre: 0 Fehlversuche: nicht gesperrt', vc_admin_sperre_aus_verlauf([], $jetzt) === false);
pruefe('Sperre: 4 Fehlversuche im Fenster: nicht gesperrt',
    vc_admin_sperre_aus_verlauf($fehl([$jetzt - 180, $jetzt - 120, $jetzt - 60, $jetzt]), $jetzt) === false);
pruefe('Sperre: 5 Fehlversuche im Fenster: gesperrt',
    vc_admin_sperre_aus_verlauf($fehl([$jetzt - 240, $jetzt - 180, $jetzt - 120, $jetzt - 60, $jetzt]), $jetzt) === true);
pruefe('Sperre: 5 Fehlversuche, Sperrende erreicht: nicht gesperrt',
    vc_admin_sperre_aus_verlauf($fehl([$jetzt - 240, $jetzt - 180, $jetzt - 120, $jetzt - 60, $jetzt]), $jetzt + VC_ADMIN_SPERRE_SEKUNDEN) === false);
pruefe('Sperre: Fehlversuche vor einem Erfolg zaehlen nicht mehr',
    vc_admin_sperre_aus_verlauf(array_merge(
        $fehl([$jetzt - 240, $jetzt - 180, $jetzt - 120, $jetzt - 60]),
        [['erfolgreich' => true, 'zeit' => $jetzt - 30]],
        $fehl([$jetzt])
    ), $jetzt) === false);

// 4. Konfig-Datei /etc/vc/admin-db.env (Pfad als Parameter, Datei im temporaeren Verzeichnis)
pruefe('Konfig: fehlende Datei ergibt null', vc_admin_db_konfig('/nicht/vorhanden/admin-db.env') === null);

$tmp = tempnam(sys_get_temp_dir(), 'vcenv');
file_put_contents($tmp, "# Kommentar\nDB_HOST=localhost\nDB_NAME=vc_test\nDB_USER=vc_admin\nDB_PASS=platzhalter\n");
$k = vc_admin_db_konfig($tmp);
pruefe('Konfig: vollstaendige Datei wird gelesen', $k !== null && $k['host'] === 'localhost' && $k['name'] === 'vc_test' && $k['user'] === 'vc_admin' && $k['pass'] === 'platzhalter');

file_put_contents($tmp, "DB_HOST=localhost\nDB_NAME=vc_test\nDB_USER=vc_admin\n");
pruefe('Konfig: fehlender Schluessel DB_PASS ergibt null', vc_admin_db_konfig($tmp) === null);
unlink($tmp);

// 5. Benutzername normalisieren (bereits im Kern getestet, hier nur fuer die Anmeldung)
pruefe('Anmeldung: Anna wird als anna gesucht', kern_admin_benutzername_normalisieren(' Anna ') === 'anna');

// 6. Fehlerprotokoll (reine Formatierung, keine Ausgabe). Beispielpasswort darf nie in der Zeile stehen.
$beispielPasswort = 'Beispielpasswort-987';
$dbBenutzer = 'vc_admin_db';
$loginName = 'anna';

$zeileKonfig = vc_admin_protokoll_konfig('Schluessel fehlt oder leer: DB_PASS', '/etc/vc/admin-db.env');
pruefe('Protokoll Konfig: Praefix vc-admin:', str_starts_with($zeileKonfig, 'vc-admin:'));
pruefe('Protokoll Konfig: nennt Schluessel', str_contains($zeileKonfig, 'DB_PASS'));
pruefe('Protokoll Konfig: nennt Pfad', str_contains($zeileKonfig, '/etc/vc/admin-db.env'));

$zeileDb = vc_admin_protokoll_db(
    'HY000',
    "SQLSTATE[HY000] [1045] Access denied for user '$dbBenutzer'@'localhost' (using password: YES) fuer $loginName",
    [$loginName, $dbBenutzer, $beispielPasswort]
);
pruefe('Protokoll DB: Praefix vc-admin:', str_starts_with($zeileDb, 'vc-admin:'));
pruefe('Protokoll DB: Fehlercode enthalten', str_contains($zeileDb, 'HY000'));
pruefe('Protokoll DB: DB-Benutzer nicht enthalten', !str_contains($zeileDb, $dbBenutzer));
pruefe('Protokoll DB: Login-Name nicht enthalten', !str_contains($zeileDb, $loginName));

$zeileTabelle = vc_admin_protokoll_db(
    '42S02',
    "Table 'vc.kern_admin_benutzer' doesn't exist\nzweite Zeile $beispielPasswort",
    [$loginName, $dbBenutzer, $beispielPasswort]
);
pruefe('Protokoll DB: Passwort nicht enthalten', !str_contains($zeileTabelle, $beispielPasswort));
pruefe('Protokoll DB: eine Zeile, keine Zeilenumbrueche', !str_contains($zeileTabelle, "\n"));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
