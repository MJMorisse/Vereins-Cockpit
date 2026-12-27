<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern.
 * Schnittstelle fuer Vereinsangaben (Tabelle kern_vereinsdaten, Schema: db/migrations/0001_vereinsdaten.sql).
 * Protokoll der Aenderungen: kern_vereinsdaten_protokoll (db/migrations/0002_vereinsdaten_protokoll.sql).
 * Dies ist die einzige Stelle mit SQL auf kern_vereinsdaten. Bausteine und Seiten lesen ueber
 * kern_vereinsdaten_lesen() und greifen nicht selbst auf die Tabelle zu.
 * Konzept: Abschnitt 4 (Besitzer der Datentypen) und Abschnitt 6.4 (Bausteine lesen ueber die Schnittstelle des Besitzers).
 * Zugangsdaten: /etc/vc/web-db.env (nicht im Code), Lesen nur per SELECT.
 * Schreiben: kern_vereinsdaten_speichern() ueber /etc/vc/admin-db.env (Konto vc_admin), siehe dort.
 */

/*
 * Konfigurationsordner pro Umgebung (Entscheidung 18.12.2026). Standard /etc/vc (Test).
 * Gesetzt ueber VC_CONFIG_DIR: nginx fastcgi_param (Produktion) bzw. Umgebungsvariable der Shell (CLI).
 * Der Pfad darf im PHP-Fehlerprotokoll stehen (kein Geheimnis). Zugangsdaten aus den Dateien werden nie ausgegeben oder protokolliert.
 * Nicht gesetzt oder leer: Standard. Gesetzt: gilt verbindlich, kein Rueckfall auf den Standard.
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

/* Whitelist: nur diese Schluessel duerfen gelesen werden. Alle anderen werden verworfen. */
const KERN_VEREINSDATEN_ERLAUBT = ['name', 'logo_pfad', 'kontakt_email', 'kontakt_telefon'];

/* Meldung bei Stand-Abweichung (Konzept 5, Punkt 5). Keine Details zum anderen Benutzer. */
const KERN_VEREINSDATEN_KONFLIKT_MELDUNG = 'Die Angaben wurden inzwischen von jemand anderem geändert. Bitte prüfen und erneut speichern.';

/*
 * Pruefregel fuer logo_pfad (Konzept 6.3, Keine Freiform).
 * Gueltig ist nur ein relativer Pfad unter uploads/ mit einer der Endungen png, jpg, webp
 * (Gross- und Kleinschreibung der Endung sind erlaubt, z. B. LOGO.PNG oder Logo.Jpg).
 * SVG ist seit 15.12.2026 nicht mehr erlaubt: SVG kann Skripte enthalten (Entscheidung 15.12.2026).
 * Erlaubte Zeichen: Buchstaben, Ziffern, Bindestrich, Unterstrich, Punkt, Schraegstrich.
 * Verboten sind: ".." (Verzeichnissprung), fuehrender Schraegstrich (absoluter Pfad),
 * jedes Protokoll wie http:, https:, data:, javascript: (Doppelpunkt ist kein erlaubtes Zeichen).
 * Die Regex verlangt den Anfang "uploads/", daher sind absolute Pfade und Protokolle schon ausgeschlossen;
 * das ".."-Verbot wird zusaetzlich ausdruecklich geprueft.
 * Bei Verstoss wird logo_pfad nicht ausgegeben (die Startseite zeigt dann den Logo-Platzhalter).
 */
function kern_logo_pfad_gueltig(string $pfad): bool
{
    if (str_contains($pfad, '..')) {
        return false;
    }
    return preg_match('#^uploads/[A-Za-z0-9_\-./]+\.(?i:png|jpg|webp)\z#', $pfad) === 1;
}

/*
 * Liefert die Werte der angefragten Schluessel als Array schluessel => wert.
 * Bei Lesefehler [] (Startseite zeigt dann die Platzhalter). Wer den Unterschied braucht, nutzt kern_vereinsdaten_lesen_status().
 */
function kern_vereinsdaten_lesen(array $schluessel): array
{
    return kern_vereinsdaten_lesen_status($schluessel) ?? [];
}

