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

const VC_ADMIN_ENV_PFAD = '/etc/vc/admin-db.env';
const VC_ADMIN_FEHLVERSUCHE_MAX = 5;
const VC_ADMIN_SPERRE_SEKUNDEN = 900; // 15 Minuten
const VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES = 1024;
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
 * Der Inhalt wird nie ausgegeben.
 *
 * @return array{host:string,name:string,user:string,pass:string}|null
 */
function vc_admin_db_konfig(string $pfad = VC_ADMIN_ENV_PFAD): ?array
{
    if (!is_file($pfad) || !is_readable($pfad)) {
        return null;
    }
    $zeilen = file($pfad, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($zeilen === false) {
        return null;
    }
    $werte = [];
    foreach ($zeilen as $zeile) {
        $zeile = trim($zeile);
        if ($zeile === '' || $zeile[0] === '#' || !str_contains($zeile, '=')) {
            continue;
        }
        [$schluessel, $wert] = explode('=', $zeile, 2);
        $werte[trim($schluessel)] = trim($wert);
    }
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $pflicht) {
        if (!isset($werte[$pflicht]) || $werte[$pflicht] === '') {
            return null;
        }
    }
    return [
        'host' => $werte['DB_HOST'],
        'name' => $werte['DB_NAME'],
        'user' => $werte['DB_USER'],
        'pass' => $werte['DB_PASS'],
    ];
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
 * Sperre pro Benutzername (in der Sitzung). Form: ['name' => ['anzahl' => int, 'bis' => int]].
 *
 * @param array<string,array{anzahl:int,bis:int}> $versuche
 */
function vc_admin_sperre_aktiv(array $versuche, string $name, int $jetzt): bool
{
    $eintrag = $versuche[$name] ?? null;
    return $eintrag !== null && $eintrag['bis'] > $jetzt;
}

/**
 * Verbucht einen Fehlversuch. Ab dem 5. Fehlversuch gilt eine Sperre von 15 Minuten.
 *
 * @param array<string,array{anzahl:int,bis:int}> $versuche
 * @return array<string,array{anzahl:int,bis:int}>
 */
function vc_admin_fehlversuch_verbuchen(array $versuche, string $name, int $jetzt): array
{
    $eintrag = $versuche[$name] ?? ['anzahl' => 0, 'bis' => 0];
    if ($eintrag['bis'] > 0 && $eintrag['bis'] <= $jetzt) {
        // Sperre abgelaufen: Zaehler neu beginnen.
        $eintrag = ['anzahl' => 0, 'bis' => 0];
    }
    $eintrag['anzahl']++;
    if ($eintrag['anzahl'] >= VC_ADMIN_FEHLVERSUCHE_MAX) {
        $eintrag['bis'] = $jetzt + VC_ADMIN_SPERRE_SEKUNDEN;
    }
    $versuche[$name] = $eintrag;
    return $versuche;
}

/**
 * Entfernt die Zaehlung eines Benutzernamens (nach erfolgreicher Anmeldung).
 *
 * @param array<string,array{anzahl:int,bis:int}> $versuche
 * @return array<string,array{anzahl:int,bis:int}>
 */
function vc_admin_fehlversuche_loeschen(array $versuche, string $name): array
{
    unset($versuche[$name]);
    return $versuche;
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
