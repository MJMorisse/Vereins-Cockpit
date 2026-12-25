<?php
declare(strict_types=1);

/*
 * Tests Status ausgetreten mit Austrittsdatum (M2-03.3), ohne Datenbank.
 * Entscheidung 25.12.2026 (Variante C): Austrittsdatum bleibt bei jedem Status erhalten; die Regel vom 23.12.2026 ist zurueckgenommen.
 * Grundlage: docs/KONZEPT.md Abschnitt 9, Eintrag 21.12.2026 (Variante C) und Abschnitt 5.4 (Protokoll).
 * Nur erfundene Beispieldaten. Pruefbar ohne Datenbank: reine Logik und Quelltext.
 * Nur mit Datenbank pruefbar (offen, siehe Pull Request): Schreibweg mit Transaktion, Erhalt des Datensatzes
 * in der Datenbank und Migration 0014 auf vc_staging (tests/db/personen_db_test.php, Fall Austritt).
 */
require_once __DIR__ . '/../web/kern/personen.php';

$fehlgeschlagen = 0;

function austritt_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

$basis = [
    'vorname' => 'Testperson',
    'nachname' => 'Omega',
    'email' => 'omega@example.test',
    'telefon' => '',
    'mitgliedsstatus' => 'aktiv',
    'austrittsdatum' => '',
];

// --- Feld und Status ---
austritt_pruefe('Austrittsdatum ist ein Personenfeld', in_array('austrittsdatum', KERN_PERSONEN_FELDER, true));
austritt_pruefe('Status ausgetreten ist ein Mitgliedsstatus-Wert', in_array('ausgetreten', KERN_PERSONEN_STATUS, true));
austritt_pruefe('ist_ausgetreten: ausgetreten ja, aktiv nein', kern_personen_ist_ausgetreten('ausgetreten') === true && kern_personen_ist_ausgetreten('aktiv') === false);
austritt_pruefe('passiv und ruhend gelten nicht als ausgetreten', kern_personen_ist_ausgetreten('passiv') === false && kern_personen_ist_ausgetreten('ruhend') === false);

// --- Pflicht und Format ---
$ohneDatum = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '']));
austritt_pruefe('ausgetreten ohne Austrittsdatum wird abgelehnt', $ohneDatum['fehler'] !== []);

$mitDatum = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2026-12-31']));
austritt_pruefe('ausgetreten mit gueltigem Austrittsdatum ist ohne Fehler', $mitDatum['fehler'] === []);
austritt_pruefe('Austrittsdatum bleibt bei Status ausgetreten erhalten', $mitDatum['werte']['austrittsdatum'] === '2026-12-31');

austritt_pruefe('Austrittsdatum im Format TT.MM.JJJJ wird abgelehnt', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '31.12.2026']))['fehler'] !== []);
austritt_pruefe('nicht vorhandenes Datum (30. Februar) wird abgelehnt', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2026-02-30']))['fehler'] !== []);
austritt_pruefe('Austrittsdatum mit Buchstaben wird abgelehnt', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2026-12-3a']))['fehler'] !== []);
austritt_pruefe('Schaltjahr 29. Februar 2028 ist gueltig', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2028-02-29']))['fehler'] === []);

// --- Austrittsdatum bei anderem Status: geleert, ohne Fehler ---
$aktivMitDatum = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'aktiv', 'austrittsdatum' => '2026-12-31']));
austritt_pruefe('Status aktiv: Austrittsdatum bleibt erhalten, kein Fehler', $aktivMitDatum['fehler'] === [] && $aktivMitDatum['werte']['austrittsdatum'] === '2026-12-31');
$ruhendMitDatum = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ruhend', 'austrittsdatum' => '2026-12-31']));
austritt_pruefe('Status ruhend: Austrittsdatum bleibt erhalten, kein Fehler', $ruhendMitDatum['fehler'] === [] && $ruhendMitDatum['werte']['austrittsdatum'] === '2026-12-31');
austritt_pruefe('Status passiv ohne Datum: kein Fehler', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'passiv', 'austrittsdatum' => '']))['fehler'] === []);
austritt_pruefe('Status aktiv mit ungueltigem Datum wird abgelehnt', kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'aktiv', 'austrittsdatum' => '2026-13-01']))['fehler'] !== []);

// --- Anzeige ---
austritt_pruefe('Datumsanzeige TT.MM.JJJJ', kern_personen_datum_anzeige('2026-12-31') === '31.12.2026');
austritt_pruefe('Datumsanzeige leer bei fehlendem Datum', kern_personen_datum_anzeige(null) === '');
austritt_pruefe('Datumsanzeige leer bei ungueltigem Datum', kern_personen_datum_anzeige('2026-13-01') === '');

