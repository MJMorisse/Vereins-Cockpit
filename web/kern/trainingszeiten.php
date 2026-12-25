<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Trainingszeit; Abschnitt 9, Eintraege M2-03c vom 21.12.2026).
 * Schnittstelle: Tabelle kern_trainingszeiten (db/migrations/0010_trainingszeiten.sql) und
 * Protokoll kern_trainingszeiten_protokoll (db/migrations/0011_trainingszeiten_protokoll.sql).
 * Dies ist die einzige Stelle mit SQL auf diese Tabellen. Adminseite: web/admin/trainingszeiten.php.
 * Mannschaft ist optional und verweist auf kern_mannschaften (kein Kopieren von Namen).
 * Archivieren statt Loeschen: archiviert_am NULL = aktiv, gesetzt = archiviert. Archivierte Zeiten bleiben lesbar.
 * Protokoll: eine Zeile je geaendertem Feld, in derselben Transaktion wie die Aenderung (Konzept 5.4, Entscheidung 21.12.2026).
 * Ueberschneidungen am selben Ort sind eine Warnung und blockieren das Speichern nicht.
 */
require_once __DIR__ . '/personen.php';
require_once __DIR__ . '/mannschaften.php';

const KERN_TZ_MELDUNG_SPEICHERN = 'Die Trainingszeit konnte nicht gespeichert werden.';
const KERN_TZ_MELDUNG_NICHT_GEFUNDEN = 'Die Trainingszeit wurde nicht gefunden.';
const KERN_TZ_MELDUNG_MANNSCHAFT = 'Die gewaehlte Mannschaft wurde nicht gefunden.';
const KERN_TZ_MELDUNG_LESEN = 'Die Trainingszeiten koennen gerade nicht geladen werden. Bitte spaeter erneut versuchen.';
const KERN_TZ_MELDUNG_BENUTZER = 'Die Aenderung wurde nicht gespeichert: Benutzer fehlt oder ist zu lang.';
const KERN_TZ_MELDUNG_ARCHIVIERT = 'Die Trainingszeit ist archiviert. Sie kann nur wiederhergestellt, nicht geaendert werden.';
const KERN_TZ_MELDUNG_BEREITS_ARCHIVIERT = 'Die Trainingszeit ist schon archiviert.';
const KERN_TZ_MELDUNG_NICHT_ARCHIVIERT = 'Die Trainingszeit ist nicht archiviert.';
const KERN_TZ_FELDER = ['wochentag', 'beginn', 'ende', 'ort', 'mannschaft_id'];

const KERN_TZ_WOCHENTAGE = [
    1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag',
    5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag',
];

/* Ort gilt als gleich bei Gross-/Kleinschreibung und Leerzeichen am Rand. */
function kern_trainingszeiten_ortsschluessel(string $ort): string
{
    return mb_strtolower(trim($ort), 'UTF-8');
}

/* Benutzer fuer das Protokoll: getrimmt, nicht leer, hoechstens 128 Zeichen. null = ungueltig. */
function kern_trainingszeiten_benutzer(string $benutzer): ?string
{
    $b = trim($benutzer);
    return ($b === '' || mb_strlen($b, 'UTF-8') > 128) ? null : $b;
}

/*
 * Prueft die Eingabe. Reine Logik, ohne Datenbank.
 * Erwartete Schluessel: wochentag (1 bis 7), beginn und ende (HH:MM), ort, mannschaft_id ('' = keine).
 * Rueckgabe: ['wert' => normalisierte Werte, 'fehler' => Liste von Meldungen].
 */
