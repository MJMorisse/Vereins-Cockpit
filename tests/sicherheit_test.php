<?php
declare(strict_types=1);

/*
 * Sicherheitscheck in der CI.
 * Asana 1221439299474438, Teil 3. Bezug: Konzept Abschnitt 5 und Abschnitt 8, Schritt 3.
 *
 * Zweck: findet typische Schwachstellen im Code und in der Nginx-Konfiguration.
 * Keine Datenbank, kein Netzzugang. Laeuft als PHP-Test mit, weil php-lint.yml alle tests/*.php ausfuehrt.
 * Ausfuehrung: php tests/sicherheit_test.php
 *
 * Stand 18.12.2026: Die beiden frueheren Nginx-Befunde (web/kern/ und web/admin/*_lib.php in
 * deploy/nginx/ nicht gesperrt, Konzept 5.8b und 5.8c) sind mit PR #58 behoben. Beide
 * Konfigurationen enthalten jetzt Bloecke mit "return 404" und "deny all", die Pruefungen 5b
 * und 5c muessen gruen sein. Schlaegt eine davon wieder an, ist eine Sperre verloren gegangen;
 * die Ausgabe kennzeichnet sie dann als "OFFENER BEFUND".
 *
 * Erlaubte Einstiege (Stand 18.12.2026, Konzept Abschnitt 5.8: nur Bausteine der Startseite und der
 * oeffentlichen Seiten sind erreichbar): ERLAUBTE_EINSTIEGE enthaelt die oeffentlichen Seiten, die
 * Adminseiten und die Bausteine.
 * Befristet: Die Bausteine liegen unter web/basis/ und stehen deshalb in der Liste. Vorgesehen war
 * web/kern/basis/ hinter der Sperre "location ^~ /kern/"; das Verschieben scheiterte daran, dass die
 * Agenten keine Dateien loeschen koennen. Das Aufraeumen folgt als eigener Schritt, danach fallen
 * basis/seiten.php und basis/vorlage.php aus dieser Liste heraus.
 * Adminseiten in der Liste (inhalte.php, aktuelles.php) pruefen die Anmeldung selbst (vc_admin_angemeldet,
 * Weiterleitung auf login.php), wie stammdaten.php.
 *
 * Geprueft wird:
 *  1. Gefaehrliche Funktionen (eval, exec, shell_exec, system, passthru, popen, proc_open,
 *     preg_replace mit Modifikator /e) in web/, core/, module/, base-modul/, deploy/. Jede Fundstelle ist ein Fehler.
 *  2. SQL aus Benutzereingaben: $_GET, $_POST, $_REQUEST, $_COOKIE in einer SQL-Zeile ist ein Fehler.
 *     SQL mit Variablen im Text (statt Platzhaltern) ist "nicht pruefbar" und wird ebenfalls rot gemeldet.
 *     Ausnahme: ein Platzhalter, der sicher aus einer generierten Liste von '?' gebaut ist
 *     (siehe platzhalter_generiert()). Grenze: mehrzeilige SQL-Anweisungen werden zeilenweise geprueft.
 *  3. Ausgabe ohne Escaping (nur Hinweis): echo, print oder <?= mit $_GET/$_POST in web/ ohne
 *     htmlspecialchars, urlencode oder json_encode. Hinweise machen den Test nicht rot.
 *  4. Zugangsdaten-Muster (Passwort-Zuweisungen, DB_PASS=, private Schluessel, Tokens) in allen Dateien
 *     ausser tests/ und .git/ sowie Dateien mit Beispiel im Namen. Auch docs/ wird geprueft.
 *     Zeilen mit Beispiel, Platzhalter, Dummy oder spitzen Klammern werden uebersprungen.
 *  5. Erreichbarkeit des Kerns (Konzept 5.8):
 *     a) web/ enthaelt nur die Einstiegspunkte aus ERLAUBTE_EINSTIEGE. web/kern/ und web/admin/*_lib.php
 *        sind keine Einstiegspunkte.
 *     b) web/kern/ muss in jeder deploy/nginx/*.conf mit "location ^~ /kern/ { deny all; }" gesperrt sein.
 *     c) web/admin/*_lib.php muss in jeder deploy/nginx/*.conf per "deny all" gesperrt sein.
 *  6. Upload-Ordner liegt nicht unter public/: a) der Code (web/kern/logo.php) legt uploads/ neben den Webroot an,
 *     b) Nginx liefert uploads/ nicht aus und root zeigt auf .../public.
 *
 * Ausnahmen pflegen:
 *  Eine Ausnahme braucht Begruendung und Konzeptbezug. Eintrag im Array AUSNAHMEN unten, z. B.:
 *    ['pruefung' => 'Gefaehrliche Funktionen', 'datei' => 'deploy/beispiel.php', 'text' => 'shell_exec(',
 *     'grund' => 'Warum die Stelle sicher ist', 'konzept' => 'Abschnitt 5.x'],
 *  Felder: pruefung (exakter Name aus PRUEFUNGEN), datei (relativer Pfad), text (Teil der Quellzeile), grund, konzept.
 *  Fehlt ein Feld oder ist es leer, gilt der Eintrag nicht. Ausnahmen gehoeren in einen eigenen Pull Request
 *  mit Freigabe des Projektinhabers.
 *
 * Nicht geleistet: keine vollstaendige Analyse des Datenflusses, keine Pruefung des laufenden Servers.
 * Ergebnis: Exit-Code 0 ohne Befunde, sonst 1. Befunde stehen als "FEHLER: Pruefung: Datei:Zeile - Meldung",
 * offene Nginx-Befunde als "OFFENER BEFUND: Pruefung: Datei - Meldung".
 */

