<?php
declare(strict_types=1);

/*
 * Tests Adminseite Personen (M2-03a), statische Quelltextpruefung ohne Server und ohne Datenbank.
 * Geprueft wird: Anmeldepruefung vor jeder Ausgabe und vor jeder Verarbeitung der Eingaben,
 * kein SQL in der Adminseite, Eintrag in ERLAUBTE_EINSTIEGE (tests/sicherheit_test.php).
 * Nicht geprueft (offen, nur mit laufendem Server pruefbar): die Weiterleitung im Browser (HTTP 302 auf login.php)
 * und die Funktion vc_admin_weiterleiten() selbst.
 */

$fehlgeschlagen = 0;

function anmeldung_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

$seite = __DIR__ . '/../web/admin/personen.php';
$q = @file_get_contents($seite);
anmeldung_pruefe('web/admin/personen.php ist lesbar', $q !== false);
$q = $q === false ? '' : $q;

$guard = strpos($q, '$benutzer = vc_admin_angemeldet();');
$weiter = strpos($q, "vc_admin_weiterleiten('login.php')");
$doctype = strpos($q, '<!DOCTYPE');
$erstesPost = strpos($q, '$_POST');
$erstesGet = strpos($q, '$_GET');

anmeldung_pruefe('Anmeldepruefung vorhanden', $guard !== false);
anmeldung_pruefe('Bei fehlender Anmeldung Weiterleitung auf login.php', preg_match('/if \(\$benutzer === null\) \{\s*vc_admin_weiterleiten\(.login\.php.\);/', $q) === 1);
anmeldung_pruefe('Anmeldepruefung steht vor der Ausgabe (kein HTML davor)', $guard !== false && $doctype !== false && $guard < $doctype && $weiter !== false && $weiter < $doctype);
anmeldung_pruefe('Keine Verarbeitung von POST-Eingaben vor der Anmeldepruefung', $guard !== false && ($erstesPost === false || $erstesPost > $guard));
anmeldung_pruefe('Keine Verarbeitung von GET-Eingaben vor der Anmeldepruefung', $guard !== false && ($erstesGet === false || $erstesGet > $guard));
anmeldung_pruefe('CSRF-Pruefung vorhanden', strpos($q, 'vc_admin_csrf_pruefen(') !== false);
anmeldung_pruefe('Kein SQL in der Adminseite (Lesen und Schreiben nur ueber web/kern/personen.php)', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\s/', $q) === 0);
anmeldung_pruefe('Anbindung an die Kern-Schnittstelle', strpos($q, "require_once __DIR__ . '/../kern/personen.php';") !== false);

$sicherheit = @file_get_contents(__DIR__ . '/sicherheit_test.php');
anmeldung_pruefe('tests/sicherheit_test.php: admin/personen.php ist in ERLAUBTE_EINSTIEGE', $sicherheit !== false && strpos($sicherheit, "'admin/personen.php'") !== false);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Anmeldungs-Tests fuer Personen bestanden.\n";
