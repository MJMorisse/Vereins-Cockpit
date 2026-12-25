<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Personenbasis).
 * Schnittstelle fuer die Personenbasis: Tabelle kern_personen (db/migrations/0007_personen.sql, Spalte austrittsdatum ab 0014).
 * Protokoll: kern_personen_protokoll (db/migrations/0008_personen_protokoll.sql), eine Zeile je geaendertem Feld,
 * in derselben Transaktion wie die Aenderung (Konzept 5.4).
 * Dies ist die einzige Stelle mit SQL auf kern_personen. Adminseiten und andere Module nutzen nur diese Funktionen.
 * Zugang: Konto vc_admin ueber admin-db.env im Konfigurationsordner (vc_config_dir() aus vereinsdaten.php).
 * Mitgliedsstatus und Austrittsregel: bestaetigt (Konzept Abschnitt 9, Eintrag 21.12.2026, Variante C).
 * Austrittsdatum bleibt bei jedem Status erhalten (Entscheidung 25.12.2026; Regel vom 23.12.2026 zurueckgenommen).
 * Eine Person wird nie geloescht; ausgetreten ist ein Status (Konzept Abschnitt 9).
 */
require_once __DIR__ . '/vereinsdaten.php';

const KERN_PERSONEN_FELDER = ['vorname', 'nachname', 'email', 'telefon', 'mitgliedsstatus', 'austrittsdatum'];
const KERN_PERSONEN_STATUS = ['aktiv', 'passiv', 'ruhend', 'ausgetreten'];
const KERN_PERSONEN_MELDUNG_DUBLETTE = 'Diese Person ist schon erfasst (gleicher Vor- und Nachname). Bitte die vorhandene Person bearbeiten.';
const KERN_PERSONEN_MELDUNG_KONFLIKT = 'Die Person wurde inzwischen von jemand anderem geaendert. Bitte pruefen und erneut speichern.';
const KERN_PERSONEN_MELDUNG_SPEICHERN = 'Die Person konnte nicht gespeichert werden.';

/* Dublettenschluessel: gleiche Person bei Gross-/Kleinschreibung und Leerzeichen am Rand. */
function kern_personen_dublettenschluessel(string $vorname, string $nachname): string
{
    return mb_strtolower(trim($nachname), 'UTF-8') . '|' . mb_strtolower(trim($vorname), 'UTF-8');
}

/* Leer wird als NULL gespeichert und verglichen. */
function kern_personen_normal($wert): ?string
{
    return ($wert === null || $wert === '') ? null : (string) $wert;
}

/* Status ausgetreten (Konzept Abschnitt 9, Variante C): die Person bleibt erhalten und gilt nicht als aktiv. */
function kern_personen_ist_ausgetreten(string $status): bool
{
    return $status === 'ausgetreten';
}

/* Datum im Format JJJJ-MM-TT, das es gibt. Keine Zeit, keine anderen Formate. */
function kern_personen_datum_gueltig(string $datum): bool
{
    if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $datum) !== 1) {
        return false;
    }
    $teile = explode('-', $datum);
    return checkdate((int) $teile[1], (int) $teile[2], (int) $teile[0]);
}

/* Anzeige TT.MM.JJJJ. Leer oder ungueltig ergibt ''. */
function kern_personen_datum_anzeige(?string $datum): string
{
    if ($datum === null || !kern_personen_datum_gueltig($datum)) {
        return '';
    }
    $teile = explode('-', $datum);
    return $teile[2] . '.' . $teile[1] . '.' . $teile[0];
}

/*
 * Prueft die Personenangaben. Reine Logik, ohne Datenbank.
 * Rueckgabe: ['werte' => vollstaendiges Array aller Felder (getrimmt, fehlend = ''), 'fehler' => Liste von Meldungen].
 */
