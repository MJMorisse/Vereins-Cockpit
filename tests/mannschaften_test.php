<?php
declare(strict_types=1);

/*
 * Tests Mannschaften (M2-03b), ohne Datenbank.
 * Nur erfundene Beispieldaten. Pruefbar ohne Datenbank: Namensregeln, Schnittstellenvertrag,
 * Fehlerfaelle vor dem ersten Datenbankzugriff, Transaktionsreihenfolge (Quelltext) und Verweis statt Kopie.
 * Nur mit Datenbank pruefbar: tests/db/personen_mannschaften_db_test.php.
 */
require_once __DIR__ . '/../web/kern/mannschaften.php';

$fehlgeschlagen = 0;

function mannschaften_pruefe(string $name, bool $ok): void
{
    global $fehlgeschlagen;
    if ($ok) {
        echo 'ok: ' . $name . "\n";
        return;
    }
    $fehlgeschlagen++;
    echo 'FEHLER: ' . $name . "\n";
}

// --- Namensregeln (reine Logik) ---
mannschaften_pruefe('gueltiger Name ohne Fehler', kern_mannschaften_pruefen_name('Testmannschaft Alpha')['fehler'] === []);
mannschaften_pruefe('Name wird getrimmt', kern_mannschaften_pruefen_name('  Testmannschaft Alpha  ')['wert'] === 'Testmannschaft Alpha');
mannschaften_pruefe('leerer Name wird abgelehnt', kern_mannschaften_pruefen_name('   ')['fehler'] !== []);
mannschaften_pruefe('Name mit 100 Zeichen ist gueltig', kern_mannschaften_pruefen_name(str_repeat('a', 100))['fehler'] === []);
mannschaften_pruefe('Name mit 101 Zeichen wird abgelehnt', kern_mannschaften_pruefen_name(str_repeat('a', 101))['fehler'] !== []);
mannschaften_pruefe('spitze Klammern werden abgelehnt', kern_mannschaften_pruefen_name('<b>Alpha</b>')['fehler'] !== []);
mannschaften_pruefe('Steuerzeichen werden abgelehnt', kern_mannschaften_pruefen_name("Alpha\x07")['fehler'] !== []);
mannschaften_pruefe('Namensschluessel ignoriert Schreibweise und Rand-Leerzeichen', kern_mannschaften_namensschluessel(' TESTMANNSCHAFT alpha ') === kern_mannschaften_namensschluessel('testmannschaft ALPHA'));
mannschaften_pruefe('verschiedene Namen ergeben verschiedene Schluessel', kern_mannschaften_namensschluessel('Alpha') !== kern_mannschaften_namensschluessel('Beta'));

// --- Fehlerfaelle vor dem ersten Datenbankzugriff (kein Verbindungsaufbau) ---
mannschaften_pruefe('Anlegen ohne Benutzer wird abgelehnt', kern_mannschaften_anlegen('Testmannschaft Alpha', '')['ok'] === false);
mannschaften_pruefe('Anlegen mit ungueltigem Namen wird abgelehnt', kern_mannschaften_anlegen('', 'Testkonto')['ok'] === false);
mannschaften_pruefe('Umbenennen ohne Benutzer wird abgelehnt', kern_mannschaften_umbenennen(1, 'Neu', '')['ok'] === false);
mannschaften_pruefe('Umbenennen mit ungueltigem Namen wird abgelehnt', kern_mannschaften_umbenennen(1, '<x>', 'Testkonto')['ok'] === false);
mannschaften_pruefe('Umbenennen ohne gueltige ID wird abgelehnt', kern_mannschaften_umbenennen(0, 'Neu', 'Testkonto')['ok'] === false);
mannschaften_pruefe('Aktiv setzen ohne gueltige ID wird abgelehnt', kern_mannschaften_aktiv_setzen(0, false, 'Testkonto')['ok'] === false);
mannschaften_pruefe('Zuordnen ohne Benutzer wird abgelehnt', kern_mannschaften_zuordnen(1, 1, '')['ok'] === false);
mannschaften_pruefe('Zuordnen ohne gueltige Person wird abgelehnt', kern_mannschaften_zuordnen(1, 0, 'Testkonto')['ok'] === false);
mannschaften_pruefe('Entfernen ohne Benutzer wird abgelehnt', kern_mannschaften_entfernen(1, 1, '')['ok'] === false);