const PR_FUNKTIONEN = 'Gefaehrliche Funktionen';
const PR_SQL = 'SQL aus Benutzereingaben';
const PR_AUSGABE = 'Ausgabe nicht escaped (Hinweis)';
const PR_ZUGANGSDATEN = 'Zugangsdaten im Repository';
const PR_EINSTIEGE = 'Einstiegspunkte in web/';
const PR_KERN_NGINX = 'web/kern/ in Nginx gesperrt';
const PR_LIB_NGINX = 'web/admin/*_lib.php in Nginx gesperrt';
const PR_UPLOAD_CODE = 'Upload-Ordner ausserhalb public/ (Code)';
const PR_UPLOAD_NGINX = 'Upload-Ordner nicht in Nginx ausgeliefert';

const PRUEFUNGEN = [
    PR_FUNKTIONEN, PR_SQL, PR_AUSGABE, PR_ZUGANGSDATEN, PR_EINSTIEGE,
    PR_KERN_NGINX, PR_LIB_NGINX, PR_UPLOAD_CODE, PR_UPLOAD_NGINX,
];

/* Pruefungen, deren Befunde als offen (Nginx-PR ausstehend) ausgegeben werden. */
const OFFENE_PRUEFUNGEN = [PR_KERN_NGINX, PR_LIB_NGINX];

/*
 * Erlaubte Einstiegspunkte in web/ (Konzept 5.8, Stand 18.12.2026).
 * Adminseiten (admin/inhalte.php, admin/aktuelles.php) sind nur nach Anmeldung nutzbar: der Code erzwingt
 * die Anmeldung vor jeder Ausgabe (vc_admin_angemeldet, Weiterleitung auf login.php).
 * Befristet: basis/seiten.php und basis/vorlage.php sind Bausteine und keine eigenen Seiten. Sie stehen
 * hier nur, weil das Verschieben nach web/kern/basis/ an fehlenden Loeschrechten scheiterte. Nach dem
 * Aufraeumen entfallen beide Eintraege wieder.
 */