function kern_personen_pruefen(array $werte): array
{
    $bereinigt = array_fill_keys(KERN_PERSONEN_FELDER, '');
    $fehler = [];

    foreach ($werte as $feld => $wert) {
        if (!is_string($feld) || !in_array($feld, KERN_PERSONEN_FELDER, true)) {
            $fehler[] = 'Unbekanntes Feld: ' . (is_scalar($feld) ? (string) $feld : '?') . '.';
            continue;
        }
        if ($wert !== null && !is_string($wert)) {
            $fehler[] = $feld . ': ungueltiger Typ.';
            continue;
        }
        $text = trim((string) $wert);
        if ($text !== '' && (!mb_check_encoding($text, 'UTF-8') || preg_match('/\p{Cc}/u', $text) === 1 || strpbrk($text, '<>') !== false)) {
            $fehler[] = $feld . ': ungueltige Zeichen.';
            continue;
        }
        $bereinigt[$feld] = $text;
    }

    foreach (['vorname' => 'Vorname', 'nachname' => 'Nachname'] as $feld => $bezeichnung) {
        if ($bereinigt[$feld] === '') {
            $fehler[] = $bezeichnung . ' ist ein Pflichtfeld.';
        } elseif (mb_strlen($bereinigt[$feld], 'UTF-8') > 100) {
            $fehler[] = $bezeichnung . ': hoechstens 100 Zeichen.';
        }
    }

    $email = $bereinigt['email'];
    if ($email !== '' && (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
        $fehler[] = 'E-Mail ist keine gueltige Adresse (hoechstens 254 Zeichen).';
    }

    $telefon = $bereinigt['telefon'];
    if ($telefon !== '') {
        if (mb_strlen($telefon, 'UTF-8') > 30) {
            $fehler[] = 'Telefon: hoechstens 30 Zeichen.';
        } elseif (preg_match('/\A[0-9 +\/()\-]+\z/', $telefon) !== 1 || preg_match_all('/[0-9]/', $telefon) < 6) {
            $fehler[] = 'Telefon: nur Ziffern, Leerzeichen, +, -, / sowie ( und ), mindestens 6 Ziffern.';
        }
    }

    if ($email === '' && $telefon === '') {
        $fehler[] = 'Bitte mindestens E-Mail oder Telefon angeben.';
    }

    if (!in_array($bereinigt['mitgliedsstatus'], KERN_PERSONEN_STATUS, true)) {
        $fehler[] = 'Mitgliedsstatus ist ungueltig.';
    } elseif (kern_personen_ist_ausgetreten($bereinigt['mitgliedsstatus'])) {
        if ($bereinigt['austrittsdatum'] === '') {
            $fehler[] = 'Austrittsdatum ist ein Pflichtfeld, wenn der Mitgliedsstatus ausgetreten ist.';
        } elseif (!kern_personen_datum_gueltig($bereinigt['austrittsdatum'])) {
            $fehler[] = 'Austrittsdatum ist kein gueltiges Datum (Format JJJJ-MM-TT).';
        }
    } elseif ($bereinigt['austrittsdatum'] !== '' && !kern_personen_datum_gueltig($bereinigt['austrittsdatum'])) {
        // Entscheidung 25.12.2026 (Variante C): Das Austrittsdatum bleibt bei jedem anderen Status erhalten. Geprueft wird nur das Format.
        $fehler[] = 'Austrittsdatum ist kein gueltiges Datum (Format JJJJ-MM-TT).';
    }

    return ['werte' => $bereinigt, 'fehler' => $fehler];
}

/*
 * Reine Logik: geaenderte Felder. $nur begrenzt die Pruefung auf Felder (null = alle).
 * Rueckgabe: Liste von ['feld', 'alter_wert', 'neuer_wert'] (Werte string oder null).
 */
function kern_personen_aenderungen(array $alt, array $neu, ?array $nur = null): array
{
    $aenderungen = [];
    foreach (KERN_PERSONEN_FELDER as $feld) {
        if (!array_key_exists($feld, $neu)) {
            continue;
        }
        if ($nur !== null && !in_array($feld, $nur, true)) {
            continue;
        }
        $alter = kern_personen_normal($alt[$feld] ?? null);
        $neuer = kern_personen_normal($neu[$feld]);
        if ($alter !== $neuer) {
            $aenderungen[] = ['feld' => $feld, 'alter_wert' => $alter, 'neuer_wert' => $neuer];
        }
    }
    return $aenderungen;
}

/*
 * Reine Logik (Konzept 5.5): Felder aus $pruefen, deren Wert in der Datenbank ($alt)
 * vom Stand abweicht, den der Benutzer beim Oeffnen gesehen hat ($erwartet).
 */
function kern_personen_konflikt(array $alt, array $erwartet, array $pruefen): array
{
    $abweichend = [];
    foreach ($pruefen as $feld) {
        if (kern_personen_normal($alt[$feld] ?? null) !== kern_personen_normal($erwartet[$feld] ?? null)) {
            $abweichend[] = $feld;
        }
    }
    return $abweichend;
}

/*
 * Legt eine Person an. Dubletten werden abgelehnt (Vorab-Pruefung und Eindeutigkeit in der Datenbank).
 * Rueckgabe: ['ok', 'id', 'dublette', 'fehler'].
 */
function kern_personen_anlegen(array $werte, string $benutzer): array
{
    $benutzer = trim($benutzer);
    if ($benutzer === '' || mb_strlen($benutzer, 'UTF-8') > 128) {
        return ['ok' => false, 'id' => null, 'dublette' => false, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Person wurde nicht angelegt.']];
    }

    $pruefung = kern_personen_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'id' => null, 'dublette' => false, 'fehler' => $pruefung['fehler']];
    }
    $p = $pruefung['werte'];
    $schluessel = kern_personen_dublettenschluessel($p['vorname'], $p['nachname']);

    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();

        $suche = $pdo->prepare('SELECT id FROM kern_personen WHERE dublettenschluessel = ? FOR UPDATE');
        $suche->execute([$schluessel]);
        if ($suche->fetch() !== false) {
            $pdo->rollBack();
            return ['ok' => false, 'id' => null, 'dublette' => true, 'fehler' => [KERN_PERSONEN_MELDUNG_DUBLETTE]];
        }

        $anlegen = $pdo->prepare(
            'INSERT INTO kern_personen (vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum, dublettenschluessel, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $anlegen->execute([
            $p['vorname'],
            $p['nachname'],
            kern_personen_normal($p['email']),
            kern_personen_normal($p['telefon']),
            $p['mitgliedsstatus'],
            kern_personen_normal($p['austrittsdatum']),
            $schluessel,
        ]);
        $id = (int) $pdo->lastInsertId();

        $protokoll = $pdo->prepare(
            'INSERT INTO kern_personen_protokoll (person_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
        );
        foreach (KERN_PERSONEN_FELDER as $feld) {
            $protokoll->execute([$id, $feld, null, kern_personen_normal($p[$feld]), $benutzer]);
        }

        $pdo->commit();
        return ['ok' => true, 'id' => $id, 'dublette' => false, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return ['ok' => false, 'id' => null, 'dublette' => true, 'fehler' => [KERN_PERSONEN_MELDUNG_DUBLETTE]];
        }
        error_log('VC Kern Personen Anlegen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'id' => null, 'dublette' => false, 'fehler' => [KERN_PERSONEN_MELDUNG_SPEICHERN]];
    }
}

