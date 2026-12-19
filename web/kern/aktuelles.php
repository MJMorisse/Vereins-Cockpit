<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern (Konzept Abschnitt 4). Tabelle kern_aktuelles (db/migrations/0005_inhalte_aktuelles.sql).
 * Oeffentlich: nur veroeffentlichte Eintraege (WHERE veroeffentlicht = 1), Lesen ueber vc_web.
 * Adminbereich: Anlegen, Aendern, Loeschen ueber vc_admin (admin-db.env).
 * Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/seitentexte.php';

const KERN_AKTUELLES_TITEL_MAX = 200;
const KERN_AKTUELLES_ANREISSER_MAX = 300;
const KERN_AKTUELLES_TEXT_MAX = 20000;

/*
 * Reine Logik: prueft einen Aktuelles-Eintrag. Erwartet: titel, anreisser, text, datum (JJJJ-MM-TT), veroeffentlicht.
 * Rueckgabe: ['werte' => bereinigte Werte, 'fehler' => Liste von Meldungen].
 */
function kern_aktuelles_pruefen(array $werte): array
{
    $text = static fn(string $feld): string => kern_freitext_bereinigen(trim(is_string($werte[$feld] ?? null) ? $werte[$feld] : ''));
    $titel = $text('titel');
    $anreisser = $text('anreisser');
    $inhalt = $text('text');
    $datum = trim(is_string($werte['datum'] ?? null) ? $werte['datum'] : '');
    $veroeffentlicht = !empty($werte['veroeffentlicht']) ? 1 : 0;

    $fehler = [];
    if ($titel === '') {
        $fehler[] = 'Titel ist ein Pflichtfeld.';
    } elseif (mb_strlen($titel, 'UTF-8') > KERN_AKTUELLES_TITEL_MAX) {
        $fehler[] = 'Titel: höchstens ' . KERN_AKTUELLES_TITEL_MAX . ' Zeichen.';
    }
    if ($anreisser === '') {
        $fehler[] = 'Anreißer ist ein Pflichtfeld.';
    } elseif (mb_strlen($anreisser, 'UTF-8') > KERN_AKTUELLES_ANREISSER_MAX) {
        $fehler[] = 'Anreißer: höchstens ' . KERN_AKTUELLES_ANREISSER_MAX . ' Zeichen.';
    }
    if ($inhalt === '') {
        $fehler[] = 'Text ist ein Pflichtfeld.';
    } elseif (mb_strlen($inhalt, 'UTF-8') > KERN_AKTUELLES_TEXT_MAX) {
        $fehler[] = 'Text: höchstens ' . KERN_AKTUELLES_TEXT_MAX . ' Zeichen.';
    }
    if ($datum === '') {
        $fehler[] = 'Datum ist ein Pflichtfeld.';
    } else {
        $objekt = DateTimeImmutable::createFromFormat('!Y-m-d', $datum);
        if ($objekt === false || $objekt->format('Y-m-d') !== $datum) {
            $fehler[] = 'Datum: bitte im Format JJJJ-MM-TT angeben.';
        }
    }

    return [
        'werte' => [
            'titel' => $titel,
            'anreisser' => $anreisser,
            'text' => $inhalt,
            'datum' => $datum,
            'veroeffentlicht' => $veroeffentlicht,
        ],
        'fehler' => $fehler,
    ];
}

/*
 * Oeffentlich: veroeffentlichte Eintraege, neueste zuerst. Rueckgabe ohne Text.
 * Rueckgabe null: Lesefehler. Rueckgabe []: kein veroeffentlichter Eintrag vorhanden.
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank).
 */
function kern_aktuelles_liste_oeffentlich(?callable $verbindung = null): ?array
{
    try {
        $pdo = kern_inhalte_pdo('web-db.env', $verbindung);
        $zeilen = $pdo->query('SELECT id, titel, datum, anreisser FROM kern_aktuelles WHERE veroeffentlicht = 1 ORDER BY datum DESC, id DESC')->fetchAll();
        return array_map(static fn(array $z): array => [
            'id' => (int) $z['id'],
            'titel' => (string) $z['titel'],
            'datum' => (string) $z['datum'],
            'anreisser' => (string) $z['anreisser'],
        ], $zeilen);
    } catch (Throwable $e) {
        error_log('VC Kern Aktuelles Lesefehler: Listenabfrage fehlgeschlagen (Details nicht protokolliert).');
        return null;
    }
}

/*
 * Oeffentlich: ein veroeffentlichter Eintrag mit Text. Drei getrennte Zustaende (Konzept Abschnitt 9):
 *   ['status' => 'gefunden', 'eintrag' => [...]]
 *   ['status' => 'nicht_gefunden']  fehlt oder nicht veroeffentlicht (Seite: 404)
 *   ['status' => 'lesefehler']      Datenbank nicht lesbar (Seite: eigene Meldung, kein 404)
 * $verbindung: nur fuer Tests (Attrappe statt Datenbank).
 */
