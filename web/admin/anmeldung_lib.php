<?php
declare(strict_types=1);

// Anmeldung im Adminbereich, Teilschritt 1 (nur Login).
// Hilfsfunktionen. Diese Datei gibt nichts aus und oeffnet beim Laden keine Datenbankverbindung.
// Anmeldeversuche laufen ueber die Kern-Schnittstelle web/kern/anmeldeversuche.php (kein SQL in web/admin/).

// Direktaufruf dieser Datei ist nicht vorgesehen.
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../kern/admin_passwort.php';
require_once __DIR__ . '/../kern/anmeldeversuche.php';
require_once __DIR__ . '/../kern/konto_aktiv.php';
require_once __DIR__ . '/../kern/rechte.php';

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

const VC_ADMIN_FEHLVERSUCHE_MAX = KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX;
const VC_ADMIN_SPERRE_SEKUNDEN = KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN; // 15 Minuten
const VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES = 1024;
const VC_ADMIN_BENUTZERNAME_MAX_BYTES = 64;
const VC_ADMIN_MELDUNG_FALSCH = 'Benutzername oder Passwort falsch.';
const VC_ADMIN_MELDUNG_GESPERRT = 'Zu viele Fehlversuche. Bitte warte 15 Minuten und versuche es dann erneut.';
const VC_ADMIN_MELDUNG_NICHT_VERFUEGBAR = 'Die Anmeldung ist derzeit nicht verfügbar.';
const VC_ADMIN_MELDUNG_CSRF = 'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es erneut.';

/*
 * Rollen im Adminbereich (M2-06, Koordinator-Entscheidung 24.12.2026). Zum Start nur die Rolle admin.
 * Weitere Rollen werden hier eingetragen. Ein Rollenwechsel ist in diesem Schritt nicht gebaut.
 */
const VC_ADMIN_ROLLEN = ['admin'];
const VC_ADMIN_ROLLE_START = 'admin';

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

/*
 * Gibt den angemeldeten Benutzernamen zurueck oder null.
 * Prueft bei jeder Anfrage, ob das Konto noch aktiv ist (Kern: web/kern/konto_aktiv.php), danach die Rolle (M2-06).
 * Ist es deaktiviert oder nicht mehr vorhanden, wird die Sitzung beendet. Bei einem Lesefehler gilt der Zugang als nicht angemeldet.
 */
function vc_admin_angemeldet(): ?string
{
    vc_admin_sitzung_starten();
    $name = $_SESSION['admin_benutzername'] ?? null;
    if (!is_string($name) || $name === '') {
        return null;
    }
    $konto = kern_admin_konto_status($name);
    if ($konto === null) {
        return null;
    }
    if (!$konto['aktiv']) {
        $_SESSION = [];
        session_destroy();
        return null;
    }
    if (!vc_admin_anmeldung_rolle_ok($konto)) {
        // M2-06 (Koordinator-Entscheidung 24.12.2026): Rolle ungueltig. Sitzung beenden, 403 ohne Inhalt.
        $_SESSION = [];
        session_destroy();
        http_response_code(403);
        exit;
    }
    // M2-07 (Koordinator-Entscheidung 24.12.2026): zentrale Rechtepruefung der aufgerufenen Seite.
    // Ohne Recht: 403 ohne Inhalt (web/kern/rechte.php). Die Rolle wird fuer Menue und Schaltflaechen gemerkt.
    vc_admin_rolle_aktuell((string) $konto['rolle']);
    kern_recht_seite_pruefen(vc_admin_seitenname(), $konto['rolle']);
    return $name;
}

/**
 * Rolle des angemeldeten Kontos aus der Pruefung dieser Anfrage (M2-07). Mit Wert: merken. Ohne Wert: lesen.
 * Menue und Schaltflaechen fragen die Rolle hier ab, ohne eine zweite Abfrage auszuloesen.
 */
