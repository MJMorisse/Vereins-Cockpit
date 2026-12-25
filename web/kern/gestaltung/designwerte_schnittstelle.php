<?php
declare(strict_types=1);

/*
 * Schnittstelle Designwerte (Kern, Konzept Abschnitt 4 und 5.2; Abschnitt 9, Eintrag vom 25.12.2026, M3-02).
 * Einziger Weg der Adminseite zu den Designwerten. Kein SQL in web/admin/.
 * Zugang: admin-db.env im Konfigurationsordner (vc_config_dir()), wie web/kern/personen.php.
 * Verein: DW_VEREIN_ID. Der Start ist ein Einzelmandant (TSG). Die Zahl ist bis zu einer Mandantentabelle fest
 * (Entscheidung vom 25.12.2026, offen zur Bestaetigung).
 */
require_once __DIR__ . '/../vereinsdaten.php';
require_once __DIR__ . '/DesignSpeicher.php';

const DW_VEREIN_ID = 1;
const DW_MELDUNG_LESEN = 'Die Designwerte können gerade nicht geladen werden. Bitte später erneut versuchen.';

/* Verbindung als vc_admin (Lesen und Schreiben), Zugangsdaten aus admin-db.env. Wirft bei Problemen eine Exception. */
function dw_verbindung(): PDO
{
    $cfg = @parse_ini_file(vc_config_dir() . '/admin-db.env');
    if ($cfg === false) {
        throw new RuntimeException('admin-db.env nicht lesbar.');
    }
    $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost')
         . ';dbname=' . ($cfg['DB_NAME'] ?? '')
         . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/*
 * Aktuelle Werte (fehlende Schluessel = Standard). Rueckgabe null bei Lesefehler.
 * @return array<string, string>|null
 */
function dw_lesen(): ?array
{
    try {
        return (new DesignSpeicher(dw_verbindung()))->lade(DW_VEREIN_ID);
    } catch (Throwable $e) {
        error_log('VC Kern Designwerte Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/*
 * Speichern mit Stand-Schutz und Protokoll. Rueckgabe wie DesignSpeicher::speichere().
 * @return array{ok: bool, konflikt: bool, geaendert: list<string>, fehler: list<string>, warnungen: array<string, string>}
 */
function dw_speichern(array $eingabe, array $gesehen, string $benutzer): array
{
    try {
        $pdo = dw_verbindung();
    } catch (Throwable $e) {
        error_log('VC Kern Designwerte Speichern: Verbindungsfehler (Details nicht protokolliert).');
        return [
            'ok' => false,
            'konflikt' => false,
            'geaendert' => [],
            'fehler' => [DesignSpeicher::SPEICHER_MELDUNG],
            'warnungen' => [],
        ];
    }
    return (new DesignSpeicher($pdo))->speichere(DW_VEREIN_ID, $eingabe, $gesehen, $benutzer);
}
