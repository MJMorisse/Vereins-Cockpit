<?php
declare(strict_types=1);

// Tests fuer die Protokollanzeige im Adminbereich (M2-03.4): web/admin/protokoll_lib.php, web/admin/protokoll.php und den Link in web/admin/index.php.
// Ausfuehrung: php tests/protokoll_anzeige_test.php
// Keine Datenbank noetig. Getestet werden: Zusammenfuehrung beider Quellen (reine Funktion mit erfundenen Testdaten), Reihenfolge, Begrenzung auf 50,
// Anzeigeschluessel ohne Werte, Quelltext ohne SQL und ohne Formular, Anmeldung vor der Ausgabe, allgemeine Fehlermeldung, Link aus der Startseite.
// NICHT getestet: die echte Abfrage gegen MariaDB und die Rechte (SELECT fuer vc_admin). Das wird auf vc_staging geprueft.
// Testdaten sind frei erfunden; es gibt keine Personendaten.

require_once __DIR__ . '/../web/admin/protokoll_lib.php';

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

$lib = (string) file_get_contents(__DIR__ . '/../web/admin/protokoll_lib.php');
$seite = (string) file_get_contents(__DIR__ . '/../web/admin/protokoll.php');
$index = (string) file_get_contents(__DIR__ . '/../web/admin/index.php');
$schreiben = '/\b(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|DROP|ALTER|CREATE|SELECT)\b/i';

// 1. Grenze.
pruefe('Limit ist 50', VC_PROTOKOLL_LIMIT === 50);

