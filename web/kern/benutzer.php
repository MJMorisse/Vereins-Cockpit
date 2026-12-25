<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4).
 * Benutzerverwaltung des Adminbereichs (M2-02): Konten anlegen, Passwort setzen, aktivieren, deaktivieren.
 * Tabellen: kern_admin_benutzer (db/migrations/0003_admin_benutzer.sql), kern_admin_benutzer_protokoll (db/migrations/0006_admin_benutzer_protokoll.sql).
 * Lesen und Schreiben: vc_admin ueber admin-db.env. Der Adminbereich schreibt nur ueber diese Datei.
 * Hash-Weg wie bei der Anmeldung: kern_admin_passwort_hash() aus admin_passwort.php.
 * Keine Passwoerter und keine Hashes im Protokoll oder in Rueckgaben. Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/admin_passwort.php';

/* Konfigurationsordner pro Umgebung (VC_CONFIG_DIR, Standard /etc/vc). Gleiche Regel wie in anmeldung_lib.php. */
if (!function_exists('vc_config_dir')) {
    function vc_config_dir(): string
    {
        $wert = array_key_exists('VC_CONFIG_DIR', $_SERVER) ? $_SERVER['VC_CONFIG_DIR'] : getenv('VC_CONFIG_DIR');
        if (!is_string($wert)) {
            return '/etc/vc';
        }
        $wert = trim($wert);
        if ($wert === '') {
            return '/etc/vc';
        }
        $ohne = rtrim($wert, '/');
        return $ohne === '' ? '/' : $ohne;
    }
}

const KERN_BENUTZER_AKTIONEN = ['angelegt', 'passwort_gesetzt', 'deaktiviert', 'aktiviert'];
const KERN_BENUTZER_LISTE_SQL = 'SELECT id, benutzername, aktiv, angelegt_am FROM kern_admin_benutzer ORDER BY benutzername';
const KERN_BENUTZER_SPERRE_SQL = 'SELECT id, benutzername, aktiv FROM kern_admin_benutzer FOR UPDATE';
const KERN_BENUTZER_EINFUEGEN_SQL = 'INSERT INTO kern_admin_benutzer (benutzername, passwort_hash, aktiv) VALUES (?, ?, 1)';
const KERN_BENUTZER_PASSWORT_SQL = 'UPDATE kern_admin_benutzer SET passwort_hash = ? WHERE id = ?';
const KERN_BENUTZER_AKTIV_SQL = 'UPDATE kern_admin_benutzer SET aktiv = ? WHERE id = ?';
const KERN_BENUTZER_PROTOKOLL_SQL = 'INSERT INTO kern_admin_benutzer_protokoll (zeitpunkt, handelnder, aktion, zielkonto, alter_wert, neuer_wert) VALUES (NOW(), ?, ?, ?, ?, ?)';
const KERN_BENUTZER_MELDUNG_PASSWORT_UNGLEICH = 'Die Passwörter stimmen nicht überein.';

/*
 * Zugang zur Benutzerverwaltung (Rechteverhalten a und b): nur mit angemeldetem Konto.
 * $angemeldet ist der Benutzername aus der Sitzung oder null.
 */
function kern_benutzer_zugang_erlaubt(?string $angemeldet): bool
{
    return $angemeldet !== null && trim($angemeldet) !== '';
}

