<?php
declare(strict_types=1);

// Legt einen Adminzugang in kern_admin_benutzer an. Nur ueber die Kommandozeile.
// Aufruf auf dem Server: php deploy/admin_anlegen.php
// Datenbank-Zugang aus <VC_CONFIG_DIR>/anlegen-db.env, Standard /etc/vc (Benutzer vc_anlegen, Datenbank vc_staging).
// Schluessel: DB_HOST, DB_NAME, DB_USER, DB_PASS. Keine Zugangsdaten in dieser Datei.
// Das Passwort wird ohne Echo eingegeben, nie als Argument uebergeben und nicht gespeichert.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur ueber die Kommandozeile ausfuehrbar.\n");
}

// Ladepfad fuer admin_passwort.php: Repo-Layout (web/kern/) zuerst, dann Server-Layout (public/kern/).
// Der Deploy-Workflow kopiert web/ nach public/. Vor jeder Datenbankarbeit pruefen.
$kern_kandidaten = [
    __DIR__ . '/../web/kern/admin_passwort.php',
    __DIR__ . '/../public/kern/admin_passwort.php',
];
$kern_datei = null;
foreach ($kern_kandidaten as $kandidat) {
    if (is_file($kandidat)) {
        $kern_datei = $kandidat;
        break;
    }
}
if ($kern_datei === null) {
    fwrite(STDERR, "Fehler: admin_passwort.php nicht gefunden. Geprueft wurden:\n"
        . "  " . $kern_kandidaten[0] . "\n"
        . "  " . $kern_kandidaten[1] . "\n");
    exit(1);
}
require_once $kern_datei;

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


function abbruch(string $meldung): void
{
    fwrite(STDERR, $meldung . "\n");
    exit(1);
}

function eingabe_ohne_echo(string $aufforderung): string
{
    if (!stream_isatty(STDIN)) {
        abbruch('Kein Terminal: Das Passwort kann nur interaktiv ohne Anzeige eingegeben werden.');
    }
    $sicherung = trim((string) shell_exec('stty -g 2>/dev/null'));
    if ($sicherung === '') {
        abbruch('Die Eingabe ohne Anzeige ist auf diesem System nicht moeglich (stty fehlt).');
    }
    fwrite(STDOUT, $aufforderung);
    shell_exec('stty -echo 2>/dev/null');
    $zeile = fgets(STDIN);
    shell_exec('stty ' . escapeshellarg($sicherung) . ' 2>/dev/null');
    fwrite(STDOUT, "\n");
    return $zeile === false ? '' : rtrim($zeile, "\r\n");
}

/** @return array<string, string> */
function env_lesen(string $datei): array
{
    if (!file_exists($datei)) {
        abbruch("Die Datei $datei fehlt. Zugang fuer vc_anlegen zuerst auf dem Server einrichten.");
    }
    if (!is_readable($datei)) {
        abbruch("Die Datei $datei ist nicht lesbar. Rechte und Benutzer pruefen.");
    }
    if ((fileperms($datei) & 0077) !== 0) {
        fwrite(STDERR, "Warnung: $datei ist fuer andere Benutzer lesbar. Rechte auf 600 setzen.\n");
    }
    $werte = @parse_ini_file($datei, false, INI_SCANNER_RAW);
    if ($werte === false) {
        abbruch("Die Datei $datei konnte nicht gelesen werden (Format pruefen).");
    }
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $schluessel) {
        if (!isset($werte[$schluessel]) || $werte[$schluessel] === '') {
            // Nur der Schluessselname wird ausgegeben, niemals der Wert.
            abbruch("In $datei fehlt der Schluessel $schluessel.");
        }
    }
    return $werte;
}

$werte = env_lesen(vc_config_dir() . '/anlegen-db.env');

fwrite(STDOUT, 'Benutzername: ');
// Benutzername wird klein geschrieben, bevor er geprueft und gespeichert wird.
$benutzername = kern_admin_benutzername_normalisieren(trim((string) fgets(STDIN)));
$fehler = kern_admin_benutzername_pruefen($benutzername);
if ($fehler !== []) {
    abbruch(implode("\n", $fehler));
}

$passwort = eingabe_ohne_echo('Passwort (mindestens 12 Zeichen, hoechstens 72 Bytes): ');
$fehler = kern_admin_passwort_pruefen($passwort);
if ($fehler !== []) {
    abbruch(implode("\n", $fehler));
}
$wiederholung = eingabe_ohne_echo('Passwort wiederholen: ');
if (!hash_equals($passwort, $wiederholung)) {
    abbruch('Die Passwoerter stimmen nicht ueberein.');
}
$hash = kern_admin_passwort_hash($passwort);
unset($passwort, $wiederholung);

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $werte['DB_HOST'], $werte['DB_NAME']);
    $pdo = new PDO($dsn, $werte['DB_USER'], $werte['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $stmt = $pdo->prepare(
        'INSERT INTO kern_admin_benutzer (benutzername, passwort_hash, aktiv) VALUES (:benutzername, :hash, 1)'
    );
    $stmt->execute([':benutzername' => $benutzername, ':hash' => $hash]);
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        abbruch('Der Benutzername ist bereits vergeben.');
    }
    abbruch('Anlage fehlgeschlagen (Datenbankfehler, Details nur im Serverprotokoll).');
}

fwrite(STDOUT, "Adminzugang angelegt.\n");