// 2. Zusammenfuehrung (Testdaten mit Werten, die in der Anzeige nicht erscheinen duerfen).
$personen = [
    ['feld' => 'vorname', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 09:00:00', 'alter_wert' => 'GeheimAlt', 'neuer_wert' => 'GeheimNeu'],
    ['feld' => 'mannschaft', 'benutzer' => 'testkonto', 'zeitpunkt' => '2026-12-23 11:00:00', 'alter_wert' => 'GeheimAlt', 'neuer_wert' => 'GeheimNeu'],
];
$trainingszeiten = [
    ['feld' => 'wochentag', 'benutzer' => 'zweitkonto', 'zeitpunkt' => '2026-12-23 10:00:00'],
    ['feld' => 'archiviert_am', 'benutzer' => 'zweitkonto', 'zeitpunkt' => '2026-12-22 08:00:00'],
];
$zeilen = vc_protokoll_zusammenfuehren($personen, $trainingszeiten);
pruefe('Vier Eintraege aus beiden Quellen', count($zeilen) === 4);
pruefe('Neueste zuerst: Personen-Zuordnung 23.12. 11:00 steht oben',
    $zeilen[0]['zeitpunkt'] === '23.12.2026 11:00' && $zeilen[0]['feld'] === 'Zuordnung zu einer Mannschaft');
pruefe('Bereich Personen fuer Personenprotokoll', $zeilen[0]['bereich'] === 'Personen' && $zeilen[2]['bereich'] === 'Personen');
pruefe('Zweiter Eintrag: Trainingszeiten, Feld Wochentag',
    $zeilen[1]['bereich'] === 'Trainingszeiten' && $zeilen[1]['feld'] === 'Wochentag' && $zeilen[1]['benutzer'] === 'zweitkonto');
pruefe('Letzter Eintrag: Archiv, 22.12. 08:00', $zeilen[3]['feld'] === 'Archiv' && $zeilen[3]['zeitpunkt'] === '22.12.2026 08:00');
pruefe('Vorname wird als Feldname Vorname angezeigt', $zeilen[2]['feld'] === 'Vorname' && $zeilen[2]['zeitpunkt'] === '23.12.2026 09:00');
pruefe('Zeile hat nur bereich, feld, zeitpunkt, benutzer', array_keys($zeilen[0]) === ['bereich', 'feld', 'zeitpunkt', 'benutzer']);
pruefe('Keine alten oder neuen Werte in der Ausgabe', !str_contains(json_encode($zeilen), 'Geheim'));
pruefe('Leere Quellen ergeben leere Liste', vc_protokoll_zusammenfuehren([], []) === []);

// 3. Begrenzung auf 50, neueste zuerst.
$viele = [];
for ($i = 0; $i < 60; $i++) {
    $viele[] = ['feld' => 'vorname', 'benutzer' => 'testkonto', 'zeitpunkt' => sprintf('2026-12-23 10:%02d:00', $i)];
}
$begrenzt = vc_protokoll_zusammenfuehren($viele, []);
pruefe('Bei 60 Eintraegen genau 50 Zeilen', count($begrenzt) === 50);
pruefe('Erster Eintrag ist der neueste (10:59)', $begrenzt[0]['zeitpunkt'] === '23.12.2026 10:59');
pruefe('Letzter Eintrag ist der 50. neueste (10:10)', $begrenzt[49]['zeitpunkt'] === '23.12.2026 10:10');

// 4. Quelltext der Bibliothek: nur Lesen ueber Kern-Funktionen, kein SQL, kein eigener Datenbankzugriff.
pruefe('Bibliothek ohne Schreib- und Lese-SQL', preg_match($schreiben, $lib) !== 1);
pruefe('Bibliothek ohne eigenen Datenbankzugriff', !str_contains($lib, 'PDO') && preg_match('/\b(prepare|query|exec)\s*\(/', $lib) !== 1);
pruefe('Bibliothek liest Personenprotokoll ueber Kern-Funktion mit Grenze 50',
    str_contains($lib, 'kern_personen_protokoll_letzte(VC_PROTOKOLL_LIMIT)'));
pruefe('Bibliothek liest Trainingszeitenprotokoll ueber Kern-Funktion mit Grenze 50',
    str_contains($lib, 'kern_trainingszeiten_protokoll_letzte(VC_PROTOKOLL_LIMIT)'));
pruefe('Bibliothek uebernimmt keine Werte (alter_wert, neuer_wert)',
    !str_contains($lib, "'alter_wert'") && !str_contains($lib, "'neuer_wert'"));
pruefe('Lesefehler: eine Quelle null, Ergebnis ok = false',
    str_contains($lib, 'if ($personen === null || $trainingszeiten === null) {')
    && str_contains($lib, "return ['ok' => false, 'eintraege' => []];"));

// 5. Seite: Anmeldung, kein SQL, kein Formular, Ausgabe.
pruefe('Seite ohne Schreib- und Lese-SQL', preg_match($schreiben, $seite) !== 1);
pruefe('Seite ohne eigenen Datenbankzugriff', !str_contains($seite, 'PDO') && preg_match('/\b(prepare|query|exec)\s*\(/', $seite) !== 1);
pruefe('Seite ohne Formular und ohne POST-Verarbeitung', !str_contains($seite, '<form') && !str_contains($seite, 'REQUEST_METHOD'));
pruefe('Seite ruft Anmeldung und Weiterleitung auf',
    str_contains($seite, 'vc_admin_angemeldet()') && str_contains($seite, "vc_admin_weiterleiten('login.php')"));
pruefe('Anmeldung wird vor der Ausgabe geprueft',
    strpos($seite, 'vc_admin_angemeldet()') !== false && strpos($seite, 'vc_admin_angemeldet()') < strpos($seite, '<!DOCTYPE'));
pruefe('Seite liest ueber vc_protokoll_daten()', str_contains($seite, 'vc_protokoll_daten()'));
pruefe('Spalten Bereich, Feld, Zeitpunkt, Benutzer',
    str_contains($seite, '>Bereich<') && str_contains($seite, '>Feld<') && str_contains($seite, '>Zeitpunkt<') && str_contains($seite, '>Benutzer<'));
pruefe('Seite zeigt keine alten oder neuen Werte', preg_match('/alter_wert|neuer_wert|Alter Wert|Neuer Wert/i', $seite) !== 1);
pruefe('Ausgabe ist escaped (htmlspecialchars)', substr_count($seite, 'htmlspecialchars(') >= 5);
pruefe('Allgemeine Fehlermeldung je Lesefehler',
    str_contains($seite, 'VC_PROTOKOLL_MELDUNG_LESEN') && str_contains($lib, 'Das Protokoll kann gerade nicht geladen werden. Bitte später erneut versuchen.'));
pruefe('Keine technischen Details in der Seite (Exception, getMessage)',
    !str_contains($seite, 'getMessage') && !str_contains($seite, 'Exception') && !str_contains($seite, 'error_log'));
pruefe('Leerzustand "Noch keine Änderungen protokolliert."', str_contains($seite, 'Noch keine Änderungen protokolliert.'));

// 6. Link aus der Startseite: genau ein Verweis, sonst keine Aenderung an der Startseite.
pruefe('Startseite verlinkt die Protokollanzeige genau einmal', substr_count($index, 'href="protokoll.php"') === 1);
pruefe('Startseite hat weiterhin genau zwei Formulare', preg_match_all('/<form\b/i', $index) === 2);
pruefe('Startseite ohne Schreib- und Lese-SQL', preg_match($schreiben, $index) !== 1);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
