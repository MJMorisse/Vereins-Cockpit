<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4).
 * Seitentexte fuer Impressum, Datenschutz und die Einleitung der Kontaktseite.
 * Tabellen: kern_seitentexte, kern_seitentexte_protokoll (db/migrations/0005_inhalte_aktuelles.sql).
 * Lesen: vc_web ueber web-db.env (nur SELECT). Schreiben: vc_admin ueber admin-db.env.
 * Konfigurationsordner: vc_config_dir() aus vereinsdaten.php (VC_CONFIG_DIR). Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/vereinsdaten.php';

const KERN_SEITENTEXT_SCHLUESSEL = ['impressum', 'datenschutz', 'kontakt'];
const KERN_SEITENTEXT_TITEL_MAX = 200;
const KERN_SEITENTEXT_TEXT_MAX = 20000;
const KERN_SEITENTEXT_KONFLIKT_MELDUNG = 'Die Inhalte wurden inzwischen von jemand anderem geändert. Bitte prüfen und erneut speichern.';

/*
 * Freitext bereinigen: Zeilenenden vereinheitlichen, Steuerzeichen entfernen (Zeilenumbruch und Tab bleiben).
 * Die Ausgabe maskiert den Text zusaetzlich. Aus Eingaben wird nie HTML erzeugt (Konzept 6.3).
 */
function kern_freitext_bereinigen(string $text): string
{
    $text = str_replace("\r\n", "\n", $text);
    $ergebnis = preg_replace('/(?![\n\t])\p{Cc}/u', '', $text);
    return $ergebnis ?? '';
}