/*
 * Wie kern_vereinsdaten_lesen(), mit Lesefehler-Kennzeichen (Konzept Abschnitt 9).
 * Rueckgabe:
 *   null               Lesefehler (Extension, Konfiguration oder Datenbank). Keine Aussage ueber die Angaben moeglich.
 *   []                 Keine Angabe fuer die angefragten Schluessel (kein Lesefehler).
 *   schluessel => wert gelesene Angaben; fehlende Schluessel sind nicht enthalten.
 * Lesefehler werden ins error_log geschrieben, ohne Verbindungsdetails.
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank); erhaelt den Dateinamen 'web-db.env'.
 */
function kern_vereinsdaten_lesen_status(array $schluessel, ?callable $verbindung = null): ?array
{
    $angefragt = [];
    foreach ($schluessel as $s) {
        if (is_string($s) && in_array($s, KERN_VEREINSDATEN_ERLAUBT, true) && !in_array($s, $angefragt, true)) {
            $angefragt[] = $s;
        }
    }
    if ($angefragt === []) {
        return [];
    }

    try {
        $pdo = $verbindung !== null ? $verbindung('web-db.env') : _kern_vereinsdaten_lese_verbindung();
        $platzhalter = implode(', ', array_fill(0, count($angefragt), '?'));
        $stmt = $pdo->prepare("SELECT schluessel, wert FROM kern_vereinsdaten WHERE schluessel IN ($platzhalter)");
        $stmt->execute($angefragt);
        $zeilen = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Vereinsdaten: Lesefehler (Details nicht protokolliert).');
        return null;
    }

    $ergebnis = [];
    foreach ($zeilen as $zeile) {
        if ($zeile['schluessel'] === 'logo_pfad' && !kern_logo_pfad_gueltig((string) $zeile['wert'])) {
            error_log('VC Kern Vereinsdaten: logo_pfad verworfen (Pruefregel verletzt).');
            continue;
        }
        if (in_array($zeile['schluessel'], KERN_VEREINSDATEN_ERLAUBT, true)) {
            $ergebnis[$zeile['schluessel']] = (string) $zeile['wert'];
        }
    }
    return $ergebnis;
}

/*
 * Private Hilfsfunktion (nur fuer kern_vereinsdaten_lesen_status). Lese-Verbindung ueber web-db.env (vc_web, nur SELECT).
 * Wirft bei fehlender Extension, nicht lesbarer Datei oder Verbindungsproblem eine Exception.
 */
function _kern_vereinsdaten_lese_verbindung(): PDO
{
    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('pdo_mysql fehlt.');
    }
    $cfg = @parse_ini_file(vc_config_dir() . '/web-db.env');
    if ($cfg === false) {
        throw new RuntimeException('web-db.env nicht lesbar.');
    }
    $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost')
         . ';dbname=' . ($cfg['DB_NAME'] ?? '')
         . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/*
 * Prueft die Vereinsangaben vor dem Speichern. Reine Logik, ohne Datenbank.
 * Rueckgabe: ['werte' => bereinigtes Array (nur gueltige Schluessel), 'fehler' => Liste von Meldungen].
 * Unbekannte Schluessel sind ein Fehler (werden nicht stillschweigend verworfen).
 * Leere Werte bleiben leer (''); das Speichern macht daraus NULL. Es wird nie geloescht.
 */