const ERLAUBTE_EINSTIEGE = [
    'index.php',
    'logo_anzeigen.php',
    'admin/index.php',
    'admin/login.php',
    'admin/logout.php',
    'admin/logo.php',
    'admin/stammdaten.php',
    'aktuelles.php',
    'kontakt.php',
    'impressum.php',
    'datenschutz.php',
    'admin/inhalte.php',
    'admin/aktuelles.php',
    // Benutzerverwaltung (M2-02): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst.
    'admin/benutzer.php',
    // Personen (M2-03a): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php), wie stammdaten.php.
    'admin/personen.php',
    // Mannschaften (M2-03b): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php).
    'admin/mannschaften.php',
    // Trainingszeiten (M2-03c): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php).
    'admin/trainingszeiten.php',
    // Protokollanzeige (M2-03.4): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php), wie stammdaten.php.
    'admin/protokoll.php',
    // M3-02 (Designwerte): nur nach Anmeldung erreichbar (Konzept 5.8). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php), wie stammdaten.php.
    'admin/designwerte.php',
    // Setup-Assistent (M4-03): nur nach Anmeldung erreichbar (Konzept 5.8, generelle Regel vom 21.12.2026). Die Seite prueft die Anmeldung selbst (vc_admin_angemeldet, Weiterleitung auf login.php) und das Recht 'setup.php'.
    'admin/setup.php',
    // Befristet bis zum Aufraeumen, siehe Kommentar oben und Kopf der Datei.
    'basis/seiten.php',
    'basis/vorlage.php',
];

const CODE_ORDNER = ['web', 'core', 'module', 'base-modul', 'deploy'];

const SQL_MUSTER = '/SELECT\s.+\sFROM\s|INSERT\s+INTO\s+\w+|UPDATE\s+\w+\s+SET\s|DELETE\s+FROM\s+\w+/';
const BENUTZER_EINGABE_MUSTER = '/\$_(GET|POST|REQUEST|COOKIE)\b/';

/*
 * Ausnahmen (Stand 17.12.2026, eine Ausnahme):
 * deploy/admin_anlegen.php ist ein reines Kommandozeilen-Werkzeug (PHP_SAPI-Pruefung am Dateianfang).
 * shell_exec dient nur stty fuer die verdeckte Passworteingabe. Konzeptbezug: Abschnitt 9, vc_anlegen.
 */
const AUSNAHMEN = [
    [
        'pruefung' => PR_FUNKTIONEN,
        'datei'    => 'deploy/admin_anlegen.php',
        'text'     => 'shell_exec(',
        'grund'    => 'Nur Kommandozeile (stty fuer verdeckte Passworteingabe, kein Web-Kontext). Die Datei bricht ausserhalb der Kommandozeile ab.',
        'konzept'  => 'Abschnitt 9, vc_anlegen, nur per Kommandozeile',
        'datum'    => '17.12.2026',
    ],
];

$befunde = array_fill_keys(PRUEFUNGEN, []);
$hinweise = [];

function wurzel(): string
{
    return dirname(__DIR__);
}

/** Pfad relativ zur Wurzel, mit Schraegstrichen. */
function relativ(string $pfad): string
{
    return str_replace('\\', '/', substr($pfad, strlen(wurzel()) + 1));
}

/** Zeilen einer Datei (relativer Pfad). Leer, wenn nicht lesbar. */
function zeilen(string $rel): array
{
    $inhalt = file(wurzel() . '/' . $rel, FILE_IGNORE_NEW_LINES);
    return $inhalt === false ? [] : $inhalt;
}

/** Dateien unter einem Ordner (relativ), optional nur mit bestimmten Endungen. Sortiert. */
function dateien_in(string $ordner, array $endungen): array
{
    $basis = wurzel() . '/' . $ordner;
    if (!is_dir($basis)) {
        return [];
    }
    $liste = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basis, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) {
            continue;
        }
        if ($endungen !== [] && !in_array(strtolower($f->getExtension()), $endungen, true)) {
            continue;
        }
        $liste[] = relativ($f->getPathname());
    }
    sort($liste);
    return $liste;
}

