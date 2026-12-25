<?php
declare(strict_types=1);

// Tests M2-02: Benutzerverwaltung (web/kern/benutzer.php und Zugang der Adminseite web/admin/benutzer.php).
// Ausfuehrung: php tests/benutzer_test.php
// Keine Datenbank: alle Verbindungen sind Attrappen (Parameter $verbindung). Rechteverhalten a bis d ohne Rollenspalte.

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/kern/benutzer.php';
require_once __DIR__ . '/../web/kern/konto_aktiv.php';

const TEST_PW = 'Sicheres-Passwort-123';
const TEST_PW2 = 'Anderes-Passwort-456';

/* Attrappe fuer die Datenbank: haelt den Stand im Speicher und zaehlt Schreibzugriffe. */
final class TestDb
{
    /** @var array<int, array<string, mixed>> */
    public array $konten = [];
    /** @var list<array<int, mixed>> */
    public array $protokoll = [];
    public int $schreibzugriffe = 0;
    public bool $verbindungFehler = false;
    public int $naechsteId = 1;
    private bool $tx = false;

    /** @param list<array<string, mixed>> $konten */
    public function __construct(array $konten = [])
    {
        foreach ($konten as $konto) {
            $konto['angelegt_am'] = '2026-12-20 10:00:00';
            $this->konten[(int) $konto['id']] = $konto;
            $this->naechsteId = max($this->naechsteId, (int) $konto['id'] + 1);
        }
    }

    public function prepare(string $sql): TestAnweisung
    {
        if ($this->verbindungFehler) {
            throw new RuntimeException('Verbindung abgelehnt');
        }
        return new TestAnweisung($this, $sql);
    }

    public function query(string $sql): TestAnweisung
    {
        return $this->prepare($sql);
    }

    public function beginTransaction(): bool
    {
        $this->tx = true;
        return true;
    }

    public function commit(): bool
    {
        $this->tx = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->tx = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->tx;
    }
}

/* Attrappe fuer eine Anweisung. Erkennt nur die SQL-Texte aus web/kern/benutzer.php. */
final class TestAnweisung
{
    /** @var array<int, mixed> */
    private array $params = [];

    public function __construct(private TestDb $db, private string $sql)
    {
    }

    public function execute(array $params = []): bool
    {
        $this->params = $params;
        if ($this->sql === KERN_BENUTZER_EINFUEGEN_SQL) {
            $id = $this->db->naechsteId++;
            $this->db->konten[$id] = ['id' => $id, 'benutzername' => $params[0], 'passwort_hash' => $params[1], 'aktiv' => 1, 'angelegt_am' => '2026-12-20 11:00:00'];
            $this->db->schreibzugriffe++;
        } elseif ($this->sql === KERN_BENUTZER_PASSWORT_SQL) {
            $this->db->konten[(int) $params[1]]['passwort_hash'] = $params[0];
            $this->db->schreibzugriffe++;
        } elseif ($this->sql === KERN_BENUTZER_AKTIV_SQL) {
            $this->db->konten[(int) $params[1]]['aktiv'] = (int) $params[0];
            $this->db->schreibzugriffe++;
        } elseif ($this->sql === KERN_BENUTZER_PROTOKOLL_SQL) {
            $this->db->protokoll[] = $params;
            $this->db->schreibzugriffe++;
        }
        return true;
    }

    /** Einzelzeile fuer die Sitzungspruefung (aktiv oder nicht vorhanden). */
    public function fetch(): array|false
    {
        if ($this->sql === KERN_KONTO_AKTIV_SQL) {
            foreach ($this->db->konten as $konto) {
                if ($konto['benutzername'] === $this->params[0]) {
                    return ['aktiv' => $konto['aktiv']];
                }
            }
        }
        return false;
    }

    public function fetchAll(): array
    {
        if ($this->sql === KERN_BENUTZER_SPERRE_SQL) {
            return array_values($this->db->konten);
        }
        if ($this->sql === KERN_BENUTZER_LISTE_SQL) {
            // Wie die echte Abfrage: nur id, benutzername, aktiv, angelegt_am (kein Hash).
            $zeilen = [];
            foreach ($this->db->konten as $k) {
                $zeilen[] = ['id' => $k['id'], 'benutzername' => $k['benutzername'], 'aktiv' => $k['aktiv'], 'angelegt_am' => $k['angelegt_am']];
            }
            return $zeilen;
        }
        return [];
    }
}

