<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 2 Punkt 2, Abschnitt 4).
 * Eigentuemer Kern: Konzept Abschnitt 4 und Abschnitt 9, Entscheidung vom 21.12.2026.
 * Schnittstelle fuer Mannschaften: Tabellen kern_mannschaften und kern_mannschaften_personen (db/migrations/0009_mannschaften.sql).
 * Personen werden nur ueber ihre Kennung verknuepft, nie kopiert. Verbindung und Personenangaben: web/kern/personen.php.
 * Protokoll Mannschaften: kern_mannschaften_protokoll (db/migrations/0012_mannschaften_protokoll.sql).
 * Je geaendertem Feld (name, aktiv) eine Zeile, in derselben Transaktion wie die Aenderung (Entscheidung vom 23.12.2026, Asana M2-04).
 * Zuordnungen Person zu Mannschaft stehen im Personenprotokoll (kern_personen_protokoll, Feld 'mannschaft').
 * Ort der Zuordnung: Personenprotokoll, Schreibweg web/kern/personen.php (Konzept Abschnitt 9, Entscheidung vom 23.12.2026).
 * Dies ist die einzige Stelle mit SQL auf die Mannschafts-Tabellen. Adminseiten nutzen nur diese Funktionen.
 */
require_once __DIR__ . '/personen.php';
require_once __DIR__ . '/seitentexte.php';

const KERN_MANNSCHAFTEN_MELDUNG_DUBLETTE = 'Eine Mannschaft mit diesem Namen gibt es schon.';
const KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN = 'Die Mannschaft konnte nicht gespeichert werden.';
const KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN = 'Die Mannschaft wurde nicht gefunden.';
const KERN_MANNSCHAFTEN_MELDUNG_PERSON = 'Die Person wurde nicht gefunden oder ist ausgetreten und kann nicht zugeordnet werden.';
const KERN_MANNSCHAFTEN_MELDUNG_DOPPELT = 'Die Person ist dieser Mannschaft schon zugeordnet.';
const KERN_MANNSCHAFTEN_MELDUNG_NICHT_ZUGEORDNET = 'Die Person ist dieser Mannschaft nicht zugeordnet.';

/* Gleicher Name bei Gross-/Kleinschreibung und Leerzeichen am Rand gilt als dieselbe Mannschaft. */
function kern_mannschaften_namensschluessel(string $name): string
{
    return mb_strtolower(trim($name), 'UTF-8');
}

/*
 * Prueft den Namen. Reine Logik, ohne Datenbank.
 * Rueckgabe: ['wert' => getrimmter Name, 'fehler' => Liste von Meldungen].
 */
function kern_mannschaften_pruefen_name(string $name): array
{
    $text = trim($name);
    $fehler = [];
    if ($text === '') {
        $fehler[] = 'Name ist ein Pflichtfeld.';
    } elseif (mb_strlen($text, 'UTF-8') > 100) {
        $fehler[] = 'Name: hoechstens 100 Zeichen.';
    } elseif (!mb_check_encoding($text, 'UTF-8') || preg_match('/\p{Cc}/u', $text) === 1 || strpbrk($text, '<>') !== false) {
        $fehler[] = 'Name: ungueltige Zeichen.';
    }
    return ['wert' => $text, 'fehler' => $fehler];
}

/* Benutzer fuer das Protokoll muss gesetzt sein und passt in die Spalte (128 Zeichen). */
function kern_mannschaften_benutzer_gueltig(string $benutzer): bool
{
    $b = trim($benutzer);
    return $b !== '' && mb_strlen($b, 'UTF-8') <= 128;
}

/* Aktiv-Status als Text fuer das Protokoll. */
function kern_mannschaften_aktiv_text(bool $aktiv): string
{
    return $aktiv ? 'aktiv' : 'inaktiv';
}

/*
 * Eine Protokollzeile. Wird innerhalb der Transaktion der Aenderung aufgerufen.
 * $benutzer ist vorher geprueft (kern_mannschaften_benutzer_gueltig).
 */
function kern_mannschaften_protokoll_eintrag(PDO $pdo, int $mannschaftId, string $feld, ?string $alt, ?string $neu, string $benutzer): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO kern_mannschaften_protokoll (mannschaft_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([$mannschaftId, $feld, $alt, $neu, trim($benutzer)]);
}