/** True, wenn eine gueltige Ausnahme zu Pruefung, Datei und Quellzeile passt. */
function ausnahme_gilt(string $pruefung, string $datei, string $quelle): bool
{
    foreach (AUSNAHMEN as $a) {
        if (!is_array($a)) {
            continue;
        }
        foreach (['pruefung', 'datei', 'text', 'grund', 'konzept'] as $feld) {
            if (!isset($a[$feld]) || !is_string($a[$feld]) || trim($a[$feld]) === '') {
                continue 2;
            }
        }
        if ($a['pruefung'] === $pruefung && $a['datei'] === $datei && str_contains($quelle, $a['text'])) {
            return true;
        }
    }
    return false;
}

function befund(string $pruefung, string $datei, int $zeile, string $meldung, string $quelle = ''): void
{
    global $befunde;
    if (ausnahme_gilt($pruefung, $datei, $quelle !== '' ? $quelle : $meldung)) {
        return;
    }
    $ort = $zeile > 0 ? $datei . ':' . $zeile : $datei;
    $befunde[$pruefung][] = $ort . ' - ' . $meldung;
}

function hinweis(string $datei, int $zeile, string $meldung): void
{
    global $hinweise;
    $hinweise[] = $datei . ':' . $zeile . ' - ' . $meldung;
}

/*
 * Erkennt einen Platzhalter, der sicher aus einer generierten Liste von '?' gebaut ist:
 *     $name = implode(<Trenner>, array_fill(<Start>, <Anzahl>, '?'));
 * Nur wenn alle Bedingungen gelten, ist das true. Sonst false (dann "nicht pruefbar"):
 *  - genau eine Zuweisung an $name und genau eine weitere Verwendung von $name in der Datei,
 *  - der Fuellwert ist das Literal '?' (keine Variable),
 *  - Trenner ist ein Textliteral.
 */
function platzhalter_generiert(string $quelltext, string $name): bool
{
    $n = preg_quote($name, '#');
    if (preg_match_all('#\$' . $n . '\b#', $quelltext) !== 2) {
        return false;
    }
    $muster = '#\$' . $n . '\s*=\s*implode\(\s*(?:\'[^\'\n]*\'|"[^"\n]*")\s*,\s*array_fill\([^;\n]*,\s*\'\?\'\s*\)\s*\)\s*;#';
    return preg_match($muster, $quelltext) === 1;
}

/*
 * Prueft eine SQL-Zeile. Rueckgabe: Meldung oder null (keine Beanstandung).
 * $quelltext: ganze Datei, fuer die Erkennung generierter Platzhalter.
 */
function sql_zeile_pruefen(string $quelltext, string $zeile): ?string
{
    if (preg_match(SQL_MUSTER, $zeile) !== 1) {
        return null;
    }
    if (preg_match(BENUTZER_EINGABE_MUSTER, $zeile) === 1) {
        return 'Benutzereingabe ($_GET/$_POST/$_REQUEST/$_COOKIE) in SQL-Zeile';
    }

    // Generierte Platzhalter-Liste (nur '?') wird ausgeblendet, wenn sie sicher erkennbar ist.
    $pruef = $zeile;
    if (preg_match('/IN\s*\(\s*\$([A-Za-z_]\w*)\s*\)/', $zeile, $m) === 1
        && platzhalter_generiert($quelltext, $m[1])) {
        $pruef = preg_replace('/IN\s*\(\s*\$' . $m[1] . '\s*\)/', 'IN (?)', $zeile);
    }

    if (preg_match('/[\'"]\s*\.\s*\$[A-Za-z_]/', $pruef) === 1) {
        return 'SQL wird mit Variable verkettet: nicht pruefbar, bitte Platzhalter pruefen';
    }
    preg_match_all('/\'[^\']*\'|"[^"]*"/', $pruef, $literale);
    foreach ($literale[0] as $literal) {
        if (preg_match(SQL_MUSTER, $literal) === 1 && preg_match('/\$[A-Za-z_]/', $literal) === 1) {
            return 'SQL-Text enthaelt Variable: nicht pruefbar, bitte Platzhalter pruefen';
        }
    }
    return null;
}