function db_mit(array $konten): TestDb
{
    return new TestDb($konten);
}

function vb(TestDb $db): callable
{
    return static fn (string $datei): object => $db;
}

/* Prueft, ob ein Protokoll einen Klartext oder einen Hash enthaelt. */
function enthaelt_geheimes(array $protokoll, array $geheim): bool
{
    foreach ($protokoll as $zeile) {
        foreach ($zeile as $wert) {
            if (!is_string($wert)) {
                continue;
            }
            if (in_array($wert, $geheim, true) || str_starts_with($wert, '$2y$')) {
                return true;
            }
        }
    }
    return false;
}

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

$hash = password_hash(TEST_PW, PASSWORD_DEFAULT);
$zweiAktiv = [
    ['id' => 1, 'benutzername' => 'anna', 'passwort_hash' => $hash, 'aktiv' => 1],
    ['id' => 2, 'benutzername' => 'ben', 'passwort_hash' => $hash, 'aktiv' => 1],
];
$annaAktivBenInaktiv = [
    ['id' => 1, 'benutzername' => 'anna', 'passwort_hash' => $hash, 'aktiv' => 1],
    ['id' => 2, 'benutzername' => 'ben', 'passwort_hash' => $hash, 'aktiv' => 0],
];

// --- Rechteverhalten a und b (Zugang) ---
pruefe('(a) ohne Anmeldung (null) kein Zugang', !kern_benutzer_zugang_erlaubt(null));
pruefe('(a) leere Anmeldung kein Zugang', !kern_benutzer_zugang_erlaubt('   '));
pruefe('(b) angemeldetes Konto hat Zugang', kern_benutzer_zugang_erlaubt('anna'));