function kern_aktuelles_einzel_oeffentlich(int $id, ?callable $verbindung = null): array
{
    try {
        $pdo = kern_inhalte_pdo('web-db.env', $verbindung);
        $stmt = $pdo->prepare('SELECT id, titel, datum, anreisser, text FROM kern_aktuelles WHERE id = ? AND veroeffentlicht = 1');
        $stmt->execute([$id]);
        $z = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('VC Kern Aktuelles Lesefehler: Einzelabfrage fehlgeschlagen (Details nicht protokolliert).');
        return ['status' => 'lesefehler'];
    }
    if (!is_array($z)) {
        return ['status' => 'nicht_gefunden'];
    }
    return [
        'status' => 'gefunden',
        'eintrag' => ['id' => (int) $z['id'], 'titel' => (string) $z['titel'], 'datum' => (string) $z['datum'], 'anreisser' => (string) $z['anreisser'], 'text' => (string) $z['text']],
    ];
}

/* Adminbereich: alle Eintraege (auch unveroeffentlichte), neueste zuerst. Wirft bei Fehler. */
function kern_aktuelles_liste_alle(): array
{
    $pdo = kern_inhalte_verbindung(vc_config_dir() . '/admin-db.env');
    return $pdo->query('SELECT id, titel, datum, anreisser, veroeffentlicht FROM kern_aktuelles ORDER BY datum DESC, id DESC')->fetchAll();
}

/* Adminbereich: ein Eintrag mit allen Feldern oder null. Wirft bei Fehler. */
function kern_aktuelles_einzel_alle(int $id): ?array
{
    $pdo = kern_inhalte_verbindung(vc_config_dir() . '/admin-db.env');
    $stmt = $pdo->prepare('SELECT id, titel, datum, anreisser, text, veroeffentlicht FROM kern_aktuelles WHERE id = ?');
    $stmt->execute([$id]);
    $z = $stmt->fetch();
    return $z === false ? null : $z;
}

/*
 * Adminbereich: legt an (id = null) oder aendert einen Eintrag. Prueft vorher (kern_aktuelles_pruefen).
 * Rueckgabe: ['ok' => bool, 'fehler' => list<string>, 'id' => int|null].
 */
function kern_aktuelles_speichern(?int $id, array $werte): array
{
    $pruefung = kern_aktuelles_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['ok' => false, 'fehler' => $pruefung['fehler'], 'id' => $id];
    }
    $n = $pruefung['werte'];
    try {
        $pdo = kern_inhalte_verbindung(vc_config_dir() . '/admin-db.env');
        if ($id === null) {
            $stmt = $pdo->prepare('INSERT INTO kern_aktuelles (titel, datum, anreisser, text, veroeffentlicht, erstellt, geaendert) VALUES (?, ?, ?, ?, ?, NOW(), NOW())');
            $stmt->execute([$n['titel'], $n['datum'], $n['anreisser'], $n['text'], $n['veroeffentlicht']]);
            return ['ok' => true, 'fehler' => [], 'id' => (int) $pdo->lastInsertId()];
        }
        $pruef = $pdo->prepare('SELECT id FROM kern_aktuelles WHERE id = ?');
        $pruef->execute([$id]);
        if ($pruef->fetch() === false) {
            return ['ok' => false, 'fehler' => ['Der Eintrag existiert nicht mehr.'], 'id' => $id];
        }
        $stmt = $pdo->prepare('UPDATE kern_aktuelles SET titel = ?, datum = ?, anreisser = ?, text = ?, veroeffentlicht = ?, geaendert = NOW() WHERE id = ?');
        $stmt->execute([$n['titel'], $n['datum'], $n['anreisser'], $n['text'], $n['veroeffentlicht'], $id]);
        return ['ok' => true, 'fehler' => [], 'id' => $id];
    } catch (Throwable $e) {
        error_log('VC Kern Aktuelles Schreibfehler: ' . $e->getMessage());
        return ['ok' => false, 'fehler' => ['Der Eintrag konnte nicht gespeichert werden.'], 'id' => $id];
    }
}

/* Adminbereich: loescht einen Eintrag. Rueckgabe: ['ok' => bool, 'fehler' => list<string>]. */
function kern_aktuelles_loeschen(int $id): array
{
    try {
        $pdo = kern_inhalte_verbindung(vc_config_dir() . '/admin-db.env');
        $stmt = $pdo->prepare('DELETE FROM kern_aktuelles WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'fehler' => ['Der Eintrag existiert nicht mehr.']];
        }
        return ['ok' => true, 'fehler' => []];
    } catch (Throwable $e) {
        error_log('VC Kern Aktuelles Loeschfehler: ' . $e->getMessage());
        return ['ok' => false, 'fehler' => ['Der Eintrag konnte nicht gelöscht werden.']];
    }
}