/* Liste aller Mannschaften, sortiert nach Name. null = Lesefehler. */
function kern_mannschaften_liste(): ?array
{
    try {
        $stmt = _kern_personen_verbindung()->query('SELECT id, name, aktiv FROM kern_mannschaften ORDER BY name, id');
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Liste: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* Eine Mannschaft. Rueckgabe: ['ok' => bool (false = Lesefehler), 'mannschaft' => Array oder null (nicht gefunden)]. */
function kern_mannschaften_lesen(int $id): array
{
    if ($id <= 0) {
        return ['ok' => true, 'mannschaft' => null];
    }
    try {
        $stmt = _kern_personen_verbindung()->prepare('SELECT id, name, aktiv FROM kern_mannschaften WHERE id = ?');
        $stmt->execute([$id]);
        $zeile = $stmt->fetch();
        return ['ok' => true, 'mannschaft' => $zeile === false ? null : $zeile];
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Lesen: Lesefehler (Details nicht protokolliert).');
        return ['ok' => false, 'mannschaft' => null];
    }
}

/*
 * Legt eine Mannschaft an. Anlegen und Protokoll laufen in einer Transaktion: je Feld (name, aktiv) eine Zeile, alter Wert leer.
 * Rueckgabe: ['ok', 'id', 'fehler'].
 */
function kern_mannschaften_anlegen(string $name, string $benutzer): array
{
    if (!kern_mannschaften_benutzer_gueltig($benutzer)) {
        return ['ok' => false, 'id' => null, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Mannschaft wurde nicht angelegt.']];
    }
    $pruefung = kern_mannschaften_pruefen_name($name);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'id' => null, 'fehler' => $pruefung['fehler']];
    }
    $n = $pruefung['wert'];
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        $anlegen = $pdo->prepare(
            'INSERT INTO kern_mannschaften (name, namensschluessel, aktiv, erstellt_am, geaendert_am) VALUES (?, ?, 1, NOW(), NOW())'
        );
        $anlegen->execute([$n, kern_mannschaften_namensschluessel($n)]);
        $id = (int) $pdo->lastInsertId();
        kern_mannschaften_protokoll_eintrag($pdo, $id, 'name', null, $n, $benutzer);
        kern_mannschaften_protokoll_eintrag($pdo, $id, 'aktiv', null, kern_mannschaften_aktiv_text(true), $benutzer);
        $pdo->commit();
        return ['ok' => true, 'id' => $id, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return ['ok' => false, 'id' => null, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_DUBLETTE]];
        }
        error_log('VC Kern Mannschaften Anlegen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'id' => null, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN]];
    }
}

/* Benennt eine Mannschaft um. Protokoll: Feld 'name', eine Zeile, in derselben Transaktion. Rueckgabe: ['ok', 'fehler']. */
function kern_mannschaften_umbenennen(int $id, string $name, string $benutzer): array
{
    if (!kern_mannschaften_benutzer_gueltig($benutzer)) {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Aenderung wurde nicht gespeichert.']];
    }
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
    }
    $pruefung = kern_mannschaften_pruefen_name($name);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'fehler' => $pruefung['fehler']];
    }
    $n = $pruefung['wert'];
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        $lesen = $pdo->prepare('SELECT name FROM kern_mannschaften WHERE id = ? FOR UPDATE');
        $lesen->execute([$id]);
        $zeile = $lesen->fetch();
        $lesen->closeCursor();
        if ($zeile === false) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
        }
        if ((string) $zeile['name'] !== $n) {
            $update = $pdo->prepare('UPDATE kern_mannschaften SET name = ?, namensschluessel = ?, geaendert_am = NOW() WHERE id = ?');
            $update->execute([$n, kern_mannschaften_namensschluessel($n), $id]);
            kern_mannschaften_protokoll_eintrag($pdo, $id, 'name', (string) $zeile['name'], $n, $benutzer);
        }
        $pdo->commit();
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_DUBLETTE]];
        }
        error_log('VC Kern Mannschaften Umbenennen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN]];
    }
}