/* Eigene Verbindung je Konfigurationsdatei (web-db.env oder admin-db.env). Wirft bei Fehler. Zugangsdaten werden nie ausgegeben. */
function kern_inhalte_verbindung(string $datei): PDO
{
    $cfg = @parse_ini_file($datei);
    if ($cfg === false) {
        throw new RuntimeException('Konfigurationsdatei nicht lesbar: ' . basename($datei));
    }
    $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost') . ';dbname=' . ($cfg['DB_NAME'] ?? '') . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/*
 * Liefert die Verbindung fuer eine Konfigurationsdatei. $verbindung ist nur in Tests gesetzt (Attrappe statt Datenbank).
 * Ohne Attrappe wird die echte Verbindung aufgebaut.
 */
function kern_inhalte_pdo(string $datei, ?callable $verbindung): object
{
    if ($verbindung !== null) {
        return $verbindung($datei);
    }
    return kern_inhalte_verbindung(vc_config_dir() . '/' . $datei);
}

/*
 * Reine Logik: prueft Titel und Text eines Seitentextes (Pflichtfelder, Laenge).
 * Rueckgabe: ['werte' => bereinigte Werte, 'fehler' => Liste von Meldungen].
 */
function kern_seitentext_pruefen(array $werte): array
{
    $titel = kern_freitext_bereinigen(trim(is_string($werte['titel'] ?? null) ? $werte['titel'] : ''));
    $text = kern_freitext_bereinigen(trim(is_string($werte['text'] ?? null) ? $werte['text'] : ''));
    $fehler = [];
    if ($titel === '') {
        $fehler[] = 'Titel ist ein Pflichtfeld.';
    } elseif (mb_strlen($titel, 'UTF-8') > KERN_SEITENTEXT_TITEL_MAX) {
        $fehler[] = 'Titel: höchstens ' . KERN_SEITENTEXT_TITEL_MAX . ' Zeichen.';
    }
    if ($text === '') {
        $fehler[] = 'Text ist ein Pflichtfeld.';
    } elseif (mb_strlen($text, 'UTF-8') > KERN_SEITENTEXT_TEXT_MAX) {
        $fehler[] = 'Text: höchstens ' . KERN_SEITENTEXT_TEXT_MAX . ' Zeichen.';
    }
    return ['werte' => ['titel' => $titel, 'text' => $text], 'fehler' => $fehler];
}

/*
 * Reine Logik: ermittelt die geaenderten Felder (titel, text) fuer das Aenderungsprotokoll (Konzept 5.4).
 * Rueckgabe: Liste von ['feld', 'alter_wert', 'neuer_wert'] (string oder null).
 */
function kern_seitentext_aenderungen(array $alt, array $neu): array
{
    $aenderungen = [];
    foreach (['titel', 'text'] as $feld) {
        $a = (string) ($alt[$feld] ?? '');
        $n = (string) ($neu[$feld] ?? '');
        if ($a !== $n) {
            $aenderungen[] = [
                'feld'       => $feld,
                'alter_wert' => $a === '' ? null : $a,
                'neuer_wert' => $n === '' ? null : $n,
            ];
        }
    }
    return $aenderungen;
}

/*
 * Liest alle Seitentexte ueber vc_web (nur SELECT).
 * Rueckgabe: schluessel => ['titel' => ..., 'text' => ...]; bei leerem Bestand ein leeres Array.
 * Rueckgabe null: Lesefehler (Datenbank nicht erreichbar oder Abfrage fehlgeschlagen). Das ist nicht dasselbe wie leerer Inhalt.
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank).
 */
function kern_seitentexte_lesen(?callable $verbindung = null): ?array
{
    try {
        $pdo = kern_inhalte_pdo('web-db.env', $verbindung);
        $ergebnis = [];
        foreach ($pdo->query('SELECT schluessel, titel, text FROM kern_seitentexte')->fetchAll() as $zeile) {
            if (in_array($zeile['schluessel'], KERN_SEITENTEXT_SCHLUESSEL, true)) {
                $ergebnis[$zeile['schluessel']] = ['titel' => (string) $zeile['titel'], 'text' => (string) $zeile['text']];
            }
        }
        return $ergebnis;
    } catch (Throwable $e) {
        error_log('VC Kern Seitentexte Lesefehler: ' . $e->getMessage());
        return null;
    }
}

/*
 * Schreibt einen Seitentext ueber vc_admin (Transaktion, Zeilensperre, Stand-Pruefung wie Konzept 5, Punkt 5).
 * $erwartet: Titel und Text, wie der Benutzer sie beim Oeffnen gesehen hat (Pflicht, der Ausgangswert).
 * Stand-Pruefung nur fuer Felder, deren neuer Wert vom Ausgangswert abweicht. Unveraenderte Felder behalten den aktuellen DB-Wert.
 * Rueckgabe bei Erfolg: ['ok' => true, 'fehler' => [], 'alt' => [...], 'neu' => [...]].
 * Bei Abweichung: ['ok' => false, 'konflikt' => true, ...] ohne Schreiben.
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank).
 */
function kern_seitentext_speichern(string $schluessel, array $werte, string $benutzer, array $erwartet, ?callable $verbindung = null): array
{
    $benutzer = trim($benutzer);
    if ($benutzer === '') {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt: Die Änderung wurde nicht gespeichert.']];
    }
    if (!in_array($schluessel, KERN_SEITENTEXT_SCHLUESSEL, true)) {
        return ['ok' => false, 'fehler' => ['Unbekannter Inhalt: Die Änderung wurde nicht gespeichert.']];
    }
    foreach (['titel', 'text'] as $feld) {
        if (!array_key_exists($feld, $erwartet)) {
            return ['ok' => false, 'fehler' => ['Der Stand fehlt: Die Änderung wurde nicht gespeichert. Bitte laden Sie die Seite neu.']];
        }
    }
    $pruefung = kern_seitentext_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'fehler' => $pruefung['fehler']];
    }
    $neu = $pruefung['werte'];

    try {
        $pdo = kern_inhalte_pdo('admin-db.env', $verbindung);
        $pdo->beginTransaction();

        $lesen = $pdo->prepare('SELECT titel, text FROM kern_seitentexte WHERE schluessel = ? FOR UPDATE');
        $lesen->execute([$schluessel]);
        $zeile = $lesen->fetch();
        if ($zeile === false) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => ['Der Inhalt existiert nicht: Die Änderung wurde nicht gespeichert.']];
        }
        $alt = ['titel' => (string) $zeile['titel'], 'text' => (string) $zeile['text']];

        // Stand-Pruefung nur fuer geaenderte Felder: Ausgangswert ($erwartet) gegen den aktuellen DB-Wert.
        $ziel = $alt;
        foreach (['titel', 'text'] as $feld) {
            $ausgang = (string) $erwartet[$feld];
            if ($neu[$feld] === $ausgang) {
                continue; // nicht geaendert: der aktuelle DB-Wert bleibt, auch wenn ein Dritter ihn geaendert hat
            }
            if ($ausgang !== $alt[$feld]) {
                $pdo->rollBack();
                return ['ok' => false, 'konflikt' => true, 'fehler' => [KERN_SEITENTEXT_KONFLIKT_MELDUNG], 'alt' => $alt];
            }
            $ziel[$feld] = $neu[$feld];
        }

        $aenderungen = kern_seitentext_aenderungen($alt, $ziel);
        if ($aenderungen !== []) {
            $upd = $pdo->prepare('UPDATE kern_seitentexte SET titel = ?, text = ?, geaendert = NOW() WHERE schluessel = ?');
            $upd->execute([$ziel['titel'], $ziel['text'], $schluessel]);
            $prot = $pdo->prepare('INSERT INTO kern_seitentexte_protokoll (schluessel, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())');
            foreach ($aenderungen as $a) {
                $prot->execute([$schluessel, $a['feld'], $a['alter_wert'], $a['neuer_wert'], $benutzer]);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'fehler' => [], 'alt' => $alt, 'neu' => $ziel];
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Seitentexte Schreibfehler: ' . $e->getMessage());
        return ['ok' => false, 'fehler' => ['Die Inhalte konnten nicht gespeichert werden.']];
    }
}

/*
 * M2-04 Dashboard: letzte Protokolleintraege der Seitentexte (neueste zuerst). Nur SELECT, Verbindung vc_admin
 * (Konto mit SELECT auf kern_seitentexte_protokoll, Vergabe laut deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql).
 * Ausgegeben werden Schluessel, Feld, Benutzer, Zeitpunkt; keine Texte.
 * Rueckgabe: Liste oder null (Lesefehler).
 */
function kern_seitentexte_protokoll_letzte(int $limit = 10, ?callable $verbindung = null): ?array
{
    $limit = max(1, min(50, $limit));
    try {
        $pdo = kern_inhalte_pdo('admin-db.env', $verbindung);
        $stmt = $pdo->prepare(
            'SELECT schluessel, feld, benutzer, zeitpunkt FROM kern_seitentexte_protokoll ORDER BY zeitpunkt DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Seitentexte Protokoll Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}
