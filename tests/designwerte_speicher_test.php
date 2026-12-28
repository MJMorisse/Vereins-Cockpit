<?php
declare(strict_types=1);

// Tests Designwerte (M3-02), ohne Datenbank. Ausfuehrung: php tests/designwerte_speicher_test.php
// Geprueft werden: reine Logik aus web/kern/gestaltung/DesignSpeicher.php, Eingabepruefung von speichere()
// (ohne Datenbankzugriff) und statische Eigenschaften von Migration 0016, Rechte-Datei und Adminseite.
// Die Pruefung mit echter Datenbank steht in tests/db/designwerte_db_test.php.

require_once __DIR__ . '/../web/kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../web/kern/gestaltung/DesignSpeicher.php';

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

/** Liest eine Datei relativ zum Repository. Fehlt sie, ist der Rueckgabewert ''. */
function lese(string $pfad): string
{
    $voll = dirname(__DIR__) . '/' . $pfad;
    return is_file($voll) ? (string) file_get_contents($voll) : '';
}

$standard = DesignWerte::STANDARD;

// 1. Schluesselliste entspricht den Standardwerten.
pruefe('schluessel() liefert genau die zwoelf Schluessel', DesignSpeicher::schluessel() === array_keys($standard) && count($standard) === 12);

// 2. Ohne Aenderung keine Liste.
pruefe('Gleiche Werte ergeben keine Aenderung', DesignSpeicher::aenderungen($standard, $standard) === []);

// 3. Eine Aenderung wird mit altem und neuem Wert gemeldet.
$neu = $standard;
$neu['farbe_primaer'] = '#123456';
$aend = DesignSpeicher::aenderungen($standard, $neu);
pruefe(
    'Ein geaendertes Feld wird mit altem und neuem Wert gemeldet',
    count($aend) === 1 && $aend[0]['schluessel'] === 'farbe_primaer'
        && $aend[0]['alter_wert'] === '#1f4e79' && $aend[0]['neuer_wert'] === '#123456'
);

// 4. Konflikt: Datenbankwert weicht vom gesehenen Wert ab, und das Feld wurde geaendert.
$db = $standard;
$db['farbe_akzent'] = '#abcdef';
pruefe('Abweichung in geaendertem Feld ist ein Konflikt', DesignSpeicher::konflikte($db, $standard, ['farbe_akzent']) === ['farbe_akzent']);

// 5. Kein Konflikt: Abweichung in einem Feld, das der Benutzer nicht geaendert hat.
pruefe('Abweichung in ungeaendertem Feld ist kein Konflikt', DesignSpeicher::konflikte($db, $standard, ['farbe_primaer']) === []);

// 6. Teilkonflikt: nur das betroffene Feld wird gemeldet.
$teil = DesignSpeicher::konflikte($db, $standard, ['farbe_primaer', 'farbe_akzent']);
pruefe('Teilkonflikt meldet nur das betroffene Feld', $teil === ['farbe_akzent']);

// 7. Auswirkung: ein Text je Bereich, in der Reihenfolge der Aenderungen.
$aw = DesignSpeicher::auswirkungen(['farbe_primaer', 'farbe_text', 'schrift_ueberschrift', 'logo_position']);
$bereiche = array_map(static fn (string $t): string => explode(':', $t)[0], $aw);
pruefe('Auswirkung nennt jeden Bereich einmal', $bereiche === ['Farben', 'Schriften', 'Logo-Ausrichtung']);

// 8. Auswirkung: Abstaende und keine Aenderung.
$aw = DesignSpeicher::auswirkungen(['abstand']);
pruefe('Abstand erzeugt den Bereich Abstaende', count($aw) === 1 && str_starts_with($aw[0], 'Abstände:'));
pruefe('Keine Aenderung, keine Auswirkung', DesignSpeicher::auswirkungen([]) === []);