$seite = (string) file_get_contents(__DIR__ . '/../web/admin/benutzer.php');
$gate = strpos($seite, 'kern_benutzer_zugang_erlaubt($benutzer)');
$doctype = strpos($seite, '<!DOCTYPE');
$liste = strpos($seite, 'kern_benutzer_liste()');
pruefe('(a) Adminseite prueft Zugang vor jeder Ausgabe', $gate !== false && $doctype !== false && $gate < $doctype);
pruefe('(a) Adminseite leitet ohne Anmeldung zur Anmeldung weiter', str_contains($seite, "vc_admin_weiterleiten('login.php')"));
pruefe('(b) Liste wird erst nach dem Zugang geladen', $liste !== false && $gate !== false && $gate < $liste);
pruefe('Adminseite enthaelt kein SQL (Schreiben nur ueber die Kern-Schnittstelle)', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/i', $seite) !== 1);

// --- Rechteverhalten c: letztes aktives Konto ---
$regelC = kern_benutzer_deaktivieren_fehler([
    ['id' => 1, 'benutzername' => 'anna', 'aktiv' => true],
    ['id' => 2, 'benutzername' => 'ben', 'aktiv' => false],
], 1, 'extern');
pruefe('(c) Regel: letztes aktives Konto nicht deaktivierbar', $regelC !== null && str_contains($regelC, 'letzte'));

$dbC = db_mit($annaAktivBenInaktiv);
$rC = kern_benutzer_aktiv_setzen(1, false, 'extern', vb($dbC));
pruefe('(c) Schreiben: letztes aktives Konto wird abgelehnt', $rC['ok'] === false && str_contains($rC['fehler'][0], 'letzte'));
pruefe('(c) Schreiben: nichts geaendert und nichts protokolliert', $dbC->schreibzugriffe === 0 && $dbC->konten[1]['aktiv'] === 1 && $dbC->protokoll === []);

// --- Rechteverhalten d: eigenes Konto ---
$dbD = db_mit($zweiAktiv);
$rD = kern_benutzer_aktiv_setzen(1, false, 'anna', vb($dbD));
pruefe('(d) eigenes Konto nicht deaktivierbar', $rD['ok'] === false && str_contains($rD['fehler'][0], 'eigene'));
$rD2 = kern_benutzer_aktiv_setzen(1, false, ' Anna ', vb($dbD));
pruefe('(d) Schreibweise (Gross, Leerzeichen) aendert nichts an der Regel', $rD2['ok'] === false);
pruefe('(d) nichts geaendert', $dbD->schreibzugriffe === 0 && $dbD->konten[1]['aktiv'] === 1);

// --- Deaktivieren, Aktivieren und Protokoll ---
$dbE = db_mit($zweiAktiv);
$rE = kern_benutzer_aktiv_setzen(2, false, 'anna', vb($dbE));
pruefe('Deaktivieren eines anderen Kontos ist erlaubt', $rE['ok'] === true && $dbE->konten[2]['aktiv'] === 0);
pruefe('Deaktivieren: Protokollzeile mit alt/neu aktiv/inaktiv', count($dbE->protokoll) === 1
    && $dbE->protokoll[0][0] === 'anna' && $dbE->protokoll[0][1] === 'deaktiviert' && $dbE->protokoll[0][2] === 'ben'
    && $dbE->protokoll[0][3] === 'aktiv' && $dbE->protokoll[0][4] === 'inaktiv');
$schreibVorher = $dbE->schreibzugriffe;
$rE2 = kern_benutzer_aktiv_setzen(2, false, 'anna', vb($dbE));
pruefe('Deaktivieren eines bereits inaktiven Kontos: keine Aenderung', $rE2['ok'] === true && $dbE->schreibzugriffe === $schreibVorher);
$rE3 = kern_benutzer_aktiv_setzen(2, true, 'anna', vb($dbE));
pruefe('Aktivieren erlaubt und protokolliert', $rE3['ok'] === true && $dbE->konten[2]['aktiv'] === 1
    && count($dbE->protokoll) === 2 && $dbE->protokoll[1][1] === 'aktiviert' && $dbE->protokoll[1][3] === 'inaktiv' && $dbE->protokoll[1][4] === 'aktiv');
$rE4 = kern_benutzer_aktiv_setzen(99, false, 'anna', vb($dbE));
pruefe('Unbekanntes Konto wird abgelehnt', $rE4['ok'] === false);

// --- Anlegen ---
$dbF = db_mit($zweiAktiv);
$rF = kern_benutzer_anlegen('Clara.Neu', TEST_PW, TEST_PW, 'anna', vb($dbF));
$neu = $dbF->konten[3] ?? null;
pruefe('Anlegen gelingt', $rF['ok'] === true && $neu !== null);
pruefe('Anlegen: Benutzername klein geschrieben', $neu !== null && $neu['benutzername'] === 'clara.neu');
pruefe('Anlegen: nur Hash gespeichert, kein Klartext', $neu !== null && $neu['passwort_hash'] !== TEST_PW && password_verify(TEST_PW, $neu['passwort_hash']));
pruefe('Anlegen: Protokoll mit Aktion angelegt, ohne Passwort und Hash', count($dbF->protokoll) === 1
    && $dbF->protokoll[0][1] === 'angelegt' && $dbF->protokoll[0][2] === 'clara.neu' && $dbF->protokoll[0][3] === null && $dbF->protokoll[0][4] === 'aktiv'
    && !enthaelt_geheimes($dbF->protokoll, [TEST_PW, (string) ($neu['passwort_hash'] ?? '')]));

$dbG = db_mit($zweiAktiv);
$rG = kern_benutzer_anlegen('ANNA', TEST_PW, TEST_PW, 'anna', vb($dbG));
pruefe('Anlegen: doppelter Name wird abgelehnt', $rG['ok'] === false && str_contains($rG['fehler'][0], 'vergeben') && $dbG->schreibzugriffe === 0);

$rH = kern_benutzer_anlegen('dora', 'kurz', 'kurz', 'anna', vb(db_mit($zweiAktiv)));
pruefe('Anlegen: zu kurzes Passwort wird abgelehnt', $rH['ok'] === false);

$rI = kern_benutzer_anlegen('dora', TEST_PW, TEST_PW2, 'anna', vb(db_mit($zweiAktiv)));
pruefe('Anlegen: abweichende Wiederholung wird abgelehnt', $rI['ok'] === false && str_contains($rI['fehler'][0], 'stimmen nicht'));

$rJ = kern_benutzer_anlegen('Anna Mueller', TEST_PW, TEST_PW, 'anna', vb(db_mit($zweiAktiv)));
pruefe('Anlegen: ungueltiger Benutzername wird abgelehnt', $rJ['ok'] === false);

$rK = kern_benutzer_anlegen('dora', TEST_PW, TEST_PW, '', vb(db_mit($zweiAktiv)));
pruefe('Anlegen ohne Anmeldung wird abgelehnt', $rK['ok'] === false);

$langesPasswort = str_repeat('ä', 40); // 40 Zeichen, 80 Bytes
$rL = kern_benutzer_anlegen('dora', $langesPasswort, $langesPasswort, 'anna', vb(db_mit($zweiAktiv)));
pruefe('Anlegen: Passwort ueber 72 Bytes wird abgelehnt, nicht gekuerzt', $rL['ok'] === false);

// --- Passwort setzen ---
$dbM = db_mit($zweiAktiv);
$rM = kern_benutzer_passwort_setzen(2, TEST_PW2, TEST_PW2, 'anna', vb($dbM));
pruefe('Passwort setzen gelingt', $rM['ok'] === true);
pruefe('Passwort setzen: neuer Hash passt zum neuen Passwort', password_verify(TEST_PW2, (string) $dbM->konten[2]['passwort_hash']));
pruefe('Passwort setzen: Protokoll ohne Werte', count($dbM->protokoll) === 1
    && $dbM->protokoll[0][1] === 'passwort_gesetzt' && $dbM->protokoll[0][3] === null && $dbM->protokoll[0][4] === null);
pruefe('Passwort setzen: Protokoll ohne Passwort und Hash', !enthaelt_geheimes($dbM->protokoll, [TEST_PW2, TEST_PW, (string) $dbM->konten[2]['passwort_hash']]));

$rN = kern_benutzer_passwort_setzen(99, TEST_PW2, TEST_PW2, 'anna', vb(db_mit($zweiAktiv)));
pruefe('Passwort setzen: unbekanntes Konto wird abgelehnt', $rN['ok'] === false);

$dbO = db_mit($zweiAktiv);
$rO = kern_benutzer_passwort_setzen(2, TEST_PW2, TEST_PW, 'anna', vb($dbO));
pruefe('Passwort setzen: abweichende Wiederholung wird abgelehnt ohne Schreiben', $rO['ok'] === false && $dbO->schreibzugriffe === 0);

// --- Liste ---
$dbP = db_mit($zweiAktiv);
$liste = kern_benutzer_liste(vb($dbP));
pruefe('Liste: alle Konten', is_array($liste) && count($liste) === 2);
pruefe('Liste: ohne Passwort-Hash', is_array($liste) && !array_key_exists('passwort_hash', $liste[0]));
pruefe('Liste: aktiv als bool', is_array($liste) && $liste[0]['aktiv'] === true);
$dbQ = db_mit([]);
pruefe('Liste: leerer Bestand ist [] (nicht null)', kern_benutzer_liste(vb($dbQ)) === []);
$dbR = db_mit($zweiAktiv);
$dbR->verbindungFehler = true;
pruefe('Liste: Lesefehler liefert null', kern_benutzer_liste(vb($dbR)) === null);

// --- Sitzungsende: Pruefung bei jeder Anfrage (kern_admin_konto_aktiv, web/kern/konto_aktiv.php) ---
// true = Sitzung bleibt, false = Sitzung endet und Zugriff wird abgewiesen, null = Lesefehler, kein Zugriff.
pruefe('Sitzung: aktives Konto bleibt angemeldet (true)', kern_admin_konto_aktiv('anna', vb(db_mit($annaAktivBenInaktiv))) === true);
pruefe('Sitzung: deaktiviertes Konto endet (false)', kern_admin_konto_aktiv('ben', vb(db_mit($annaAktivBenInaktiv))) === false);
pruefe('Sitzung: Konto nicht in der Datenbank endet (false)', kern_admin_konto_aktiv('niemand', vb(db_mit($annaAktivBenInaktiv))) === false);
$dbSitzungFehler = db_mit($zweiAktiv);
$dbSitzungFehler->verbindungFehler = true;
pruefe('Sitzung: Lesefehler liefert null, keine stille Erlaubnis', kern_admin_konto_aktiv('anna', vb($dbSitzungFehler)) === null);
pruefe('Sitzung: null fuehrt zu abgewiesenem Zugang', !kern_benutzer_zugang_erlaubt(null));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