function vc_admin_rolle_aktuell(?string $setzen = null): ?string
{
    static $rolle = null;
    if ($setzen !== null) {
        $rolle = $setzen;
    }
    return $rolle;
}

/** Dateiname der aufgerufenen Adminseite, z. B. personen.php (Grundlage der Rechtepruefung). */
function vc_admin_seitenname(): string
{
    return basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
}

/** Reine Pruefung: ist der Wert eine bekannte Rolle? Gross- und Kleinschreibung und Leerzeichen zaehlen. */
function vc_admin_rolle_gueltig(mixed $rolle): bool
{
    return is_string($rolle) && in_array($rolle, VC_ADMIN_ROLLEN, true);
}

/** Reine Pruefung fuer Anmeldung und Sitzung: Zeile mit gueltiger Rolle. Fehlende Zeile oder Spalte ergibt false. */
function vc_admin_anmeldung_rolle_ok(?array $zeile): bool
{
    return $zeile !== null && vc_admin_rolle_gueltig($zeile['rolle'] ?? null);
}

/*
 * Reine Regel fuer den Versuchszaehler (M2-06, Koordinator-Entscheidung 24.12.2026).
 * Erfolgreich ist ein Versuch nur bei gueltigem Passwort UND gueltiger Rolle. Ein gueltiges Passwort
 * mit ungueltiger Rolle ist kein erfolgreicher Anmeldeversuch (er setzt den Zaehler nicht zurueck).
 * $passwortOk: Ergebnis von vc_admin_anmeldung_erlaubt() (aktiv und Passwort passt).
 */
function vc_admin_versuch_erfolgreich(bool $passwortOk, ?array $zeile): bool
{
    return $passwortOk && vc_admin_anmeldung_rolle_ok($zeile);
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
 * Traegt einen Versuch ein (erfolgreich 0 oder 1). Gilt fuer bekannte und unbekannte Benutzernamen gleich.
 * Ruft die Kern-Schnittstelle auf; das SQL steht in web/kern/anmeldeversuche.php.
 */
function vc_admin_versuch_eintragen(PDO $pdo, string $name, bool $erfolgreich, int $jetzt): void
{
    kern_anmeldeversuche_eintragen(new KernAnmeldeversucheTabelle($pdo), $name, $erfolgreich, $jetzt);
}

/**
 * Sperrentscheidung nach der Ratenbremse (je Benutzername). Reine Funktion, Zeit als Unix-Sekunden.
 * Delegiert an die Kern-Schnittstelle (web/kern/anmeldeversuche.php).
 *
 * @param list<array{erfolgreich:bool,zeit:int}> $verlauf Versuche, aelteste zuerst
 */
function vc_admin_sperre_aus_verlauf(array $verlauf, int $jetzt): bool
{
    return kern_anmeldeversuche_sperre_aus_verlauf($verlauf, $jetzt);
}

/**
 * Wertet die Versuchszeilen aus. Reine Funktion, keine Datenbank. Delegiert an die Kern-Schnittstelle.
 * Ein nicht lesbarer Zeitstempel wirft PDOException und wird im Anmeldeablauf (login.php) wie ein
 * Datenbankfehler behandelt: Meldung "nicht verfuegbar", keine Sperre.
 *
 * @param list<array<string,mixed>> $zeilen
 * @return list<array{erfolgreich:bool,zeit:int}>
 * @throws PDOException bei unlesbarem Zeitstempel
 */
function vc_admin_verlauf_aus_zeilen(array $zeilen): array
{
    return kern_anmeldeversuche_verlauf_aus_zeilen($zeilen);
}

/**
 * Prueft ueber die Kern-Schnittstelle, ob der Benutzername gesperrt ist. Nur lesend.
 * Wirft PDOException, wenn ein Zeitstempel nicht lesbar ist.
 */
function vc_admin_sperre_pruefen(PDO $pdo, string $name, int $jetzt): bool
{
    return kern_anmeldeversuche_pruefen(new KernAnmeldeversucheTabelle($pdo), $name, $jetzt);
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