// --- Schnittstellenvertrag ---
foreach ([
    'kern_mannschaften_liste', 'kern_mannschaften_lesen', 'kern_mannschaften_anlegen', 'kern_mannschaften_umbenennen',
    'kern_mannschaften_aktiv_setzen', 'kern_mannschaften_personen', 'kern_mannschaften_von_person',
    'kern_mannschaften_zuordnen', 'kern_mannschaften_entfernen',
] as $funktion) {
    mannschaften_pruefe('Schnittstelle vorhanden: ' . $funktion, function_exists($funktion));
}

// --- Migration 0009: Tabellen, Schluessel, Verweise ---
$migration = (string) file_get_contents(__DIR__ . '/../db/migrations/0009_mannschaften.sql');
mannschaften_pruefe('Migration 0009 legt kern_mannschaften an', strpos($migration, 'CREATE TABLE kern_mannschaften (') !== false);
mannschaften_pruefe('Migration 0009 legt kern_mannschaften_personen an', strpos($migration, 'CREATE TABLE kern_mannschaften_personen (') !== false);
mannschaften_pruefe('Namen sind eindeutig (UNIQUE auf Namensschluessel)', strpos($migration, 'UNIQUE KEY uq_kern_mannschaften_name (namensschluessel)') !== false);
mannschaften_pruefe('Zuordnung ist eindeutig (Primaerschluessel Mannschaft und Person)', strpos($migration, 'PRIMARY KEY (mannschaft_id, person_id)') !== false);
mannschaften_pruefe('Zuordnung verweist auf kern_personen (Verweis, keine Kopie)', strpos($migration, 'REFERENCES kern_personen (id)') !== false);
mannschaften_pruefe('Zuordnungstabelle hat keine Namens- oder Kontaktspalten', preg_match('/CREATE TABLE kern_mannschaften_personen \((.*?)\)\s*ENGINE/s', $migration, $m) === 1
    && preg_match('/\b(vorname|nachname|email|telefon)\b/i', $m[1]) === 0);
mannschaften_pruefe('Migration enthaelt keine DROP-, DELETE- oder TRUNCATE-Anweisung', preg_match('/\b(DROP|DELETE|TRUNCATE)\b/i', $migration) === 0);
mannschaften_pruefe('Migration nennt Eigentuemer Kern', strpos($migration, '-- Eigentuemer: Kern') === 0);

// --- Transaktionsreihenfolge (Quelltext) ---
$quelle = (string) file_get_contents(__DIR__ . '/../web/kern/mannschaften.php');
$reihenfolge = static function (string $text, array $marken): bool {
    $pos = 0;
    foreach ($marken as $m) {
        $p = strpos($text, $m, $pos);
        if ($p === false) {
            return false;
        }
        $pos = $p + strlen($m);
    }
    return true;
};
mannschaften_pruefe('Zuordnen: Sperre, Pruefung der Person, Zuordnung und Protokoll in einer Transaktion', $reihenfolge($quelle, [
    'function kern_mannschaften_zuordnen(', 'beginTransaction()', 'FOR UPDATE', 'FOR UPDATE', 'INSERT INTO kern_mannschaften_personen', 'kern_personen_mannschaft_protokollieren($pdo,', 'commit()',
]));
mannschaften_pruefe('Entfernen: Zuordnung und Protokoll in einer Transaktion', $reihenfolge($quelle, [
    'function kern_mannschaften_entfernen(', 'beginTransaction()', 'DELETE FROM kern_mannschaften_personen', 'kern_personen_mannschaft_protokollieren($pdo,', 'commit()',
]));
mannschaften_pruefe('Ausgetretene Personen werden nicht zugeordnet (Quelltext)', strpos($quelle, "'ausgetreten'") !== false && strpos($quelle, 'KERN_MANNSCHAFTEN_MELDUNG_PERSON') !== false);
mannschaften_pruefe('Personenprotokoll erhaelt Zuordnungen unter Feld mannschaft', substr_count($quelle, "'mannschaft'") >= 2);
mannschaften_pruefe('Doppelte Zuordnung wird als Meldung abgefangen (SQLSTATE 23000)', strpos($quelle, "'23000'") !== false && strpos($quelle, 'KERN_MANNSCHAFTEN_MELDUNG_DOPPELT') !== false);