// 9. Auswirkungstext nennt keine internen Pfade oder Ticketnummern.
$alleTexte = implode(' ', DesignSpeicher::auswirkungen(['farbe_primaer', 'schrift_fliesstext', 'logo_position', 'abstand']));
pruefe('Auswirkungstext nennt keine Dateipfade und keine M3-Nummer', !str_contains($alleTexte, '.php') && !str_contains($alleTexte, 'M3-'));

// 10. Jede erlaubte Auswahl wird von der Pruefung angenommen.
$alleAuswahl = true;
foreach (array_keys(DesignWerte::SCHRIFTEN) as $s) {
    $alleAuswahl = $alleAuswahl && DesignWerte::pruefe(['schrift_ueberschrift' => $s, 'schrift_fliesstext' => $s])['fehler'] === [];
}
foreach (array_keys(DesignWerte::LOGO_POSITIONEN) as $s) {
    $alleAuswahl = $alleAuswahl && DesignWerte::pruefe(['logo_position' => $s])['fehler'] === [];
}
foreach (array_keys(DesignWerte::ABSTAENDE) as $s) {
    $alleAuswahl = $alleAuswahl && DesignWerte::pruefe(['abstand' => $s])['fehler'] === [];
}
pruefe('Alle Auswahlwerte der Seite sind in der Pruefung zulaessig', $alleAuswahl);

// 11. Konfliktmeldung im festen Wortlaut.
pruefe('Konfliktmeldung hat den festen Wortlaut', DesignSpeicher::KONFLIKT_MELDUNG === 'Der Zustand wurde inzwischen geändert, bitte Seite neu laden.');

// Eingabepruefung in speichere(): alle Faelle vor dem Datenbankzugriff. Ohne Konstruktor, damit keine Verbindung noetig ist.
$speicher = (new ReflectionClass(DesignSpeicher::class))->newInstanceWithoutConstructor();

// 12. Ungueltige Verein-ID.
$e = $speicher->speichere(0, $standard, $standard, 'Test');
pruefe('Verein-ID 0 wird abgelehnt, nichts geschrieben', $e['ok'] === false && $e['konflikt'] === false && $e['fehler'] !== []);

// 13. Leerer oder zu langer Benutzername.
$e = $speicher->speichere(1, $standard, $standard, '   ');
pruefe('Leerer Benutzername wird abgelehnt', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::BENUTZER_MELDUNG]);
$e = $speicher->speichere(1, $standard, $standard, str_repeat('a', 129));
pruefe('Zu langer Benutzername wird abgelehnt', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::BENUTZER_MELDUNG]);

// 14. Fehlendes Feld in der Eingabe.
$unvollstaendig = $standard;
unset($unvollstaendig['abstand']);
$e = $speicher->speichere(1, $unvollstaendig, $standard, 'Test');
pruefe('Fehlendes Feld in der Eingabe wird abgelehnt', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::EINGABE_MELDUNG]);

// 15. Fehlendes Feld im gesehenen Stand.
$e = $speicher->speichere(1, $standard, $unvollstaendig, 'Test');
pruefe('Fehlender gesehener Stand wird abgelehnt', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::STAND_MELDUNG]);

// 16. Ungueltiger Wert in der Eingabe (Farbe): keine Speicherung, Fehlermeldung.
$ungueltig = $standard;
$ungueltig['farbe_primaer'] = 'red';
$e = $speicher->speichere(1, $ungueltig, $standard, 'Test');
pruefe('Ungueltige Farbe wird abgelehnt, nichts geschrieben', $e['ok'] === false && $e['konflikt'] === false && $e['fehler'] !== []);

// 17. Ungueltiger gesehener Stand.
$e = $speicher->speichere(1, $standard, $ungueltig, 'Test');
pruefe('Ungueltiger gesehener Stand wird abgelehnt', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::STAND_MELDUNG]);