function kern_trainingszeiten_pruefen(array $eingabe): array
{
    $fehler = [];

    $wochentagRoh = trim((string) ($eingabe['wochentag'] ?? ''));
    $wochentag = ctype_digit($wochentagRoh) ? (int) $wochentagRoh : 0;
    if (!isset(KERN_TZ_WOCHENTAGE[$wochentag])) {
        $fehler[] = 'Wochentag ist ein Pflichtfeld.';
        $wochentag = 0;
    }

    $zeitMuster = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/';
    $beginn = trim((string) ($eingabe['beginn'] ?? ''));
    $ende = trim((string) ($eingabe['ende'] ?? ''));
    $beginnOk = preg_match($zeitMuster, $beginn) === 1;
    $endeOk = preg_match($zeitMuster, $ende) === 1;
    if (!$beginnOk) {
        $fehler[] = 'Beginn ist ein Pflichtfeld im Format HH:MM.';
    }
    if (!$endeOk) {
        $fehler[] = 'Ende ist ein Pflichtfeld im Format HH:MM.';
    }
    if ($beginnOk && $endeOk && strcmp($ende, $beginn) <= 0) {
        $fehler[] = 'Das Ende muss nach dem Beginn liegen.';
    }

    $ort = trim((string) ($eingabe['ort'] ?? ''));
    if ($ort === '') {
        $fehler[] = 'Ort ist ein Pflichtfeld. Ohne Ort ist eine Ueberschneidung am selben Ort nicht pruefbar.';
    } elseif (mb_strlen($ort, 'UTF-8') > 100) {
        $fehler[] = 'Ort: hoechstens 100 Zeichen.';
    } elseif (!mb_check_encoding($ort, 'UTF-8') || preg_match('/\p{Cc}/u', $ort) === 1 || strpbrk($ort, '<>') !== false) {
        $fehler[] = 'Ort: ungueltige Zeichen.';
    }

    $mannschaftRoh = trim((string) ($eingabe['mannschaft_id'] ?? ''));
    $mannschaftId = null;
    if ($mannschaftRoh !== '') {
        if (ctype_digit($mannschaftRoh) && (int) $mannschaftRoh > 0) {
            $mannschaftId = (int) $mannschaftRoh;
        } else {
            $fehler[] = 'Die gewaehlte Mannschaft ist ungueltig.';
        }
    }

    return [
        'wert' => [
            'wochentag' => $wochentag,
            'beginn' => $beginn,
            'ende' => $ende,
            'ort' => $ort,
            'mannschaft_id' => $mannschaftId,
        ],
        'fehler' => $fehler,
    ];
}

/*
 * Ueberschneidungen (reine Logik): gleicher Wochentag, gleicher Ort, Zeitraeume ueberlappen.
 * Zeiten als HH:MM. Aneinandergrenzende Zeiten (Ende = Beginn) gelten nicht als Ueberschneidung.
 * $ausId: Datensatz, der gerade bearbeitet wird, wird nicht mit sich selbst verglichen.
 * Rueckgabe: Liste der bestehenden Trainingszeiten, die sich ueberschneiden.
 */
function kern_trainingszeiten_ueberschneidungen(array $neu, array $bestehende, ?int $ausId): array
{
    $ortNeu = kern_trainingszeiten_ortsschluessel((string) $neu['ort']);
    $treffer = [];
    foreach ($bestehende as $z) {
        if ($ausId !== null && (int) $z['id'] === $ausId) {
            continue;
        }
        if ((int) $z['wochentag'] !== (int) $neu['wochentag']) {
            continue;
        }
        if (kern_trainingszeiten_ortsschluessel((string) $z['ort']) !== $ortNeu) {
            continue;
        }
        if (strcmp((string) $neu['beginn'], (string) $z['ende']) < 0 && strcmp((string) $z['beginn'], (string) $neu['ende']) < 0) {
            $treffer[] = $z;
        }
    }
    return $treffer;
}

/* Zeile aus der Datenbank in das Ausgabeformat (Zeiten als HH:MM). */
function kern_trainingszeiten_zeile(array $z): array
{
    return [
        'id' => (int) $z['id'],
        'wochentag' => (int) $z['wochentag'],
        'beginn' => substr((string) $z['beginn'], 0, 5),
        'ende' => substr((string) $z['ende'], 0, 5),
        'ort' => (string) $z['ort'],
        'mannschaft_id' => $z['mannschaft_id'] === null ? null : (int) $z['mannschaft_id'],
        'archiviert' => ($z['archiviert_am'] ?? null) !== null,
    ];
}