/*
 * Aktiv oder inaktiv setzen. Inaktive Mannschaften behalten ihre Zuordnungen.
 * Protokoll: Feld 'aktiv', eine Zeile bei jeder Aenderung, in derselben Transaktion.
 * Rueckgabe: ['ok', 'fehler'].
 */
function kern_mannschaften_aktiv_setzen(int $id, bool $aktiv, string $benutzer): array
{
    if (!kern_mannschaften_benutzer_gueltig($benutzer)) {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Aenderung wurde nicht gespeichert.']];
    }
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
    }
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        $lesen = $pdo->prepare('SELECT aktiv FROM kern_mannschaften WHERE id = ? FOR UPDATE');
        $lesen->execute([$id]);
        $zeile = $lesen->fetch();
        $lesen->closeCursor();
        if ($zeile === false) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
        }
        $neu = $aktiv ? 1 : 0;
        if ((int) $zeile['aktiv'] !== $neu) {
            $update = $pdo->prepare('UPDATE kern_mannschaften SET aktiv = ?, geaendert_am = NOW() WHERE id = ?');
            $update->execute([$neu, $id]);
            kern_mannschaften_protokoll_eintrag(
                $pdo,
                $id,
                'aktiv',
                kern_mannschaften_aktiv_text((int) $zeile['aktiv'] === 1),
                kern_mannschaften_aktiv_text($aktiv),
                $benutzer
            );
        }
        $pdo->commit();
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Mannschaften Aktiv: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN]];
    }
}

/*
 * Personen einer Mannschaft (Verweis auf kern_personen, keine Kopie). null = Lesefehler.
 * Rueckgabe: Liste von ['id', 'vorname', 'nachname', 'mitgliedsstatus'].
 */
function kern_mannschaften_personen(int $mannschaftId): ?array
{
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT p.id, p.vorname, p.nachname, p.mitgliedsstatus FROM kern_mannschaften_personen mp '
            . 'JOIN kern_personen p ON p.id = mp.person_id WHERE mp.mannschaft_id = ? ORDER BY p.nachname, p.vorname, p.id'
        );
        $stmt->execute([$mannschaftId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Personen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/*
 * Mannschaften einer Person. null = Lesefehler.
 * Rueckgabe: Liste von ['id', 'name', 'aktiv'].
 */
function kern_mannschaften_von_person(int $personId): ?array
{
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT m.id, m.name, m.aktiv FROM kern_mannschaften_personen mp '
            . 'JOIN kern_mannschaften m ON m.id = mp.mannschaft_id WHERE mp.person_id = ? ORDER BY m.name, m.id'
        );
        $stmt->execute([$personId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften von Person: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/*
 * Ordnet eine Person einer Mannschaft zu. Ausgetretene Personen werden nicht zugeordnet.
 * Protokoll: eine Zeile im Personenprotokoll, Feld 'mannschaft', neuer Wert = Name der Mannschaft.
 * Rueckgabe: ['ok', 'fehler'].
 */
function kern_mannschaften_zuordnen(int $mannschaftId, int $personId, string $benutzer): array
{
    if (!kern_mannschaften_benutzer_gueltig($benutzer)) {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Zuordnung wurde nicht gespeichert.']];
    }
    if ($mannschaftId <= 0 || $personId <= 0) {
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
    }
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();

        $mLesen = $pdo->prepare('SELECT name FROM kern_mannschaften WHERE id = ? FOR UPDATE');
        $mLesen->execute([$mannschaftId]);
        $mannschaft = $mLesen->fetch();
        $mLesen->closeCursor();
        if ($mannschaft === false) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
        }

        $pLesen = $pdo->prepare('SELECT id, mitgliedsstatus FROM kern_personen WHERE id = ? FOR UPDATE');
        $pLesen->execute([$personId]);
        $person = $pLesen->fetch();
        $pLesen->closeCursor();
        if ($person === false || (string) $person['mitgliedsstatus'] === 'ausgetreten') {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_PERSON]];
        }

        $anlegen = $pdo->prepare('INSERT INTO kern_mannschaften_personen (mannschaft_id, person_id, zugeordnet_am) VALUES (?, ?, NOW())');
        $anlegen->execute([$mannschaftId, $personId]);

        kern_personen_mannschaft_protokollieren($pdo, $personId, null, (string) $mannschaft['name'], $benutzer);

        $pdo->commit();
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_DOPPELT]];
        }
        error_log('VC Kern Mannschaften Zuordnen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN]];
    }
}