/*
 * Selbsttest der SQL-Pruefung. Vier Faelle:
 *  1. generierter Platzhalter -> gruen (null)
 *  2. echte Verkettung mit Benutzerwert -> rot
 *  3. Fuellwert ist Variable statt '?' -> rot (nicht sicher erkennbar)
 *  4. Platzhalter ohne generierte Liste -> rot (nicht sicher erkennbar)
 * Rueckgabe: Liste der Fehler des Selbsttests (leer = ok).
 */
function selbsttest_sql(): array
{
    $fehler = [];
    $sqlZeile = <<<'PHP'
$stmt = $pdo->prepare("SELECT schluessel, wert FROM kern_vereinsdaten WHERE schluessel IN ($platzhalter)");
PHP;

    $faelle = [
        'generierter Platzhalter (gruen)' => [
            "<?php\n" . <<<'PHP'
$platzhalter = implode(', ', array_fill(0, count($angefragt), '?'));
PHP . "\n" . $sqlZeile,
            $sqlZeile,
            false,
        ],
        'echte Verkettung mit Benutzerwert (rot)' => [
            <<<'PHP'
$sql = "SELECT a FROM t WHERE k = '" . $wert . "'";
PHP,
            <<<'PHP'
$sql = "SELECT a FROM t WHERE k = '" . $wert . "'";
PHP,
            true,
        ],
        'Fuellwert ist Variable (rot)' => [
            "<?php\n" . <<<'PHP'
$platzhalter = implode(', ', array_fill(0, count($ids), $x));
PHP . "\n" . $sqlZeile,
            $sqlZeile,
            true,
        ],
        'Platzhalter ohne generierte Liste (rot)' => [
            "<?php\n" . <<<'PHP'
$platzhalter = implode(', ', $ids);
PHP . "\n" . $sqlZeile,
            $sqlZeile,
            true,
        ],
    ];

    foreach ($faelle as $name => [$quelltext, $zeile, $erwartetRot]) {
        $meldung = sql_zeile_pruefen($quelltext, $zeile);
        $istRot = $meldung !== null;
        if ($istRot !== $erwartetRot) {
            $fehler[] = 'Selbsttest SQL, Fall "' . $name . '": erwartet ' . ($erwartetRot ? 'rot' : 'gruen') . ', Ergebnis ' . ($istRot ? 'rot' : 'gruen') . '.';
        }
    }
    return $fehler;
}

$selbsttestFehler = selbsttest_sql();

// 1. Gefaehrliche Funktionen
$funktionsMuster = '/(?<![A-Za-z0-9_])(eval|exec|shell_exec|system|passthru|popen|proc_open)\s*\(/';
$pregE = '/preg_replace\s*\(\s*([\'"])[^\'"]*\/[imsxuADSUXJ]*e[imsxuADSUXJ]*\1/';
foreach (CODE_ORDNER as $ordner) {
    foreach (dateien_in($ordner, ['php']) as $datei) {
        foreach (zeilen($datei) as $nr => $zeile) {
            if (preg_match($funktionsMuster, $zeile, $m) === 1) {
                befund(PR_FUNKTIONEN, $datei, $nr + 1, $m[1] . '() gefunden', $zeile);
            }
            if (preg_match($pregE, $zeile) === 1) {
                befund(PR_FUNKTIONEN, $datei, $nr + 1, 'preg_replace mit Modifikator /e gefunden', $zeile);
            }
        }
    }
}

// 2. SQL aus Benutzereingaben
foreach (CODE_ORDNER as $ordner) {
    foreach (dateien_in($ordner, ['php']) as $datei) {
        $quelltext = implode("\n", zeilen($datei));
        foreach (zeilen($datei) as $nr => $zeile) {
            $meldung = sql_zeile_pruefen($quelltext, $zeile);
            if ($meldung !== null) {
                befund(PR_SQL, $datei, $nr + 1, $meldung, $zeile);
            }
        }
    }
}