function kern_vereinsdaten_pruefen(array $werte): array
{
    $bereinigt = [];
    $fehler = [];

    foreach ($werte as $schluessel => $wert) {
        if (!is_string($schluessel) || !in_array($schluessel, KERN_VEREINSDATEN_ERLAUBT, true)) {
            $fehler[] = 'Unbekannter Schluessel: ' . (is_scalar($schluessel) ? (string) $schluessel : '?');
            continue;
        }
        if ($wert !== null && !is_string($wert)) {
            $fehler[] = $schluessel . ': ungueltiger Typ.';
            continue;
        }
        $text = trim((string) $wert);

        switch ($schluessel) {
            case 'name':
                if ($text === '') {
                    $fehler[] = 'name darf nicht leer sein.';
                } elseif (!mb_check_encoding($text, 'UTF-8') || mb_strlen($text, 'UTF-8') > 100) {
                    $fehler[] = 'name: hoechstens 100 Zeichen.';
                } elseif (preg_match('/\p{Cc}/u', $text) === 1) {
                    $fehler[] = 'name: Steuerzeichen sind nicht erlaubt.';
                } elseif (strpbrk($text, '<>') !== false) {
                    $fehler[] = 'name: spitze Klammern sind nicht erlaubt.';
                } else {
                    $bereinigt[$schluessel] = $text;
                }
                break;

            case 'kontakt_email':
                if ($text === '') {
                    $bereinigt[$schluessel] = '';
                } elseif (strlen($text) > 254 || filter_var($text, FILTER_VALIDATE_EMAIL) === false) {
                    $fehler[] = 'kontakt_email ist keine gueltige E-Mail-Adresse (maximal 254 Zeichen).';
                } else {
                    $bereinigt[$schluessel] = $text;
                }
                break;

            case 'kontakt_telefon':
                if ($text === '') {
                    $bereinigt[$schluessel] = '';
                } elseif (mb_strlen($text, 'UTF-8') > 30) {
                    $fehler[] = 'kontakt_telefon: hoechstens 30 Zeichen.';
                } elseif (preg_match('/\A[0-9 +\-\/()]+\z/', $text) !== 1) {
                    $fehler[] = 'kontakt_telefon: nur Ziffern, Leerzeichen, +, -, / sowie ( und ) sind erlaubt.';
                } elseif ((int) preg_match_all('/[0-9]/', $text) < 6) {
                    $fehler[] = 'kontakt_telefon: mindestens 6 Ziffern sind erforderlich.';
                } else {
                    $bereinigt[$schluessel] = $text;
                }
                break;

            case 'logo_pfad':
                if ($text === '') {
                    $bereinigt[$schluessel] = '';
                } elseif (!kern_logo_pfad_gueltig($text)) {
                    $fehler[] = 'logo_pfad: ungueltiger Pfad (erlaubt: uploads/ mit png, jpg oder webp).';
                } else {
                    $bereinigt[$schluessel] = $text;
                }
                break;
        }
    }

    return ['werte' => $bereinigt, 'fehler' => $fehler];
}

/*
 * Reine Logik, ohne Datenbank: ermittelt die tatsaechlich geaenderten Schluessel.
 * $alt: aktuelle Werte aus der Datenbank (schluessel => wert oder null, fehlende Zeile = null).
 * $neu: bereinigte neue Werte aus kern_vereinsdaten_pruefen() ('' gilt als NULL).
 * Rueckgabe: Liste von ['schluessel', 'alter_wert', 'neuer_wert']; beide Werte sind string oder null.
 * Unveraenderte Schluessel erscheinen nicht.
 */
function kern_vereinsdaten_aenderungen(array $alt, array $neu): array
{
    $normal = static fn($w): ?string => ($w === null || $w === '') ? null : (string) $w;

    $aenderungen = [];
    foreach ($neu as $schluessel => $wert) {
        $alter = $normal($alt[$schluessel] ?? null);
        $neuer = $normal($wert);
        if ($alter !== $neuer) {
            $aenderungen[] = [
                'schluessel'  => (string) $schluessel,
                'alter_wert'  => $alter,
                'neuer_wert'  => $neuer,
            ];
        }
    }
    return $aenderungen;
}

/*
 * Reine Logik, ohne Datenbank: Stand-Pruefung (Konzept 5, Punkt 5).
 * $erwartet: Werte, die der Benutzer beim Oeffnen gesehen hat (schluessel => wert oder null).
 * $alt: aktuelle Werte in der Datenbank. Vergleich mit derselben Normalisierung wie bei den Aenderungen ('' gilt als NULL).
 * Rueckgabe: Liste der Schluessel, deren Stand abweicht. Leere Liste = Stand stimmt.
 * Hinweis: Verglichen werden Werte, nicht Zeitstempel. Eine Aenderung A -> B -> A durch einen Dritten
 * faellt damit nicht auf (offener Entscheidungspunkt, siehe Pull Request).
 */