/* Verbindung ueber vc_admin. $verbindung ist nur in Tests gesetzt (Attrappe statt Datenbank). */
function kern_benutzer_pdo(?callable $verbindung): object
{
    if ($verbindung !== null) {
        return $verbindung('admin-db.env');
    }
    $cfg = @parse_ini_file(vc_config_dir() . '/admin-db.env');
    if ($cfg === false) {
        throw new RuntimeException('Konfigurationsdatei nicht lesbar: admin-db.env');
    }
    $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost') . ';dbname=' . ($cfg['DB_NAME'] ?? '') . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/* Reine Logik: Pruefung fuer Anlegen (Benutzername, Passwort, Wiederholung). @return string[] */
function kern_benutzer_anlegen_pruefen(string $name, string $passwort, string $wiederholung): array
{
    $fehler = kern_admin_benutzername_pruefen($name);
    $fehler = array_merge($fehler, kern_admin_passwort_pruefen($passwort));
    if ($passwort !== $wiederholung) {
        $fehler[] = KERN_BENUTZER_MELDUNG_PASSWORT_UNGLEICH;
    }
    return $fehler;
}

/* @param array<int, array{id:int,benutzername:string,aktiv:bool}> $konten @return array{id:int,benutzername:string,aktiv:bool}|null */
function kern_benutzer_konto_finden(array $konten, int $id): ?array
{
    foreach ($konten as $konto) {
        if ($konto['id'] === $id) {
            return $konto;
        }
    }
    return null;
}

/*
 * Reine Regel fuers Deaktivieren (Rechteverhalten c und d).
 * $konten: Liste aller Konten als ['id' => int, 'benutzername' => string, 'aktiv' => bool].
 * Rueckgabe: Fehlermeldung oder null (erlaubt).
 */
function kern_benutzer_deaktivieren_fehler(array $konten, int $zielId, string $handelnder): ?string
{
    $ziel = kern_benutzer_konto_finden($konten, $zielId);
    if ($ziel === null) {
        return 'Das Konto existiert nicht.';
    }
    if ($ziel['benutzername'] === kern_admin_benutzername_normalisieren($handelnder)) {
        return 'Das eigene Konto kann nicht deaktiviert werden.';
    }
    $aktive = 0;
    foreach ($konten as $konto) {
        if ($konto['aktiv']) {
            $aktive++;
        }
    }
    if ($ziel['aktiv'] && $aktive <= 1) {
        return 'Das letzte aktive Konto kann nicht deaktiviert werden.';
    }
    return null;
}

function kern_benutzer_fehler(string $meldung): array
{
    return ['ok' => false, 'fehler' => [$meldung], 'meldung' => ''];
}

/* Handelnder als normalisierter Benutzername, oder null, wenn leer. */
function kern_benutzer_handelnder(string $handelnder): ?string
{
    $normal = kern_admin_benutzername_normalisieren($handelnder);
    return $normal === '' ? null : $normal;
}

/*
 * Liest alle Konten mit Zeilensperre (FOR UPDATE). Muss innerhalb einer Transaktion laufen.
 * Rueckgabe: Liste ['id' => int, 'benutzername' => string, 'aktiv' => bool].
 */
function kern_benutzer_konten_sperren(object $pdo): array
{
    $stmt = $pdo->prepare(KERN_BENUTZER_SPERRE_SQL);
    $stmt->execute([]);
    $konten = [];
    foreach ($stmt->fetchAll() as $zeile) {
        $konten[] = [
            'id' => (int) $zeile['id'],
            'benutzername' => (string) $zeile['benutzername'],
            'aktiv' => (int) $zeile['aktiv'] === 1,
        ];
    }
    return $konten;
}

/* Schreibt eine Protokollzeile. Enthaelt nie ein Passwort und nie einen Hash. */
function kern_benutzer_protokollieren(object $pdo, string $handelnder, string $zielkonto, string $aktion, ?string $alt, ?string $neu): void
{
    if (!in_array($aktion, KERN_BENUTZER_AKTIONEN, true)) {
        throw new InvalidArgumentException('Unbekannte Protokollaktion.');
    }
    $stmt = $pdo->prepare(KERN_BENUTZER_PROTOKOLL_SQL);
    $stmt->execute([$handelnder, $aktion, $zielkonto, $alt, $neu]);
}

/*
 * Liste aller Konten fuer die Anzeige (ohne Hash). Rueckgabe null bei Lesefehler, [] bei leerem Bestand.
 * $verbindung: nur fuer Tests.
 */
function kern_benutzer_liste(?callable $verbindung = null): ?array
{
    try {
        $pdo = kern_benutzer_pdo($verbindung);
        $ergebnis = [];
        foreach ($pdo->query(KERN_BENUTZER_LISTE_SQL)->fetchAll() as $zeile) {
            $ergebnis[] = [
                'id' => (int) $zeile['id'],
                'benutzername' => (string) $zeile['benutzername'],
                'aktiv' => (int) $zeile['aktiv'] === 1,
                'angelegt_am' => (string) $zeile['angelegt_am'],
            ];
        }
        return $ergebnis;
    } catch (Throwable $e) {
        error_log('VC Kern Benutzer Lesefehler: ' . get_class($e));
        return null;
    }
}

/*
 * Legt ein Konto an (aktiv). Rueckgabe: ['ok' => bool, 'fehler' => [...], 'meldung' => string].
 * Doppelter Name wird unter Zeilensperre geprueft, bevor eingefuegt wird.
 */
function kern_benutzer_anlegen(string $name, string $passwort, string $wiederholung, string $handelnder, ?callable $verbindung = null): array
{
    $handelnder = kern_benutzer_handelnder($handelnder) ?? '';
    if ($handelnder === '') {
        return kern_benutzer_fehler('Die Anmeldung fehlt: Das Konto wurde nicht angelegt.');
    }
    $fehler = kern_benutzer_anlegen_pruefen($name, $passwort, $wiederholung);
    if ($fehler !== []) {
        return ['ok' => false, 'fehler' => $fehler, 'meldung' => ''];
    }
    $name = kern_admin_benutzername_normalisieren($name);
    try {
        $hash = kern_admin_passwort_hash($passwort);
        $pdo = kern_benutzer_pdo($verbindung);
        $pdo->beginTransaction();
        foreach (kern_benutzer_konten_sperren($pdo) as $konto) {
            if ($konto['benutzername'] === $name) {
                $pdo->rollBack();
                return kern_benutzer_fehler('Der Benutzername ist bereits vergeben.');
            }
        }
        $stmt = $pdo->prepare(KERN_BENUTZER_EINFUEGEN_SQL);
        $stmt->execute([$name, $hash]);
        kern_benutzer_protokollieren($pdo, $handelnder, $name, 'angelegt', null, 'aktiv');
        $pdo->commit();
        return ['ok' => true, 'fehler' => [], 'meldung' => 'Das Konto ' . $name . ' wurde angelegt.'];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Benutzer Schreibfehler: ' . get_class($e));
        return kern_benutzer_fehler('Das Konto konnte nicht angelegt werden.');
    }
}

/* Setzt ein neues Passwort fuer ein bestehendes Konto. Protokoll ohne Werte. */
function kern_benutzer_passwort_setzen(int $id, string $passwort, string $wiederholung, string $handelnder, ?callable $verbindung = null): array
{
    $handelnder = kern_benutzer_handelnder($handelnder) ?? '';
    if ($handelnder === '') {
        return kern_benutzer_fehler('Die Anmeldung fehlt: Das Passwort wurde nicht gesetzt.');
    }
    $fehler = kern_admin_passwort_pruefen($passwort);
    if ($passwort !== $wiederholung) {
        $fehler[] = KERN_BENUTZER_MELDUNG_PASSWORT_UNGLEICH;
    }
    if ($fehler !== []) {
        return ['ok' => false, 'fehler' => $fehler, 'meldung' => ''];
    }
    try {
        $hash = kern_admin_passwort_hash($passwort);
        $pdo = kern_benutzer_pdo($verbindung);
        $pdo->beginTransaction();
        $ziel = kern_benutzer_konto_finden(kern_benutzer_konten_sperren($pdo), $id);
        if ($ziel === null) {
            $pdo->rollBack();
            return kern_benutzer_fehler('Das Konto existiert nicht.');
        }
        $stmt = $pdo->prepare(KERN_BENUTZER_PASSWORT_SQL);
        $stmt->execute([$hash, $id]);
        kern_benutzer_protokollieren($pdo, $handelnder, $ziel['benutzername'], 'passwort_gesetzt', null, null);
        $pdo->commit();
        return ['ok' => true, 'fehler' => [], 'meldung' => 'Das Passwort für ' . $ziel['benutzername'] . ' wurde gesetzt.'];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Benutzer Schreibfehler: ' . get_class($e));
        return kern_benutzer_fehler('Das Passwort konnte nicht gesetzt werden.');
    }
}

/*
 * Aktiviert oder deaktiviert ein Konto. Deaktivieren wird unter Zeilensperre gegen die Regeln geprueft
 * (eigenes Konto, letztes aktives Konto). Nichts wird geschrieben, wenn eine Regel greift.
 */
function kern_benutzer_aktiv_setzen(int $id, bool $aktiv, string $handelnder, ?callable $verbindung = null): array
{
    $handelnder = kern_benutzer_handelnder($handelnder) ?? '';
    if ($handelnder === '') {
        return kern_benutzer_fehler('Die Anmeldung fehlt: Der Status wurde nicht geändert.');
    }
    try {
        $pdo = kern_benutzer_pdo($verbindung);
        $pdo->beginTransaction();
        $konten = kern_benutzer_konten_sperren($pdo);
        $ziel = kern_benutzer_konto_finden($konten, $id);
        if ($ziel === null) {
            $pdo->rollBack();
            return kern_benutzer_fehler('Das Konto existiert nicht.');
        }
        if ($ziel['aktiv'] === $aktiv) {
            $pdo->rollBack();
            return ['ok' => true, 'fehler' => [], 'meldung' => 'Das Konto ' . $ziel['benutzername'] . ' war bereits so eingestellt. Nichts wurde geändert.'];
        }
        if (!$aktiv) {
            $grund = kern_benutzer_deaktivieren_fehler($konten, $id, $handelnder);
            if ($grund !== null) {
                $pdo->rollBack();
                return kern_benutzer_fehler($grund);
            }
        }
        $stmt = $pdo->prepare(KERN_BENUTZER_AKTIV_SQL);
        $stmt->execute([$aktiv ? 1 : 0, $id]);
        kern_benutzer_protokollieren(
            $pdo,
            $handelnder,
            $ziel['benutzername'],
            $aktiv ? 'aktiviert' : 'deaktiviert',
            $aktiv ? 'inaktiv' : 'aktiv',
            $aktiv ? 'aktiv' : 'inaktiv'
        );
        $pdo->commit();
        return [
            'ok' => true,
            'fehler' => [],
            'meldung' => 'Das Konto ' . $ziel['benutzername'] . ($aktiv ? ' wurde aktiviert.' : ' wurde deaktiviert.'),
        ];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Benutzer Schreibfehler: ' . get_class($e));
        return kern_benutzer_fehler('Der Status konnte nicht geändert werden.');
    }
}
