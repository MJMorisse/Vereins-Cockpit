<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4, Zeile Trainingszeit; Abschnitt 9, Eintrag M2-03c vom 21.12.2026).
 * Schnittstelle: Tabelle kern_trainingszeiten (db/migrations/0010_trainingszeiten.sql).
 * Dies ist die einzige Stelle mit SQL auf diese Tabelle. Adminseite: web/admin/trainingszeiten.php.
 * Mannschaft ist optional und verweist auf kern_mannschaften (kein Kopieren von Namen).
 * Kein Aenderungsprotokoll: Auslegung im Pull Request (Konzept 5.4 nennt Personendaten, Finanzen, Vereinsangaben).
 * Ueberschneidungen am selben Ort sind eine Warnung und blockieren das Speichern nicht.
 */
require_once __DIR__ . '/personen.php';
require_once __DIR__ . '/mannschaften.php';

const KERN_TZ_MELDUNG_SPEICHERN = 'Die Trainingszeit konnte nicht gespeichert werden.';
const KERN_TZ_MELDUNG_NICHT_GEFUNDEN = 'Die Trainingszeit wurde nicht gefunden.';
const KERN_TZ_MELDUNG_MANNSCHAFT = 'Die gew\u{00e4}hlte Mannschaft wurde nicht gefunden.';
const KERN_TZ_MELDUNG_LESEN = 'Die Trainingszeiten k\u{00f6}nnen gerade nicht geladen werden. Bitte sp\u{00e4}ter erneut versuchen.';

const KERN_TZ_WOCHENTAGE = [
    1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag',
    5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag',
];

/* Ort gilt als gleich bei Gross-/Kleinschreibung und Leerzeichen am Rand. */
function kern_trainingszeiten_ortsschluessel(string $ort): string
{
    return mb_strtolower(trim($ort), 'UTF-8');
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
            $fehler[] = 'Die gew\u{00e4}hlte Mannschaft ist ungueltig.';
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

/* Alle Trainingszeiten, sortiert. Zeiten als HH:MM. null = Lesefehler. */
function kern_trainingszeiten_liste(): ?array
{
    try {
        $zeilen = _kern_personen_verbindung()->query(
            'SELECT id, wochentag, beginn, ende, ort, mannschaft_id FROM kern_trainingszeiten ORDER BY wochentag, beginn, ende, ort, id'
        )->fetchAll();
        return array_map(static fn (array $z): array => [
            'id' => (int) $z['id'],
            'wochentag' => (int) $z['wochentag'],
            'beginn' => substr((string) $z['beginn'], 0, 5),
            'ende' => substr((string) $z['ende'], 0, 5),
            'ort' => (string) $z['ort'],
            'mannschaft_id' => $z['mannschaft_id'] === null ? null : (int) $z['mannschaft_id'],
        ], $zeilen);
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Liste: Lesefehler (Details nicht protokolliert).');
        return null;
    }
}

/* Eine Trainingszeit. Rueckgabe: ['ok' => bool (false = Lesefehler), 'zeit' => Array oder null (nicht gefunden)]. */
function kern_trainingszeiten_lesen(int $id): array
{
    if ($id <= 0) {
        return ['ok' => true, 'zeit' => null];
    }
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'SELECT id, wochentag, beginn, ende, ort, mannschaft_id FROM kern_trainingszeiten WHERE id = ?'
        );
        $stmt->execute([$id]);
        $z = $stmt->fetch();
        if ($z === false) {
            return ['ok' => true, 'zeit' => null];
        }
        return ['ok' => true, 'zeit' => [
            'id' => (int) $z['id'],
            'wochentag' => (int) $z['wochentag'],
            'beginn' => substr((string) $z['beginn'], 0, 5),
            'ende' => substr((string) $z['ende'], 0, 5),
            'ort' => (string) $z['ort'],
            'mannschaft_id' => $z['mannschaft_id'] === null ? null : (int) $z['mannschaft_id'],
        ]];
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Lesen: Lesefehler (Details nicht protokolliert).');
        return ['ok' => false, 'zeit' => null];
    }
}

/*
 * Warnliste fuer einen geplanten Wert. null = Pruefung gerade nicht moeglich (Lesefehler).
 */
function kern_trainingszeiten_warnungen(array $wert, ?int $ausId): ?array
{
    $liste = kern_trainingszeiten_liste();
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

/*
 * Legt eine Trainingszeit an.
 * Rueckgabe: ['ok', 'id', 'fehler' => [], 'warnungen' => Liste oder null (Pruefung nicht moeglich)].
 */
function kern_trainingszeiten_anlegen(array $eingabe): array
{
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
    try {
        $pdo = _kern_personen_verbindung();
        $stmt = $pdo->prepare(
            'INSERT INTO kern_trainingszeiten (wochentag, beginn, ende, ort, mannschaft_id, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$w['wochentag'], $w['beginn'], $w['ende'], $w['ort'], $w['mannschaft_id']]);
        return ['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'fehler' => [], 'warnungen' => $warnungen];
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Anlegen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'id' => null, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
    }
}

/*
 * Aendert eine Trainingszeit.
 * Rueckgabe: ['ok', 'fehler' => [], 'warnungen' => Liste oder null].
 */
function kern_trainingszeiten_aendern(int $id, array $eingabe): array
{
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN], 'warnungen' => null];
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
    $warnungen = kern_trainingszeiten_warnungen($w, $id);
    try {
        $stmt = _kern_personen_verbindung()->prepare(
            'UPDATE kern_trainingszeiten SET wochentag = ?, beginn = ?, ende = ?, ort = ?, mannschaft_id = ?, geaendert_am = NOW() WHERE id = ?'
        );
        $stmt->execute([$w['wochentag'], $w['beginn'], $w['ende'], $w['ort'], $w['mannschaft_id'], $id]);
        return ['ok' => true, 'fehler' => [], 'warnungen' => $warnungen];
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Aendern: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN], 'warnungen' => null];
    }
}

/*
 * Loescht eine Trainingszeit endgueltig (Anwendung: DELETE; die Migration loescht nichts).
 * Rueckgabe: ['ok', 'fehler' => []].
 */
function kern_trainingszeiten_loeschen(int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN]];
    }
    try {
        $stmt = _kern_personen_verbindung()->prepare('DELETE FROM kern_trainingszeiten WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_NICHT_GEFUNDEN]];
        }
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        error_log('VC Kern Trainingszeiten Loeschen: Schreibfehler (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => [KERN_TZ_MELDUNG_SPEICHERN]];
    }
}