// 3. Ausgabe nicht escaped (nur Hinweis)
foreach (dateien_in('web', ['php']) as $datei) {
    foreach (zeilen($datei) as $nr => $zeile) {
        if (preg_match('/\b(echo|print)\b|<\?=/', $zeile) === 1
            && preg_match('/\$_(GET|POST)\b/', $zeile) === 1
            && preg_match('/htmlspecialchars|urlencode|json_encode/', $zeile) !== 1) {
            hinweis($datei, $nr + 1, 'Ausgabe von $_GET/$_POST ohne erkennbares Escaping. Bitte pruefen (Hinweis, kein Fehler).');
        }
    }
}

// 4. Zugangsdaten im Repository
$geheimMuster = [
    '/\bpassword\s*=\s*[\'"]?[A-Za-z0-9!#%&*+_.@^-]{6,}/i',
    '/\bDB_PASS\s*=\s*\S+/',
    '/\b(api[_-]?key|token|secret|passwort|password)\s*[:=]\s*[\'"]?[A-Za-z0-9_\/+\-]{16,}(?![\w(])/i',
    '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
    '/\b(gh[pousr]_[A-Za-z0-9]{30,}|AKIA[0-9A-Z]{16})\b/',
];
$beispielMuster = '/beispiel|platzhalter|example|dummy|\*\*\*|xxx|<[^>]*>/i';
$alle = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(wurzel(), FilesystemIterator::SKIP_DOTS));
foreach ($alle as $f) {
    if (!$f->isFile()) {
        continue;
    }
    $datei = relativ($f->getPathname());
    if (str_starts_with($datei, '.git/') || str_starts_with($datei, 'tests/')) {
        continue;
    }
    if (preg_match('/beispiel|example/i', $datei) === 1 || $f->getSize() > 524288) {
        continue;
    }
    $inhalt = file_get_contents($f->getPathname());
    if ($inhalt === false || str_contains($inhalt, "\0")) {
        continue;
    }
    foreach (explode("\n", $inhalt) as $nr => $zeile) {
        if (preg_match($beispielMuster, $zeile) === 1) {
            continue;
        }
        foreach ($geheimMuster as $muster) {
            if (preg_match($muster, $zeile) === 1) {
                befund(PR_ZUGANGSDATEN, $datei, $nr + 1, 'moegliches Zugangsdaten-Muster (Wert wird nicht ausgegeben)', $zeile);
                break;
            }
        }
    }
}

// 5a. Einstiegspunkte in web/
foreach (dateien_in('web', ['php']) as $datei) {
    $rel = substr($datei, strlen('web/'));
    if (str_starts_with($rel, 'kern/') || preg_match('#^admin/[^/]+_lib\.php$#', $rel) === 1) {
        continue; // wird unter 5b und 5c geprueft
    }
    if (!in_array($rel, ERLAUBTE_EINSTIEGE, true)) {
        befund(PR_EINSTIEGE, $datei, 0, 'nicht als Einstiegspunkt erlaubt (nur interne Logik oder unbekannt, Konzept 5.8)');
    }
}

