<?php
declare(strict_types=1);

// Anmeldung im Adminbereich, Teilschritt 1 (nur Login).
// Hilfsfunktionen. Diese Datei gibt nichts aus und oeffnet beim Laden keine Datenbankverbindung.

// Direktaufruf dieser Datei ist nicht vorgesehen.
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../kern/admin_passwort.php';

/*
 * Konfigurationsordner pro Umgebung (Entscheidung 18.12.2026). Standard /etc/vc (Test).
 * Gesetzt ueber VC_CONFIG_DIR: nginx fastcgi_param (Produktion) bzw. Umgebungsvariable der Shell (CLI).
 * Der Wert wird nie ausgegeben oder protokolliert. Nicht gesetzt oder leer: Standard. Gesetzt: gilt verbindlich, kein Rueckfall auf den Standard.
 */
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
        // Gesetzt ist gesetzt: nur Schraegstriche ergeben '/', nie den Standard.
        $ohne = rtrim($wert, '/');
        return $ohne === '' ? '/' : $ohne;
    }
}

// Nicht mehr verwendet: der Pfad kommt aus vc_config_dir(). Nur als Kompatibilitaet fuer Verweise, Entfernen nach Pruefung.
const VC_ADMIN_ENV_PFAD = '/etc/vc/admin-db.env';
const VC_ADMIN_FEHLVERSUCHE_MAX = 5;
const VC_ADMIN_SPERRE_SEKUNDEN = 900; // 15 Minuten
const VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES = 1024;
const VC_ADMIN_BENUTZERNAME_MAX_BYTES = 64;
const VC_ADMIN_MELDUNG_FALSCH = 'Benutzername oder Passwort falsch.';
const VC_ADMIN_MELDUNG_GESPERRT = 'Zu viele Fehlversuche. Bitte warte 15 Minuten und versuche es dann erneut.';
const VC_ADMIN_MELDUNG_NICHT_VERFUEGBAR = 'Die Anmeldung ist derzeit nicht verfügbar.';
const VC_ADMIN_MELDUNG_CSRF = 'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es erneut.';