function kern_vereinsdaten_konflikt(array $alt, array $erwartet): array
{
    $normal = static fn($w): ?string => ($w === null || $w === '') ? null : (string) $w;

    $abweichend = [];
    foreach ($erwartet as $schluessel => $gesehen) {
        if ($normal($alt[$schluessel] ?? null) !== $normal($gesehen)) {
            $abweichend[] = (string) $schluessel;
        }
    }
    return $abweichend;
}

/*
 * Reine Logik, ohne Datenbank: Auswirkungsanzeige (Konzept 5, Punkt 3).
 * Liefert zu den angegebenen Schluesseln die Stellen, an denen sie erscheinen, als Anzeigetexte.
 * Die Zuordnung spiegelt web/index.php (Startseite). Unbekannte Schluessel werden ausgelassen.
 */
function kern_vereinsdaten_auswirkungen(array $schluessel): array
{
    $stellen = [
        'name'            => 'Startseite: Seitentitel und Kopfzeile',
        'logo_pfad'       => 'Startseite: Logo im Kopfbereich',
        'kontakt_email'   => 'Startseite: Fußzeile (E-Mail)',
        'kontakt_telefon' => 'Startseite: Fußzeile (Telefon)',
    ];
    $ausgabe = [];
    foreach ($schluessel as $s) {
        if (is_string($s) && isset($stellen[$s]) && !in_array($stellen[$s], $ausgabe, true)) {
            $ausgabe[] = $stellen[$s];
        }
    }
    return $ausgabe;
}

/*
 * Schreibfunktion fuer Vereinsangaben.
 * Eigentuemer: Kern. Schreibweg laut Konzept 5.2.
 * Zugang: vc_admin, Zugangsdaten aus /etc/vc/admin-db.env (nicht im Code).
 * Protokoll (Konzept 5, Punkt 4): pro tatsaechlich geaendertem Schluessel eine Zeile in
 * kern_vereinsdaten_protokoll, in derselben Transaktion. Der Benutzer ist Pflicht.
 * Stand-Pruefung (Konzept 5, Punkt 5): $erwartet ist Pflicht. Die Werte werden unter der Zeilensperre
 * mit $erwartet verglichen. Weicht ein Schluessel ab, wird nichts geschrieben und ok=false mit konflikt=true zurueckgegeben.
 * Ein leeres $erwartet wird abgelehnt, bevor eine Verbindung aufgebaut wird: ohne Stand wird nicht geschrieben.
 * Jeder geschriebene Schluessel muss im Stand enthalten sein; sonst wird vor jeder Verbindung abgelehnt.
 * Ablauf: erst pruefen, bei Fehlern nichts schreiben. Dann eine Transaktion: alte Werte mit FOR UPDATE lesen,
 * Stand pruefen, Aenderungen ermitteln, nur dann INSERT ... ON DUPLICATE KEY UPDATE und Protokollzeile.
 * Rueckgabe bei Erfolg: 'alt' enthaelt die Werte vor der Aenderung (schluessel => wert oder null).
 * Der Aufrufer nutzt sie, um z. B. eine ersetzte Logo-Datei nach dem Commit zu loeschen.
 * Nur INSERT und UPDATE. Fehlerdetails gehen ins error_log, der Aufrufer bekommt nur eine allgemeine Meldung.
 */