/*
 * Trainingszeiten: aktiv (archiviert = false, Standard) oder archiviert. null = Lesefehler.
 */
function kern_trainingszeiten_liste(bool $archiviert = false): ?array
{
    try {
        $pdo = _kern_personen_verbindung();
        if ($archiviert) {
            $zeilen = $pdo->query(
                'SELECT id, wochentag, beginn, ende, ort, mannschaft_id, archiviert_am FROM kern_trainingszeiten WHERE archiviert_am IS NOT NULL ORDER BY wochentag, beginn, ende, ort, id'
            )->fetchAll();
        } else {
            $zeilen = $pdo->query(
                'SELECT id, wochentag, beginn, ende, ort, mannschaft_id, archiviert_am FROM kern_trainingszeiten WHERE archiviert_am IS NULL ORDER BY wochentag, beginn, ende, ort, id'
            )->fetchAll();
        }
        return array_map(static fn (array $z): array => kern_trainingszeiten_zeile($z), $zeilen);
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Liste: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* Eine Trainingszeit, auch archiviert. Rueckgabe: ['ok' => bool (false = Lesefehler), 'zeit' => Array oder null (nicht gefunden)]. */
function kern_trainingszeiten_lesen(int $id): array
{
    if ($id <= 0) {
        return ['ok' => true, 'zeit' => null];
    }
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT id, wochentag, beginn, ende, ort, mannschaft_id, archiviert_am FROM kern_trainingszeiten WHERE id = ?'
        );
        $stmt->execute([$id]);
        $z = $stmt->fetch();
        return ['ok' => true, 'zeit' => $z === false ? null : kern_trainingszeiten_zeile($z)];
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Lesen: Lesefehler (Details nicht protokolliert).');
        return ['ok' => false, 'zeit' => null];
    }
}

/* Warnliste fuer einen geplanten Wert gegen die aktiven Zeiten. null = Pruefung gerade nicht moeglich (Lesefehler). */
function kern_trainingszeiten_warnungen(array $wert, ?int $ausId): ?array
{
    $liste = kern_trainingszeiten_liste(false);
    if ($liste === null) {
        return null;
    }
    return kern_trainingszeiten_ueberschneidungen($wert, $liste, $ausId);
}

/* Prueft, ob eine Mannschaft existiert. Rueckgabe: null = ok oder keine Angabe, sonst Meldung. */
function kern_trainingszeiten_mannschaft_pruefen(?int $mannschaftId): ?string
{
    if ($mannschaftId === null) {
        return null;
    }
    $lesen = kern_mannschaften_lesen($mannschaftId);
    if (!$lesen['ok']) {
        return KERN_TZ_MELDUNG_SPEICHERN;
    }
    return $lesen['mannschaft'] === null ? KERN_TZ_MELDUNG_MANNSCHAFT : null;
}

/* Reine Logik: geaenderte Felder mit altem und neuem Wert (als Text, null = leer). */
function kern_trainingszeiten_aenderungen(array $alt, array $neu): array
{
    $liste = [];
    foreach (KERN_TZ_FELDER as $feld) {
        $a = $alt[$feld] === null ? null : (string) $alt[$feld];
        $n = $neu[$feld] === null ? null : (string) $neu[$feld];
        if ($a !== $n) {
            $liste[] = ['feld' => $feld, 'alter_wert' => $a, 'neuer_wert' => $n];
        }
    }
    return $liste;
}

/* Eine Protokollzeile. Wird innerhalb der Transaktion der Aenderung aufgerufen. */
function kern_trainingszeiten_protokoll_eintrag(PDO $pdo, int $id, string $feld, ?string $alt, ?string $neu, string $benutzer): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO kern_trainingszeiten_protokoll (trainingszeit_id, feld, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([$id, $feld, $alt, $neu, $benutzer]);
}