// 5b/5c. Nginx-Sperren (Befunde werden als offen ausgegeben, Fix mit PR #58 erledigt)
$konfigs = glob(wurzel() . '/deploy/nginx/*.conf') ?: [];
sort($konfigs);
$kernDateien = dateien_in('web/kern', ['php']);
$libDateien = array_values(array_filter(
    dateien_in('web/admin', ['php']),
    static fn (string $d): bool => preg_match('#^web/admin/[^/]+_lib\.php$#', $d) === 1
));
if ($konfigs === []) {
    befund(PR_KERN_NGINX, 'deploy/nginx/', 0, 'keine Nginx-Konfiguration gefunden (nicht pruefbar). Zu tun: Konfiguration in deploy/nginx/ anlegen oder Pruefmuster anpassen.');
    befund(PR_LIB_NGINX, 'deploy/nginx/', 0, 'keine Nginx-Konfiguration gefunden (nicht pruefbar). Zu tun: Konfiguration in deploy/nginx/ anlegen oder Pruefmuster anpassen.');
}
foreach ($konfigs as $pfad) {
    $name = relativ($pfad);
    $conf = (string) file_get_contents($pfad);
    if ($kernDateien !== [] && preg_match('#location\s+\^~\s+/kern/\s*\{[^}]*\bdeny\s+all\s*;#s', $conf) !== 1) {
        befund(PR_KERN_NGINX, $name, 0, 'web/kern/ ist nicht gesperrt. Zu tun: in deploy/nginx/ sperren mit "location ^~ /kern/ { deny all; }". Betroffen: ' . implode(', ', $kernDateien));
    }
    if ($libDateien !== [] && preg_match('#location\s+[^{]*_lib[^{]*\{[^}]*\bdeny\s+all\s*;#s', $conf) !== 1) {
        befund(PR_LIB_NGINX, $name, 0, 'web/admin/*_lib.php ist nicht gesperrt. Zu tun: in deploy/nginx/ sperren (deny all fuer *_lib.php). Betroffen: ' . implode(', ', $libDateien));
    }
}

// 6a. Upload-Ordner im Code
$logoTreffer = null;
foreach (zeilen('web/kern/logo.php') as $nr => $zeile) {
    if (preg_match("#dirname\(__DIR__,\s*2\)\s*\.\s*'/uploads'#", $zeile) === 1) {
        $logoTreffer = [$nr + 1, $zeile];
        break;
    }
}
if ($logoTreffer === null) {
    befund(PR_UPLOAD_CODE, 'web/kern/logo.php', 0, 'Upload-Pfad nicht gefunden (nicht pruefbar). Pruefmuster bitte anpassen.');
} elseif (str_contains($logoTreffer[1], 'public')) {
    befund(PR_UPLOAD_CODE, 'web/kern/logo.php', $logoTreffer[0], 'Upload-Ordner liegt unter public/', $logoTreffer[1]);
}

// 6b. Upload-Ordner in Nginx
foreach ($konfigs as $pfad) {
    $name = relativ($pfad);
    $conf = (string) file_get_contents($pfad);
    if (preg_match('#^\s*root\s+(\S+)\s*;#m', $conf, $r) !== 1) {
        befund(PR_UPLOAD_NGINX, $name, 0, 'root nicht gefunden (nicht pruefbar)');
        continue;
    }
    if (!str_ends_with($r[1], '/public')) {
        befund(PR_UPLOAD_NGINX, $name, 0, 'root zeigt nicht auf .../public: ' . $r[1]);
    }
    if (preg_match('#location[^{]*uploads#', $conf) === 1 || preg_match('#alias\s+[^;]*uploads#', $conf) === 1) {
        befund(PR_UPLOAD_NGINX, $name, 0, 'Nginx liefert uploads/ aus');
    }
}

// Ausgabe
$fehlgeschlagen = array_keys(array_filter($befunde, static fn (array $b): bool => $b !== []));
$offen = 0;
foreach (OFFENE_PRUEFUNGEN as $p) {
    $offen += count($befunde[$p]);
}

echo count(PRUEFUNGEN) . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($befunde as $pruefung => $liste) {
    $praefix = in_array($pruefung, OFFENE_PRUEFUNGEN, true) ? 'OFFENER BEFUND: ' : 'FEHLER: ';
    foreach ($liste as $meldung) {
        echo $praefix . $pruefung . ': ' . $meldung . "\n";
    }
}
foreach ($selbsttestFehler as $f) {
    echo 'FEHLER: ' . $f . "\n";
}
if ($offen > 0) {
    echo "Offene Befunde (Nginx-Sperren): $offen. Fix in eigenem PR in deploy/nginx/, siehe Kopf der Datei.\n";
}
foreach ($hinweise as $h) {
    echo 'HINWEIS: ' . $h . "\n";
}
exit($fehlgeschlagen === [] && $selbsttestFehler === [] ? 0 : 1);