/*
 * Speichert Aenderungen an einer Person (Konzept 5.5).
 * $erwartet: Stand beim Oeffnen je Feld. Nur Felder, die der Benutzer geaendert hat, werden geprueft und geschrieben.
 * Haette der Benutzer nichts geaendert, wird nichts geschrieben (ok, geaendert = []).
 * Rueckgabe: ['ok', 'konflikt', 'geaendert' => Liste der geschriebenen Felder, 'fehler'].
 */
function kern_personen_speichern(int $id, array $werte, string $benutzer, array $erwartet): array
{
    $benutzer = trim($benutzer);
    if ($benutzer === '' || mb_strlen($benutzer, 'UTF-8') > 128) {
        return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Aenderung wurde nicht gespeichert.']];
    }
    if ($id <= 0) {
        return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => ['Die Person wurde nicht gefunden.']];
    }
    foreach (KERN_PERSONEN_FELDER as $feld) {
        if (!array_key_exists($feld, $erwartet)) {
            return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => ['Der Stand der Person fehlt. Bitte die Seite neu laden.']];
        }
    }

    $pruefung = kern_personen_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => $pruefung['fehler']];
    }
    $p = $pruefung['werte'];

    $vomBenutzer = [];
    foreach (KERN_PERSONEN_FELDER as $feld) {
        if (kern_personen_normal($p[$feld]) !== kern_personen_normal($erwartet[$feld])) {
            $vomBenutzer[] = $feld;
        }
    }
    if ($vomBenutzer === []) {
        return ['ok' => true, 'konflikt' => false, 'geaendert' => [], 'fehler' => []];
    }

    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();

        $lesen = $pdo->prepare('SELECT vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen WHERE id = ? FOR UPDATE');
        $lesen->execute([$id]);
        $zeile = $lesen->fetch();
        $lesen->closeCursor();
        if ($zeile === false) {
            $pdo->rollBack();
            return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => ['Die Person wurde nicht gefunden.']];
        }

        if (kern_personen_konflikt($zeile, $erwartet, $vomBenutzer) !== []) {
            $pdo->rollBack();
            return ['ok' => false, 'konflikt' => true, 'geaendert' => [], 'fehler' => [KERN_PERSONEN_MELDUNG_KONFLIKT]];
        }

        $aenderungen = kern_personen_aenderungen($zeile, $p, $vomBenutzer);
        if ($aenderungen === []) {
            $pdo->commit();
            return ['ok' => true, 'konflikt' => false, 'geaendert' => [], 'fehler' => []];
        }

        $vorname = $zeile['vorname'];
        $nachname = $zeile['nachname'];
        $setzen = [];
        $parameter = [];
        foreach ($aenderungen as $a) {
            if ($a['feld'] === 'vorname') {
                $vorname = (string) $a['neuer_wert'];
            }
            if ($a['feld'] === 'nachname') {
                $nachname = (string) $a['neuer_wert'];
            }
            $setzen[] = $a['feld'] . ' = ?';
            $parameter[] = $a['neuer_wert'];
        }
        $setzen[] = 'dublettenschluessel = ?';
        $parameter[] = kern_personen_dublettenschluessel($vorname, $nachname);
        $setzen[] = 'geaendert_am = NOW()';
        $parameter[] = $id;

        $update = $pdo->prepare('UPDATE kern_personen SET ' . implode(', ', $setzen) . ' WHERE id = ?');
        $update->execute($parameter);

        $protokoll = $pdo->prepare(
            'INSERT INTO kern_personen_protokoll (person_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
        );
        foreach ($aenderungen as $a) {
            $protokoll->execute([$id, $a['feld'], $a['alter_wert'], $a['neuer_wert'], $benutzer]);
        }

        $pdo->commit();
        return ['ok' => true, 'konflikt' => false, 'geaendert' => array_column($aenderungen, 'feld'), 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => [KERN_PERSONEN_MELDUNG_DUBLETTE]];
        }
        error_log('VC Kern Personen Speichern: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'konflikt' => false, 'geaendert' => [], 'fehler' => [KERN_PERSONEN_MELDUNG_SPEICHERN]];
    }
}