/*
 * Entfernt die Zuordnung einer Person zu einer Mannschaft. Die Person bleibt erhalten.
 * Protokoll: eine Zeile im Personenprotokoll, Feld 'mannschaft', alter Wert = Name der Mannschaft.
 * Rueckgabe: ['ok', 'fehler'].
 */
function kern_mannschaften_entfernen(int $mannschaftId, int $personId, string $benutzer): array
{
    if (!kern_mannschaften_benutzer_gueltig($benutzer)) {
        return ['ok' => false, 'fehler' => ['Benutzer fehlt oder ist zu lang. Die Aenderung wurde nicht gespeichert.']];
    }
    if ($mannschaftId <= 0 || $personId <= 0) {
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_ZUGEORDNET]];
    }
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();

        $mLesen = $pdo->prepare('SELECT name FROM kern_mannschaften WHERE id = ? FOR UPDATE');
        $mLesen->execute([$mannschaftId]);
        $mannschaft = $mLesen->fetch();
        $mLesen->closeCursor();
        if ($mannschaft === false) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_GEFUNDEN]];
        }

        $loeschen = $pdo->prepare('DELETE FROM kern_mannschaften_personen WHERE mannschaft_id = ? AND person_id = ?');
        $loeschen->execute([$mannschaftId, $personId]);
        if ($loeschen->rowCount() === 0) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_NICHT_ZUGEORDNET]];
        }

        kern_personen_mannschaft_protokollieren($pdo, $personId, (string) $mannschaft['name'], null, $benutzer);

        $pdo->commit();
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Mannschaften Entfernen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_MANNSCHAFTEN_MELDUNG_SPEICHERN]];
    }
}

/* M2-04 Dashboard: Anzahl der Mannschaften, optional nur aktive. Rueckgabe: int oder null (Lesefehler). */
function kern_mannschaften_anzahl(bool $nurAktiv = false): ?int
{
    try {
        $sql = 'SELECT COUNT(*) FROM kern_mannschaften' . ($nurAktiv ? ' WHERE aktiv = 1' : '');
        return (int) _kern_personen_verbindung()->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Anzahl: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/*
 * M2-04 Dashboard: letzte Protokolleintraege der Mannschaften (neueste zuerst). Nur SELECT.
 * Ausgegeben werden Feld, Benutzer und Zeitpunkt, keine Werte.
 * Rueckgabe: Liste oder null (Lesefehler).
 */
function kern_mannschaften_protokoll_letzte(int $limit = 10): ?array
{
    $limit = max(1, min(50, $limit));
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT feld, benutzer, zeitpunkt FROM kern_mannschaften_protokoll ORDER BY zeitpunkt DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Protokoll Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/*
 * Oeffentlich (M4-05, Entscheidung E-28): aktive Mannschaften fuer die oeffentlichen Seiten.
 * Lesen ueber vc_web (web-db.env, nur SELECT auf kern_mannschaften). Ausgegeben werden nur Name und Aktiv-Flag,
 * sortiert nach Name. Keine Personen, keine Kontaktdaten, keine Trainingszeiten, keine Zuordnungstabelle.
 * Rueckgabe: Liste von ['name', 'aktiv'] ([] = keine aktiven Mannschaften) oder null (Lesefehler).
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank).
 */
function kern_mannschaften_liste_oeffentlich(?callable $verbindung = null): ?array
{
    try {
        $pdo = kern_inhalte_pdo('web-db.env', $verbindung);
        $zeilen = $pdo->query('SELECT name, aktiv FROM kern_mannschaften WHERE aktiv = 1 ORDER BY name, id')->fetchAll();
        return array_map(static fn (array $z): array => [
            'name' => (string) $z['name'],
            'aktiv' => (int) $z['aktiv'] === 1,
        ], $zeilen);
    } catch (Throwable $e) {
        error_log('VC Kern Mannschaften Oeffentlich: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}