// --- Protokoll je geaendertem Feld (Konzept 5.4) ---
$vorher = array_merge($basis, ['austrittsdatum' => '']);
$austritt = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2026-12-31']))['werte'];
$aend = kern_personen_aenderungen($vorher, $austritt);
austritt_pruefe('Austritt: je Feld eine Protokollzeile (Status und Datum)', array_column($aend, 'feld') === ['mitgliedsstatus', 'austrittsdatum']);
austritt_pruefe('Austritt: Protokollwerte alt und neu richtig', $aend[0]['alter_wert'] === 'aktiv' && $aend[0]['neuer_wert'] === 'ausgetreten' && $aend[1]['alter_wert'] === null && $aend[1]['neuer_wert'] === '2026-12-31');

$zurueck = kern_personen_pruefen(array_merge($basis, ['mitgliedsstatus' => 'aktiv', 'austrittsdatum' => '2026-12-31']))['werte'];
$wiederEintritt = kern_personen_aenderungen(array_merge($basis, ['mitgliedsstatus' => 'ausgetreten', 'austrittsdatum' => '2026-12-31']), $zurueck);
austritt_pruefe('Status zurueck auf aktiv: nur der Status wird protokolliert, Austrittsdatum bleibt unveraendert', count($wiederEintritt) === 1 && $wiederEintritt[0]['feld'] === 'mitgliedsstatus' && $wiederEintritt[0]['neuer_wert'] === 'aktiv' && $zurueck['austrittsdatum'] === '2026-12-31');

austritt_pruefe('Gleiches Austrittsdatum ist keine Aenderung', kern_personen_aenderungen(['austrittsdatum' => '2026-12-31'], ['austrittsdatum' => '2026-12-31']) === []);

// --- Stand-Pruefung (Konzept 5.5) fuer das Austrittsdatum ---
austritt_pruefe('Stand-Pruefung erkennt abweichendes Austrittsdatum', kern_personen_konflikt(['austrittsdatum' => '2026-12-31'], ['austrittsdatum' => null], ['austrittsdatum']) === ['austrittsdatum']);
austritt_pruefe('Stand-Pruefung ohne Abweichung: kein Konflikt', kern_personen_konflikt(['austrittsdatum' => null], ['austrittsdatum' => ''], ['austrittsdatum']) === []);

// --- Schreibweg, Erhalt und Schnittstelle (Quelltext) ---
$quelle = (string) file_get_contents(__DIR__ . '/../web/kern/personen.php');
$adminSeite = (string) file_get_contents(__DIR__ . '/../web/admin/personen.php');
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0014_personen_austritt.sql');
$rechte = (string) file_get_contents(__DIR__ . '/../deploy/rechte/2026-12-23_personen_austritt.sql');

austritt_pruefe('Migration 0014 legt Spalte austrittsdatum als DATE NULL an', strpos($migration, 'ALTER TABLE kern_personen ADD COLUMN austrittsdatum DATE NULL') !== false);
austritt_pruefe('Migration 0014 enthaelt kein DROP, DELETE oder TRUNCATE', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) !== 1);
austritt_pruefe('Kern: Personen werden nie geloescht (kein DELETE FROM)', preg_match('/DELETE\s+FROM/i', $quelle) !== 1);
austritt_pruefe('Kern: Lesen, Liste und Stand-Pruefung holen das Austrittsdatum', strpos($quelle, 'SELECT id, vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen WHERE id = ?') !== false && strpos($quelle, 'SELECT id, vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen ORDER BY') !== false && strpos($quelle, 'SELECT vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen WHERE id = ? FOR UPDATE') !== false);
austritt_pruefe('Kern: Anlegen schreibt das Austrittsdatum mit', strpos($quelle, 'mitgliedsstatus, austrittsdatum, dublettenschluessel') !== false);
austritt_pruefe('Adminseite: Datumsfeld austrittsdatum vorhanden', strpos($adminSeite, 'name="austrittsdatum" type="date"') !== false);
austritt_pruefe('Adminseite: schreibt nur ueber die Kern-Funktion mit CSRF', strpos($adminSeite, 'kern_personen_speichern(') !== false && strpos($adminSeite, 'kern_personen_anlegen(') !== false && strpos($adminSeite, 'vc_admin_csrf_pruefen(') !== false);
austritt_pruefe('Adminseite: Liste zeigt Austrittsdatum bei ausgetreten', strpos($adminSeite, 'personen_status_anzeige($zeile)') !== false);
austritt_pruefe('Rechte-Datei enthaelt keine ausfuehrbaren GRANT- oder REVOKE-Zeilen', preg_match('/^(GRANT|REVOKE)\s/mi', $rechte) !== 1);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Tests Status ausgetreten bestanden.\n";