// 18. Keine Aenderung: Erfolg ohne Schreibvorgang (kehrt vor der Transaktion zurueck).
$e = $speicher->speichere(1, $standard, $standard, 'Test');
pruefe('Keine Aenderung ist Erfolg ohne Aenderungsliste', $e['ok'] === true && $e['geaendert'] === [] && $e['fehler'] === []);

// 19. Altwert systemsans in der Datenbank wird beim Lesen des Stands wie arial behandelt (E-22, Korrektur PR #130).
$lesen = new ReflectionMethod(DesignSpeicher::class, 'vollstaendig');
$dbAlt = $lesen->invoke(null, [
    ['schluessel' => 'schrift_ueberschrift', 'wert' => 'systemsans'],
    ['schluessel' => 'schrift_fliesstext', 'wert' => 'systemsans'],
]);
pruefe('Altwert systemsans wird beim Lesen des Stands auf arial abgebildet', $dbAlt['schrift_ueberschrift'] === 'arial' && $dbAlt['schrift_fliesstext'] === 'arial');

// 20. Gespeicherter Altwert fuehrt bei einer Schriftaenderung nicht zum Konflikt (Formular zeigt arial).
$gesehenArial = $standard;
pruefe('Gespeicherter Altwert systemsans ist bei Schriftaenderung kein Konflikt', DesignSpeicher::konflikte($dbAlt, $gesehenArial, ['schrift_fliesstext']) === []);

// 21. Unveraendertes Formular mit gespeichertem Altwert: Erfolg ohne Konflikt.
$e = $speicher->speichere(1, $gesehenArial, $gesehenArial, 'Test');
pruefe('Unveraendertes Formular mit Altwert fuehrt nicht zum Konflikt', $e['ok'] === true && $e['konflikt'] === false && $e['fehler'] === []);