/*
 * Protokollzeile fuer die Zuordnung einer Person zu einer Mannschaft (Feld 'mannschaft').
 * Schreibweg fuer das Personenprotokoll (Konzept Abschnitt 9, Entscheidung 23.12.2026, Zuordnungsregel).
 * Wird innerhalb der Transaktion von web/kern/mannschaften.php aufgerufen. $alt und $neu sind Protokollwerte
 * (Name der Mannschaft zum Zeitpunkt der Aenderung, Konzept Abschnitt 2 Punkt 1); null = kein Wert.
 */
function kern_personen_mannschaft_protokollieren(PDO $pdo, int $personId, ?string $alt, ?string $neu, string $benutzer): void
{
    $protokoll = $pdo->prepare(
        'INSERT INTO kern_personen_protokoll (person_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $protokoll->execute([$personId, 'mannschaft', $alt, $neu, trim($benutzer)]);
}

/* Liste aller Personen, sortiert nach Nachname. null = Lesefehler. */
function kern_personen_liste(): ?array
{
    try {
        $stmt = _kern_personen_verbindung()->query(
            'SELECT id, vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen ORDER BY nachname, vorname, id'
        );
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Personen Liste: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* Eine Person. Rueckgabe: ['ok' => bool (false = Lesefehler), 'person' => Array oder null (nicht gefunden)]. */
function kern_personen_lesen(int $id): array
{
    if ($id <= 0) {
        return ['ok' => true, 'person' => null];
    }
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT id, vorname, nachname, email, telefon, mitgliedsstatus, austrittsdatum FROM kern_personen WHERE id = ?'
        );
        $stmt->execute([$id]);
        $zeile = $stmt->fetch();
        return ['ok' => true, 'person' => $zeile === false ? null : $zeile];
    } catch (Throwable $e) {
        error_log('VC Kern Personen Lesen: Lesefehler (Details nicht protokolliert).');
        return ['ok' => false, 'person' => null];
    }
}

/* Verbindung als vc_admin (Lesen und Schreiben), Zugangsdaten aus admin-db.env. */
function _kern_personen_verbindung(): PDO
{
    $cfg = @parse_ini_file(vc_config_dir() . '/admin-db.env');
    if ($cfg === false) {
        throw new RuntimeException('admin-db.env nicht lesbar.');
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
 * M2-04 Dashboard: letzte Protokolleintraege der Personenbasis (neueste zuerst). Nur SELECT.
 * Ausgegeben werden Feld, Benutzer und Zeitpunkt, keine Werte (keine Namen, kein Kontakt).
 * Rueckgabe: Liste oder null (Lesefehler).
 */
function kern_personen_protokoll_letzte(int $limit = 10): ?array
{
    $limit = max(1, min(50, $limit));
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT feld, benutzer, zeitpunkt FROM kern_personen_protokoll ORDER BY zeitpunkt DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Personen Protokoll Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* M2-04 Dashboard: Anzahl aller Personen. Rueckgabe: int oder null (Lesefehler). */
function kern_personen_anzahl(): ?int
{
    try {
        return (int) _kern_personen_verbindung()->query('SELECT COUNT(*) FROM kern_personen')->fetchColumn();
    } catch (Throwable $e) {
        error_log('VC Kern Personen Anzahl: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}