/*
 * Legt eine Trainingszeit an. Anlegen und Protokoll laufen in einer Transaktion.
 * Rueckgabe: ['ok', 'id', 'fehler' => [], 'warnungen' => Liste oder null (Pruefung nicht moeglich)].
 */
function kern_trainingszeiten_anlegen(array $eingabe, string $benutzer): array
{
    $b = kern_trainingszeiten_benutzer($benutzer);
    if ($b === null) {
        return ['ok' => false, 'id' => null, 'fehler' => [KERN_TZ_MELDUNG_BENUTZER], 'warnungen' => null];
    }
    $pruefung = kern_trainingszeiten_pruefen($eingabe);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'id' => null, 'fehler' => $pruefung['fehler'], 'warnungen' => null];
    }
    $w = $pruefung['wert'];
    $mannschaftFehler = kern_trainingszeiten_mannschaft_pruefen($w['mannschaft_id']);
    if ($mannschaftFehler !== null) {
        return ['ok' => false, 'id' => null, 'fehler' => [$mannschaftFehler], 'warnungen' => null];
    }
    $warnungen = kern_trainingszeiten_warnungen($w, null);
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO kern_trainingszeiten (wochentag, beginn, ende, ort, mannschaft_id, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$w['wochentag'], $w['beginn'], $w['ende'], $w['ort'], $w['mannschaft_id']]);
        $id = (int) $pdo->lastInsertId();
        foreach (KERN_TZ_FELDER as $feld) {
            $neu = $w[$feld] === null ? null : (string) $w[$feld];
            kern_trainingszeiten_protokoll_eintrag($pdo, $id, $feld, null, $neu, $b);
        }
        $pdo->commit();
        return ['ok' => true, 'id' => $id, 'fehler' => [], 'warnungen' => $warnungen];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Trainingszeiten Anlegen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'id' => null, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
    }
}

/*
 * Aendert eine aktive Trainingszeit. Archivierte Zeiten sind nicht aenderbar.
 * Jedes geaenderte Feld bekommt eine Protokollzeile, in derselben Transaktion wie das UPDATE.
 * Rueckgabe: ['ok', 'fehler' => [], 'warnungen' => Liste oder null].
 */
function kern_trainingszeiten_aendern(int $id, array $eingabe, string $benutzer): array
{
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN], 'warnungen' => null];
    }
    $b = kern_trainingszeiten_benutzer($benutzer);
    if ($b === null) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_BENUTZER], 'warnungen' => null];
    }
    $pruefung = kern_trainingszeiten_pruefen($eingabe);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'fehler' => $pruefung['fehler'], 'warnungen' => null];
    }
    $w = $pruefung['wert'];
    $mannschaftFehler = kern_trainingszeiten_mannschaft_pruefen($w['mannschaft_id']);
    if ($mannschaftFehler !== null) {
        return ['ok' => false, 'fehler' => [$mannschaftFehler], 'warnungen' => null];
    }
    $vorher = kern_trainingszeiten_lesen($id);
    if (!$vorher['ok']) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
    }
    if ($vorher['zeit'] === null) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN], 'warnungen' => null];
    }
    if ($vorher['zeit']['archiviert']) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_ARCHIVIERT], 'warnungen' => null];
    }
    $warnungen = kern_trainingszeiten_warnungen($w, $id);
    $aenderungen = kern_trainingszeiten_aenderungen($vorher['zeit'], $w);
    if ($aenderungen === []) {
        return ['ok' => true, 'fehler' => [], 'warnungen' => $warnungen];
    }
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE kern_trainingszeiten SET wochentag = ?, beginn = ?, ende = ?, ort = ?, mannschaft_id = ?, geaendert_am = NOW() WHERE id = ? AND archiviert_am IS NULL'
        );
        $stmt->execute([$w['wochentag'], $w['beginn'], $w['ende'], $w['ort'], $w['mannschaft_id'], $id]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
        }
        foreach ($aenderungen as $a) {
            kern_trainingszeiten_protokoll_eintrag($pdo, $id, $a['feld'], $a['alter_wert'], $a['neuer_wert'], $b);
        }
        $pdo->commit();
        return ['ok' => true, 'fehler' => [], 'warnungen' => $warnungen];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Trainingszeiten Aendern: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
    }
}