/** Startet die Sitzung mit HttpOnly, Secure und SameSite=Lax. Mehrfacher Aufruf ist harmlos. */
function vc_admin_sitzung_starten(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/** Gibt den angemeldeten Benutzernamen zurueck oder null. */
function vc_admin_angemeldet(): ?string
{
    vc_admin_sitzung_starten();
    $name = $_SESSION['admin_benutzername'] ?? null;
    return (is_string($name) && $name !== '') ? $name : null;
}

/** Leitet weiter und beendet das Skript. */
function vc_admin_weiterleiten(string $ziel): void
{
    header('Location: ' . $ziel);
    exit;
}

/**
 * Liest eine Textangabe aus POST. Gibt null zurueck, wenn sie fehlt, kein Text ist oder zu lang ist.
 */
function vc_admin_post_text(string $schluessel, int $maxBytes): ?string
{
    $wert = $_POST[$schluessel] ?? null;
    if (!is_string($wert) || strlen($wert) > $maxBytes) {
        return null;
    }
    return $wert;
}

/**
 * Liest die Datenbank-Zugangsdaten aus der Datei (Schluessel DB_HOST, DB_NAME, DB_USER, DB_PASS).
 * Gibt null zurueck, wenn die Datei fehlt, nicht lesbar ist oder ein Schluessel fehlt.
 * Der Inhalt wird nie ausgegeben. Fehler landen nur als Zeile im PHP-Fehlerprotokoll (ohne Werte).
 * Ohne Angabe eines Pfades gilt <VC_CONFIG_DIR>/admin-db.env (Standard /etc/vc/admin-db.env).
 *
 * @return array{host:string,name:string,user:string,pass:string}|null
 */
function vc_admin_db_konfig(?string $pfad = null): ?array
{
    if ($pfad === null) {
        $pfad = vc_config_dir() . '/admin-db.env';
    }
    if (!file_exists($pfad)) {
        error_log(vc_admin_protokoll_konfig('Datei fehlt', $pfad));
        return null;
    }
    if (!is_file($pfad) || !is_readable($pfad)) {
        error_log(vc_admin_protokoll_konfig('Datei nicht lesbar', $pfad));
        return null;
    }
    $zeilen = file($pfad, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($zeilen === false) {
        error_log(vc_admin_protokoll_konfig('Datei nicht lesbar', $pfad));
        return null;
    }
    $werte = [];
    foreach ($zeilen as $zeile) {
        $zeile = trim($zeile);
        if ($zeile === '' || $zeile[0] === '#' || !str_contains($zeile, '=')) {
            continue;
        }
        [$schluessel, $wert] = explode('=', $zeile, 2);
        $werte[trim($schluessel)] = vc_admin_wert_bereinigen($wert);
    }
    $fehlend = [];
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $pflicht) {
        if (!isset($werte[$pflicht]) || $werte[$pflicht] === '') {
            $fehlend[] = $pflicht;
        }
    }
    if ($fehlend !== []) {
        error_log(vc_admin_protokoll_konfig('Schluessel fehlt oder leer: ' . implode(', ', $fehlend), $pfad));
        return null;
    }
    return [
        'host' => $werte['DB_HOST'],
        'name' => $werte['DB_NAME'],
        'user' => $werte['DB_USER'],
        'pass' => $werte['DB_PASS'],
    ];
}

/**
 * Entfernt ein umschliessendes Paar einfacher oder doppelter Anfuehrungszeichen. Reine Funktion.
 * Werte ohne Anfuehrungszeichen bleiben unveraendert. Leerzeichen innerhalb des Wertes bleiben erhalten.
 * Nur ein aeusseres Paar wird entfernt, Anfuehrungszeichen im Inneren bleiben.
 */
function vc_admin_wert_bereinigen(string $wert): string
{
    $wert = trim($wert);
    $laenge = strlen($wert);
    if ($laenge >= 2 && ($wert[0] === '"' || $wert[0] === "'") && $wert[$laenge - 1] === $wert[0]) {
        return substr($wert, 1, -1);
    }
    return $wert;
}

/**
 * Formatiert die Protokollzeile bei Konfigurationsfehlern. Reine Funktion, keine Ausgabe.
 * Enthaelt nur Ursache (Schluesselnamen, keine Werte) und den Pfad.
 */
function vc_admin_protokoll_konfig(string $ursache, string $pfad): string
{
    return 'vc-admin: Konfiguration: ' . $ursache . ' (Pfad: ' . $pfad . ')';
}

/**
 * Entfernt geheime Werte aus einem Text und ersetzt Zeilenumbrueche. Reine Funktion.
 *
 * @param list<string> $geheim Werte, die nie im Protokoll stehen duerfen
 */
function vc_admin_meldung_bereinigen(string $meldung, array $geheim): string
{
    foreach ($geheim as $wert) {
        if ($wert !== '') {
            $meldung = str_replace($wert, '[entfernt]', $meldung);
        }
    }
    return str_replace(["\r", "\n"], ' ', $meldung);
}

/**
 * Formatiert die Protokollzeile bei PDO-Fehlern (Verbindung, Abfrage, Tabelle). Reine Funktion, keine Ausgabe.
 * Enthaelt Praefix, Fehlercode und die bereinigte Meldung.
 *
 * @param list<string> $geheim Benutzername der Anmeldung, DB-Benutzer, DB-Passwort, Passworteingabe
 */
function vc_admin_protokoll_db(string $code, string $meldung, array $geheim): string
{
    return 'vc-admin: Datenbank-Fehler: Code ' . $code . ': ' . vc_admin_meldung_bereinigen($meldung, $geheim);
}

/** Stellt die Verbindung her. Wirft PDOException bei Fehler (Aufrufer meldet generisch). */
function vc_admin_db_verbinden(array $konfig): PDO
{
    $dsn = 'mysql:host=' . $konfig['host'] . ';dbname=' . $konfig['name'] . ';charset=utf8mb4';
    return new PDO($dsn, $konfig['user'], $konfig['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Entscheidet die Anmeldung. Nur aktiv = 1 und passendes Passwort ergeben true.
 * Auch bei unbekanntem oder inaktivem Konto wird password_verify ausgefuehrt,
 * damit die Antwortzeit kein Konto verraet.
 *
 * @param array<string,mixed>|null $zeile Zeile aus kern_admin_benutzer oder null
 */
function vc_admin_anmeldung_erlaubt(?array $zeile, string $passwort): bool
{
    static $dummyHash = null;
    if ($zeile === null) {
        $dummyHash ??= password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        password_verify($passwort, $dummyHash);
        return false;
    }
    $aktiv = ((int) ($zeile['aktiv'] ?? 0)) === 1;
    $hash = (string) ($zeile['passwort_hash'] ?? '');
    $passt = $hash !== '' && password_verify($passwort, $hash);
    return $aktiv && $passt;
}

/**
 * Traegt einen Versuch in kern_admin_anmeldeversuche ein (erfolgreich 0 oder 1).
 * Gilt fuer bekannte und unbekannte Benutzernamen gleich.
 */
function vc_admin_versuch_eintragen(PDO $pdo, string $name, bool $erfolgreich, int $jetzt): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO kern_admin_anmeldeversuche (benutzername, erfolgreich, zeitpunkt) VALUES (?, ?, ?)'
    );
    $stmt->execute([$name, $erfolgreich ? 1 : 0, date('Y-m-d H:i:s', $jetzt)]);
}

/**
 * Sperrentscheidung nach der Ratenbremse (je Benutzername). Reine Funktion, Zeit als Unix-Sekunden.
 *
 * Gesperrt, wenn die letzten VC_ADMIN_FEHLVERSUCHE_MAX Fehlversuche nach dem letzten Erfolg
 * innerhalb von VC_ADMIN_SPERRE_SEKUNDEN liegen. Die Sperre endet genau VC_ADMIN_SPERRE_SEKUNDEN
 * nach dem juengsten dieser Fehlversuche. Abgewiesene Versuche werden nicht gespeichert
 * und verlaengern die Sperre daher nie.
 *
 * @param list<array{erfolgreich:bool,zeit:int}> $verlauf Versuche, aelteste zuerst
 */
function vc_admin_sperre_aus_verlauf(array $verlauf, int $jetzt): bool
{
    $fehlzeiten = [];
    for ($i = count($verlauf) - 1; $i >= 0; $i--) {
        if ($verlauf[$i]['erfolgreich']) {
            break;
        }
        $fehlzeiten[] = $verlauf[$i]['zeit'];
    }
    return vc_admin_sperre_aktiv($fehlzeiten, $jetzt);
}

/**
 * Kern der Sperrlogik auf den Fehlzeiten nach dem letzten Erfolg. Reine Funktion.
 *
 * @param list<int> $fehlzeiten Zeitpunkte der Fehlversuche nach dem letzten Erfolg (beliebige Reihenfolge)
 */
function vc_admin_sperre_aktiv(array $fehlzeiten, int $jetzt): bool
{
    sort($fehlzeiten, SORT_NUMERIC);
    $anzahl = count($fehlzeiten);
    if ($anzahl < VC_ADMIN_FEHLVERSUCHE_MAX) {
        return false;
    }
    $ausloeser = $fehlzeiten[$anzahl - 1];
    $erster = $fehlzeiten[$anzahl - VC_ADMIN_FEHLVERSUCHE_MAX];
    if ($ausloeser - $erster > VC_ADMIN_SPERRE_SEKUNDEN) {
        return false;
    }
    return $jetzt < $ausloeser + VC_ADMIN_SPERRE_SEKUNDEN;
}

/**
 * Wertet die Versuchszeilen aus. Reine Funktion, keine Datenbank.
 * Erwartet die Zeilen so, wie die Abfrage sie liefert (neueste zuerst), und gibt sie aelteste zuerst zurueck.
 * Ein nicht lesbarer Zeitstempel wirft PDOException. Im Anmeldeablauf (login.php) wird das wie jeder andere
 * Datenbankfehler behandelt: Meldung "nicht verfuegbar", keine Sperre, Protokoll ohne Zeitstempel-Inhalt.
 *
 * @param list<array<string,mixed>> $zeilen
 * @return list<array{erfolgreich:bool,zeit:int}>
 * @throws PDOException bei unlesbarem Zeitstempel
 */
function vc_admin_verlauf_aus_zeilen(array $zeilen): array
{
    $verlauf = [];
    foreach (array_reverse($zeilen) as $zeile) {
        $zeit = strtotime((string) ($zeile['zeitpunkt'] ?? ''));
        if ($zeit === false) {
            throw new PDOException('Zeitstempel in den Anmeldeversuchen ist nicht lesbar.');
        }
        $verlauf[] = ['erfolgreich' => ((int) ($zeile['erfolgreich'] ?? 0)) === 1, 'zeit' => $zeit];
    }
    return $verlauf;
}

/**
 * Liest die fuenf juengsten Versuche des Benutzernamens und wertet sie aus. Nur SELECT.
 * Ein Erfolg unter diesen fuenf beendet die Zaehlung, daher reichen fuenf Zeilen.
 * Wirft PDOException, wenn ein Zeitstempel nicht lesbar ist (siehe vc_admin_verlauf_aus_zeilen).
 */
function vc_admin_sperre_pruefen(PDO $pdo, string $name, int $jetzt): bool
{
    $stmt = $pdo->prepare(
        'SELECT erfolgreich, zeitpunkt FROM kern_admin_anmeldeversuche WHERE benutzername = ? ORDER BY id DESC LIMIT 5'
    );
    $stmt->execute([$name]);
    $zeilen = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return vc_admin_sperre_aus_verlauf(vc_admin_verlauf_aus_zeilen($zeilen), $jetzt);
}

/** Gilt fuer die Abmeldung: nur POST mit gueltigem CSRF-Token. */
function vc_admin_logout_erlaubt(string $methode, ?string $gesendet, ?string $erwartet): bool
{
    return $methode === 'POST' && vc_admin_csrf_pruefen($gesendet, $erwartet);
}

/** Erzeugt bei Bedarf einen CSRF-Token in der Sitzung und gibt ihn zurueck. */
function vc_admin_csrf_token(): string
{
    vc_admin_sitzung_starten();
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Prueft den gesendeten Token gegen den Sitzungs-Token (zeitkonstanter Vergleich). */
function vc_admin_csrf_pruefen(?string $gesendet, ?string $erwartet): bool
{
    if ($gesendet === null || $erwartet === null || $gesendet === '' || $erwartet === '') {
        return false;
    }
    return hash_equals($erwartet, $gesendet);
}