// --- Adminseite: nur Kern-Schnittstelle, kein SQL ---
$admin = (string) file_get_contents(__DIR__ . '/../web/admin/mannschaften.php');
mannschaften_pruefe('Adminseite Mannschaften enthaelt kein SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b\s+(FROM|INTO|SET|\*|kern_|[a-z_]+\s+FROM)/i', $admin) === 0);
mannschaften_pruefe('Adminseite Mannschaften nutzt web/kern/mannschaften.php', strpos($admin, "require_once __DIR__ . '/../kern/mannschaften.php'") !== false);
mannschaften_pruefe('Adminseite Mannschaften prueft CSRF', strpos($admin, 'vc_admin_csrf_pruefen') !== false);
mannschaften_pruefe('Adminseite Mannschaften verlangt Anmeldung', strpos($admin, 'vc_admin_angemeldet') !== false);

// --- Personenseite zeigt Zuordnung als Verweis, kopiert keine Daten ---
$personenAdmin = (string) file_get_contents(__DIR__ . '/../web/admin/personen.php');
mannschaften_pruefe('Personenseite zeigt Mannschaften der Person', strpos($personenAdmin, 'kern_mannschaften_von_person($id)') !== false);
mannschaften_pruefe('Personenseite enthaelt kein SQL zu Mannschaften', strpos($personenAdmin, 'kern_mannschaften_personen') === false && strpos($personenAdmin, 'kern_mannschaften_personen') === false);

// --- Oeffentlicher Lesepfad (M4-05, Entscheidung E-28) ---
final class VcTestErgebnis
{
    public function __construct(private array $zeilen) {}
    public function fetchAll(): array
    {
        return $this->zeilen;
    }
}

final class VcTestVerbindung
{
    public array $abfragen = [];
    public function __construct(private array $zeilen) {}
    public function query(string $sql): VcTestErgebnis
    {
        $this->abfragen[] = $sql;
        return new VcTestErgebnis($this->zeilen);
    }
}

mannschaften_pruefe('oeffentliche Liste ist vorhanden', function_exists('kern_mannschaften_liste_oeffentlich'));
$oeffQuelle = (string) file_get_contents(__DIR__ . '/../web/kern/mannschaften.php');
$oeffPos = strpos($oeffQuelle, 'function kern_mannschaften_liste_oeffentlich(');
$oeffKoerper = $oeffPos === false ? '' : substr($oeffQuelle, $oeffPos);
mannschaften_pruefe('oeffentlich: SQL nur auf kern_mannschaften, nur aktive, sortiert nach Name', strpos($oeffKoerper, 'SELECT name, aktiv FROM kern_mannschaften WHERE aktiv = 1 ORDER BY name, id') !== false);
mannschaften_pruefe('oeffentlich: liest ueber vc_web (web-db.env)', strpos($oeffKoerper, "kern_inhalte_pdo('web-db.env'") !== false);
mannschaften_pruefe('oeffentlich: keine Zuordnung, keine Personen-, Kontakt- oder Trainingsdaten im Lesepfad', preg_match('/kern_mannschaften_personen|kern_personen|vorname|nachname|email|telefon|trainings/i', $oeffKoerper) === 0);

$oeffZeilen = new VcTestVerbindung([['name' => 'Alpha', 'aktiv' => '1'], ['name' => 'Beta', 'aktiv' => 1]]);
$oeffListe = kern_mannschaften_liste_oeffentlich(static fn (string $datei): VcTestVerbindung => $oeffZeilen);
mannschaften_pruefe('oeffentlich: Liste nur mit Name und Aktiv-Flag', $oeffListe === [['name' => 'Alpha', 'aktiv' => true], ['name' => 'Beta', 'aktiv' => true]]);
mannschaften_pruefe('oeffentlich: genau eine Abfrage', count($oeffZeilen->abfragen) === 1);
mannschaften_pruefe('oeffentlich: leere Liste bleibt leer', kern_mannschaften_liste_oeffentlich(static fn (string $datei): VcTestVerbindung => new VcTestVerbindung([])) === []);
mannschaften_pruefe('oeffentlich: Lesefehler liefert null', kern_mannschaften_liste_oeffentlich(static function (string $datei): VcTestVerbindung {
    throw new RuntimeException('Test-Lesefehler');
}) === null);

if ($fehlgeschlagen > 0) {
    echo 'Fehlgeschlagen: ' . $fehlgeschlagen . "\n";
    exit(1);
}
echo "Alle Mannschafts-Tests bestanden.\n";