/*
 * Archivieren (true) oder Wiederherstellen (false). Kein Loeschen: nur archiviert_am wird gesetzt oder geleert.
 * Der Protokolleintrag entsteht in derselben Transaktion.
 * Rueckgabe: ['ok', 'fehler' => []].
 */
function kern_trainingszeiten_status_setzen(int $id, string $benutzer, bool $archivieren): array
{
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN]];
    }
    $b = kern_trainingszeiten_benutzer($benutzer);
    if ($b === null) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_BENUTZER]];
    }
    $vorher = kern_trainingszeiten_lesen($id);
    if (!$vorher['ok']) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_LESEN]];
    }
    if ($vorher['zeit'] === null) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN]];
    }
    if ($vorher['zeit']['archiviert'] === $archivieren) {
        return ['ok' => false, 'fehler' => [$archivieren ? KERN_TZ_MELDUNG_BEREITS_ARCHIVIERT : KERN_TZ_MELDUNG_NICHT_ARCHIVIERT]];
    }
    $pdo = null;
    try {
        $pdo = _kern_personen_verbindung();
        $pdo->beginTransaction();
        if ($archivieren) {
            $stmt = $pdo->prepare('UPDATE kern_trainingszeiten SET archiviert_am = NOW(), geaendert_am = NOW() WHERE id = ? AND archiviert_am IS NULL');
        } else {
            $stmt = $pdo->prepare('UPDATE kern_trainingszeiten SET archiviert_am = NULL, geaendert_am = NOW() WHERE id = ? AND archiviert_am IS NOT NULL');
        }
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN]];
        }
        kern_trainingszeiten_protokoll_eintrag(
            $pdo,
            $id,
            'archiviert_am',
            $archivieren ? 'aktiv' : 'archiviert',
            $archivieren ? 'archiviert' : 'aktiv',
            $b
        );
        $pdo->commit();
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VC Kern Trainingszeiten Archiv: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN]];
    }
}

/* Archiviert eine Trainingszeit (kein Loeschen). Rueckgabe: ['ok', 'fehler' => []]. */
function kern_trainingszeiten_archivieren(int $id, string $benutzer): array
{
    return kern_trainingszeiten_status_setzen($id, $benutzer, true);
}

/* Stellt eine archivierte Trainingszeit wieder her. Rueckgabe: ['ok', 'fehler' => []]. */
function kern_trainingszeiten_wiederherstellen(int $id, string $benutzer): array
{
    return kern_trainingszeiten_status_setzen($id, $benutzer, false);
}

/* M2-04 Dashboard: Anzahl aktiver (nicht archivierter) Trainingszeiten. Rueckgabe: int oder null (Lesefehler). */
function kern_trainingszeiten_anzahl(): ?int
{
    try {
        return (int) _kern_personen_verbindung()->query('SELECT COUNT(*) FROM kern_trainingszeiten WHERE archiviert_am IS NULL')->fetchColumn();
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Anzahl: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* M2-04 Dashboard: letzte Protokolleintraege (neueste zuerst), nur Feld, Benutzer, Zeitpunkt. Rueckgabe: Liste oder null. */
function kern_trainingszeiten_protokoll_letzte(int $limit = 10): ?array
{
    $limit = max(1, min(50, $limit));
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT feld, benutzer, zeitpunkt FROM kern_trainingszeiten_protokoll ORDER BY zeitpunkt DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Protokoll Lesen: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}