function kern_vereinsdaten_speichern(array $werte, string $benutzer, array $erwartet): array
{
    $benutzer = trim($benutzer);
    if ($benutzer === '') {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt: Die Aenderung wurde nicht gespeichert.']];
    }
    if (mb_strlen($benutzer, 'UTF-8') > 128) {
        return ['ok' => false, 'fehler' => ['Benutzer: hoechstens 128 Zeichen.']];
    }

    if ($erwartet === []) {
        return ['ok' => false, 'fehler' => ['Der Stand der Vereinsdaten fehlt: Die Aenderung wurde nicht gespeichert. Bitte laden Sie die Seite neu.']];
    }
    foreach ($erwartet as $schluessel => $gesehen) {
        if (!is_string($schluessel) || !in_array($schluessel, KERN_VEREINSDATEN_ERLAUBT, true)
            || ($gesehen !== null && !is_string($gesehen))) {
            return ['ok' => false, 'fehler' => ['Der Stand der Vereinsdaten ist ungueltig.']];
        }
    }

    $pruefung = kern_vereinsdaten_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'fehler' => $pruefung['fehler']];
    }

    // Jeder geschriebene Schluessel muss im Stand enthalten sein. Sonst wuerde ungeprueft geschrieben.
    foreach (array_keys($pruefung['werte']) as $schluessel) {
        if (!array_key_exists($schluessel, $erwartet)) {
            return ['ok' => false, 'fehler' => ['Der Stand fuer ' . $schluessel . ' fehlt: Die Aenderung wurde nicht gespeichert. Bitte laden Sie die Seite neu.']];
        }
    }

    $pdo = null;
    try {
        $pdo = _kern_vereinsdaten_admin_verbindung();
        $pdo->beginTransaction();

        // Zu sperren sind die geschriebenen Schluessel und die fuer die Stand-Pruefung angegebenen.
        $sperren = array_values(array_unique(array_merge(array_keys($pruefung['werte']), array_keys($erwartet))));

        $lesen = $pdo->prepare('SELECT wert FROM kern_vereinsdaten WHERE schluessel = ? FOR UPDATE');
        $alt = [];
        foreach ($sperren as $schluessel) {
            $lesen->execute([$schluessel]);
            $zeile = $lesen->fetch();
            $lesen->closeCursor();
            $alt[$schluessel] = $zeile === false ? null : $zeile['wert'];
        }

        if (kern_vereinsdaten_konflikt($alt, $erwartet) !== []) {
            $pdo->rollBack();
            return ['ok' => false, 'konflikt' => true, 'fehler' => [KERN_VEREINSDATEN_KONFLIKT_MELDUNG], 'alt' => $alt];
        }

        $aenderungen = kern_vereinsdaten_aenderungen($alt, $pruefung['werte']);
        if ($aenderungen !== []) {
            $upsert = $pdo->prepare(
                'INSERT INTO kern_vereinsdaten (schluessel, wert) VALUES (?, ?) ON DUPLICATE KEY UPDATE wert = VALUES(wert)'
            );
            $protokoll = $pdo->prepare(
                'INSERT INTO kern_vereinsdaten_protokoll (schluessel, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, NOW())'
            );
            foreach ($aenderungen as $a) {
                $upsert->execute([$a['schluessel'], $a['neuer_wert']]);
                $protokoll->execute([$a['schluessel'], $a['alter_wert'], $a['neuer_wert'], $benutzer]);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'fehler' => [], 'alt' => $alt];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Vereinsdaten Schreibfehler: ' . $e->getMessage());
        return ['ok' => false, 'fehler' => ['Die Vereinsdaten konnten nicht gespeichert werden.']];
    }
}

/*
 * Private Hilfsfunktion (nur fuer kern_vereinsdaten_speichern). Eigene Verbindung mit vc_admin,
 * getrennt von der Lese-Verbindung oben. Wirft bei fehlender Datei oder Verbindungsproblem eine Exception.
 */
function _kern_vereinsdaten_admin_verbindung(): PDO
{
    $pfad = vc_config_dir() . '/admin-db.env';
    $cfg = @parse_ini_file($pfad);
    if ($cfg === false) {
        throw new RuntimeException($pfad . ' nicht lesbar.');
    }
    $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost')
         . ';dbname=' . ($cfg['DB_NAME'] ?? '')
         . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/*
 * M2-04 Dashboard: letzte Protokolleintraege der Vereinsangaben (neueste zuerst). Nur SELECT, Verbindung vc_admin.
 * HINWEIS (Stand 23.12.2026): deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql enthaelt das SELECT
 * fuer vc_admin auf kern_vereinsdaten_protokoll. Der Betreiber fuehrt die Datei einmal auf vc_staging aus.
 * Solange dieser GRANT fehlt, liefert die Funktion null und das Dashboard meldet den Bereich als nicht verfuegbar.
 * Rueckgabe: Liste oder null (Lesefehler).
 */
function kern_vereinsdaten_protokoll_letzte(int $limit = 10): ?array
{
    $limit = max(1, min(50, $limit));
    try {
        $stmt = _kern_vereinsdaten_admin_verbindung()->prepare(
            'SELECT schluessel, benutzer, zeitpunkt FROM kern_vereinsdaten_protokoll ORDER BY zeitpunkt DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Vereinsdaten Protokoll Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}