// Statische Pruefungen: Migration 0016.
$migration = lese('db/migrations/0016_design_werte.sql');
pruefe('Migration 0016 existiert', $migration !== '');
pruefe('Migration 0016 enthaelt keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) === 0);
pruefe('Migration 0016 hat den Primaerschluessel (verein_id, schluessel)', preg_match('/PRIMARY\s+KEY\s*\(\s*verein_id\s*,\s*schluessel\s*\)/i', $migration) === 1);
pruefe('Migration 0016 legt das Protokoll an', preg_match('/CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?kern_design_werte_protokoll/i', $migration) === 1);

// Statische Pruefungen: Rechte-Datei. Nur aktive Zeilen (nicht auskommentiert) zaehlen.
$rechte = lese('deploy/rechte/2026-12-25_gestaltung.sql');
$aktiv = array_values(array_filter(
    preg_split('/\R/', $rechte) ?: [],
    static fn (string $z): bool => preg_match('/^\s*GRANT\s/i', $z) === 1
));
$aktivText = implode(PHP_EOL, $aktiv);
pruefe('Rechte-Datei existiert', $rechte !== '');
pruefe('Rechte-Datei hat keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $rechte) === 0);
pruefe('Rechte-Datei vergibt keine GRANT ALL', preg_match('/GRANT\s+ALL/i', $aktivText) === 0);
pruefe('Rechte-Datei vergibt keine Rechte an vc_anlegen', stripos($aktivText, 'vc_anlegen') === false);
pruefe('Rechte-Datei hat genau drei aktive GRANT-Zeilen', count($aktiv) === 3);
pruefe('Jede aktive GRANT-Zeile gilt fuer vc_staging', count($aktiv) === 3 && count(array_filter($aktiv, static fn (string $z): bool => str_contains($z, 'vc_staging.'))) === 3);
pruefe('vc_app-Zeilen sind auskommentiert', preg_match('/^\s*GRANT[^\n]*vc_app\./mi', $rechte) === 0);

// Statische Pruefungen: Adminseite. Kein SQL, nur Schnittstelle, keine Kontrastwarnung.
$seite = lese('web/admin/designwerte.php');
pruefe('Adminseite existiert', $seite !== '');
pruefe('Adminseite enthaelt kein SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|REPLACE|TRUNCATE)\b/', $seite) === 0 && stripos($seite, 'PDO') === false);
pruefe('Adminseite nutzt die Kern-Schnittstelle', str_contains($seite, 'designwerte_schnittstelle.php'));
pruefe('Adminseite prueft Anmeldung und CSRF', str_contains($seite, 'vc_admin_angemeldet()') && str_contains($seite, 'vc_admin_csrf_pruefen('));
pruefe('Adminseite hat keinen direkten SQL-Zugriff und keine Tabellennamen (Kontrastanzeige und Warnungen sind erlaubt, E-17)', stripos($seite, 'vc_design_werte') === false && stripos($seite, 'kern_design_werte_protokoll') === false && preg_match('/(\bmysqli\b|\bPDO\b|->query\(|->prepare\(|->exec\(|mysql_query)/i', $seite) === 0);

// 22. Altwert systemsans als Eingabe wird abgelehnt, nichts wird geschrieben (E-22, Korrektur PR #130).
$altEingabe = $standard;
$altEingabe['schrift_fliesstext'] = 'systemsans';
$e = $speicher->speichere(1, $altEingabe, $standard, 'Test');
pruefe('systemsans als Eingabe (Fliesstext) wird abgelehnt, nichts geschrieben', $e['ok'] === false && $e['konflikt'] === false && $e['fehler'] !== [] && $e['geaendert'] === []);
$altEingabe['schrift_ueberschrift'] = 'systemsans';
$e = $speicher->speichere(1, $altEingabe, $standard, 'Test');
pruefe('systemsans als Eingabe (Ueberschrift) wird abgelehnt', $e['ok'] === false && $e['fehler'] !== []);

// 23. Altwert systemsans als gesehener Stand wird abgewiesen.
$altGesehen = $standard;
$altGesehen['schrift_fliesstext'] = 'systemsans';
$e = $speicher->speichere(1, $standard, $altGesehen, 'Test');
pruefe('systemsans als gesehener Stand wird abgewiesen', $e['ok'] === false && $e['fehler'] === [DesignSpeicher::STAND_MELDUNG]);

// 24. Schriftpruefung in speichere(): nur Werte aus DesignWerte::SCHRIFTEN.
$schriftFehler = new ReflectionMethod(DesignSpeicher::class, 'schriftFehler');
pruefe('schriftFehler meldet nur systemsans', $schriftFehler->invoke(null, ['schrift_fliesstext' => 'systemsans', 'schrift_ueberschrift' => 'serif']) === ['schrift_fliesstext']);
pruefe('schriftFehler: erlaubte Schriften ergeben keine Meldung', $schriftFehler->invoke(null, ['schrift_fliesstext' => 'serif', 'schrift_ueberschrift' => 'arial']) === []);

// 25. Protokoll (Konzept 5.4): rohe Datenbankwerte bleiben erhalten, fehlende Schluessel = Standard.
$rohWerte = new ReflectionMethod(DesignSpeicher::class, 'rohWerte');
$roh = $rohWerte->invoke(null, [['schluessel' => 'schrift_fliesstext', 'wert' => 'systemsans']]);
pruefe('rohWerte behaelt systemsans fuer das Protokoll', $roh['schrift_fliesstext'] === 'systemsans');
pruefe('rohWerte ergaenzt fehlende Schluessel um Standardwerte', $roh['farbe_primaer'] === '#1f4e79' && count($roh) === 12);

if ($fehlgeschlagen !== []) {
    echo 'FEHLGESCHLAGEN (' . count($fehlgeschlagen) . ' von ' . $anzahl . ')' . PHP_EOL;
    foreach ($fehlgeschlagen as $name) {
        echo '  - ' . $name . PHP_EOL;
    }
    exit(1);
}
echo 'Alle ' . $anzahl . ' Pruefungen bestanden (designwerte_speicher_test).' . PHP_EOL;
