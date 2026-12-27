<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern.
 * Modulschnittstelle (Asana M2-05, Konzept Abschnitt 3 und 9, Entscheidung vom 23.12.2026).
 * Ein Modul wird an EINER Stelle registriert: VC_MODUL_REGISTER unten. Navigation (web/basis/vorlage.php)
 * und Adminbereich (web/admin/index.php) lesen das Register.
 * Freischaltung pro Modul fuer den ganzen Verein: Tabelle kern_module_freischaltung (db/migrations/0013), eine Zeile je Modul.
 * Aenderungsprotokoll je Aenderung (E-25, docs/ENTSCHEIDUNGEN.md): kern_module_protokoll (db/migrations/0017), in derselben Transaktion.
 * Sperr-Hinweis je Modul (E-26, M4-02): Spalte kern_module_freischaltung.sperrhinweis (db/migrations/0018) ist die einzige Quelle.
 * Fehlende Zeile oder Lesefehler bedeuten: deaktiviert. Rechte pro Konto folgen mit M2-06 und M2-07.
 * Tabellen eines Moduls tragen das Praefix mod_<Kennung>_ und bleiben bei Deaktivierung bestehen.
 * Alle Funktionen ausser vc_modul_freischaltungen_lesen() und vc_modul_freischaltung_setzen() sind rein: keine Datenbank, keine Ausgabe.
 */
require_once __DIR__ . '/vereinsdaten.php';
require_once __DIR__ . '/benutzer.php';

/* Das Register: ein Eintrag je Modul. Stand 23.12.2026: kein Produktmodul ist registriert. */
const VC_MODUL_REGISTER = [
];

/* Kennung: Kleinbuchstabe, danach Kleinbuchstaben oder Ziffern, 2 bis 31 Zeichen. */
const VC_MODUL_ID_MUSTER = '/\A[a-z][a-z0-9]{1,30}\z/';
/* Seitenziel relativ zu web/: nur Dateiname mit .php. */
const VC_MODUL_ZIEL_MUSTER = '/\A[a-z0-9_\-]+\.php\z/';
/* Name eines Rechts oder einer Einstellung. */
const VC_MODUL_NAME_MUSTER = '/\A[a-z][a-z0-9_]{1,60}\z/';
/* Schreibwege der Freischaltung (vc_admin). Jeder prueft den angezeigten Zustand im WHERE (Konzept Abschnitt 5, Punkt 5). */
const VC_MODUL_SQL_AKTIVIEREN = 'UPDATE kern_module_freischaltung SET aktiv = 1 WHERE modul = ? AND aktiv = 0';
const VC_MODUL_SQL_DEAKTIVIEREN = 'UPDATE kern_module_freischaltung SET aktiv = 0 WHERE modul = ? AND aktiv = 1';
const VC_MODUL_SQL_ANLEGEN = 'INSERT INTO kern_module_freischaltung (modul, aktiv) VALUES (?, 1)';
/* Protokollzeile je Aenderung (E-25): alter_wert NULL = vorher keine Zeile; Werte 0 oder 1. */
const VC_MODUL_SQL_PROTOKOLL = 'INSERT INTO kern_module_protokoll (modul, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, NOW())';
/* Meldung bei abweichendem Zustand. Kein stilles Ueberschreiben. */
const VC_MODUL_STAND_MELDUNG = 'Der Zustand wurde inzwischen geändert, bitte Seite neu laden.';
/* Sperr-Hinweis je Modul (E-26, M4-02): hoechstens 255 Zeichen (VARCHAR(255)). Quelle ist allein die Spalte, nicht das Register. */
const VC_MODUL_SPERRHINWEIS_MAX = 255;
/* Abweichung zwischen gesehenem und gespeichertem Sperr-Hinweis (Stand-Schutz, Konzept 5.5). */
const VC_MODUL_SPERRHINWEIS_STAND_MELDUNG = 'Der Zustand wurde inzwischen geändert, bitte Seite neu laden.';
const VC_MODUL_SQL_SPERRHINWEIS_LESEN = 'SELECT sperrhinweis, aktiv FROM kern_module_freischaltung WHERE modul = ? FOR UPDATE';
const VC_MODUL_SQL_SPERRHINWEIS_SETZEN = 'UPDATE kern_module_freischaltung SET sperrhinweis = ? WHERE modul = ?';
const VC_MODUL_SQL_SPERRHINWEIS_ANLEGEN = 'INSERT INTO kern_module_freischaltung (modul, aktiv, sperrhinweis) VALUES (?, 0, ?)';
/* Protokollzeile bei Textaenderung (E-25): alter_wert/neuer_wert = Freischaltung unveraendert; alt_text/neu_text = Text (NULL = kein Text). */
const VC_MODUL_SQL_PROTOKOLL_TEXT = 'INSERT INTO kern_module_protokoll (modul, alter_wert, neuer_wert, benutzer, zeitpunkt, alt_text, neu_text) VALUES (?, ?, ?, ?, NOW(), ?, ?)';
const VC_MODUL_SQL_SPERRHINWEISE_LESEN = 'SELECT modul, sperrhinweis FROM kern_module_freischaltung';

/*
 * Prueft das Register. $kernMenue: VC_MENUE des Kerns (dessen Menue-IDs und Ziele sind reserviert).
 * Rueckgabe: Liste von Meldungen; leer bedeutet ok.
 * Kollisionen: Kennung, Menue-ID, Seitenziel, Tabellenname, Recht und Einstellung duerfen je nur einmal vorkommen.
 * Tabellen eines Moduls muessen mit mod_<Kennung>_ beginnen; so kann kein Modul Kern- oder fremde Tabellen belegen.
 */
function vc_modul_pruefen(array $register, array $kernMenue): array
{
    $fehler = [];
    $ids = [];
    $menueIds = [];
    $ziele = [];
    $tabellen = [];
    $gesehen = ['rechte' => [], 'einstellungen' => []];

    foreach ($kernMenue as $eintrag) {
        if (is_array($eintrag)) {
            $menueIds[] = (string) ($eintrag['id'] ?? '');
            $ziele[] = (string) ($eintrag['ziel'] ?? '');
        }
    }

    foreach (array_values($register) as $nr => $modul) {
        if (!is_array($modul)) {
            $fehler[] = 'Eintrag ' . ($nr + 1) . ': kein gueltiges Modul.';
            continue;
        }
        $id = $modul['id'] ?? null;
        if (!is_string($id) || preg_match(VC_MODUL_ID_MUSTER, $id) !== 1) {
            $fehler[] = 'Eintrag ' . ($nr + 1) . ': Kennung fehlt oder ist ungueltig (Kleinbuchstaben und Ziffern, 2 bis 31 Zeichen).';
            continue;
        }
        $bez = 'Modul ' . $id;
        if (in_array($id, $ids, true)) {
            $fehler[] = $bez . ': Kennung ist bereits belegt.';
        }
        $ids[] = $id;

        $name = $modul['name'] ?? null;
        if (!is_string($name) || trim($name) === '' || mb_strlen($name, 'UTF-8') > 100) {
            $fehler[] = $bez . ': Name fehlt oder ist laenger als 100 Zeichen.';
        }

        // Sperr-Hinweis ist kein Registerfeld (M4-02): Quelle ist die Spalte kern_module_freischaltung.sperrhinweis.
        $menue = is_array($modul['menue'] ?? null) ? $modul['menue'] : [];
        foreach ($menue as $m) {
            $mid = is_array($m) ? ($m['id'] ?? null) : null;
            $text = is_array($m) ? ($m['text'] ?? null) : null;
            $ziel = is_array($m) ? ($m['ziel'] ?? null) : null;
            if (!is_string($mid) || !is_string($text) || trim($text) === '' || !is_string($ziel) || preg_match(VC_MODUL_ZIEL_MUSTER, $ziel) !== 1) {
                $fehler[] = $bez . ': Menuepunkt unvollstaendig oder ungueltig (id, text, ziel).';
                continue;
            }
            if (in_array($mid, $menueIds, true)) {
                $fehler[] = $bez . ": Menue-ID '" . $mid . "' ist bereits belegt.";
            }
            if (in_array($ziel, $ziele, true)) {
                $fehler[] = $bez . ": Seite '" . $ziel . "' ist bereits belegt.";
            }
            $menueIds[] = $mid;
            $ziele[] = $ziel;
        }

        $tabelleMuster = '/\Amod_' . $id . '_[a-z0-9_]+\z/';
        $liste = is_array($modul['tabellen'] ?? null) ? $modul['tabellen'] : [];
        foreach ($liste as $t) {
            if (!is_string($t) || preg_match($tabelleMuster, $t) !== 1) {
                $fehler[] = $bez . ': Tabelle hat nicht das Praefix mod_' . $id . '_.';
                continue;
            }
            if (in_array($t, $tabellen, true)) {
                $fehler[] = $bez . ": Tabelle '" . $t . "' ist bereits belegt.";
            }
            $tabellen[] = $t;
        }

        foreach (['rechte', 'einstellungen'] as $feld) {
            $namen = is_array($modul[$feld] ?? null) ? $modul[$feld] : [];
            foreach ($namen as $n) {
                if (!is_string($n) || preg_match(VC_MODUL_NAME_MUSTER, $n) !== 1) {
                    $fehler[] = $bez . ': Name in ' . $feld . ' ist ungueltig.';
                    continue;
                }
                if (in_array($n, $gesehen[$feld], true)) {
                    $fehler[] = $bez . ': ' . $feld . " '" . $n . "' ist bereits belegt.";
                }
                $gesehen[$feld][] = $n;
            }
        }
    }
    return $fehler;
}

/* Haengt ein Modul an das Register. Wirft InvalidArgumentException bei Fehlern (Kollision, Format). */
function vc_modul_registrieren(array $register, array $modul, array $kernMenue): array
{
    $neu = array_values(array_merge($register, [$modul]));
    $fehler = vc_modul_pruefen($neu, $kernMenue);
    if ($fehler !== []) {
        throw new InvalidArgumentException(implode(' ', $fehler));
    }
    return $neu;
}

/* Modul nach Kennung suchen. */
function vc_modul_finden(array $register, string $id): ?array
{
    foreach ($register as $modul) {
        if (is_array($modul) && ($modul['id'] ?? null) === $id) {
            return $modul;
        }
    }
    return null;
}

/* Modul aus dem Register entfernen. Tabellen werden nicht angefasst (Tabellen bleiben). */
function vc_modul_entfernen(array $register, string $id): array
{
    if (vc_modul_finden($register, $id) === null) {
        throw new InvalidArgumentException('Modul ' . $id . ' ist nicht registriert.');
    }
    return array_values(array_filter(
        $register,
        static fn ($modul): bool => !(is_array($modul) && ($modul['id'] ?? null) === $id)
    ));
}

/* Setzt die Freischaltung eines Moduls im Speicher (reine Funktion). Die Datenbank bleibt unberuehrt. */
function vc_modul_schalten(array $register, array $freigeschaltet, string $id, bool $aktiv): array
{
    if (vc_modul_finden($register, $id) === null) {
        throw new InvalidArgumentException('Modul ' . $id . ' ist nicht registriert.');
    }
    $freigeschaltet[$id] = $aktiv;
    return $freigeschaltet;
}

/* Ist das Modul registriert und freigeschaltet? Fehlende Angabe gilt als deaktiviert. */
function vc_modul_aktiv(array $register, array $freigeschaltet, string $id): bool
{
    return vc_modul_finden($register, $id) !== null && ($freigeschaltet[$id] ?? false) === true;
}

/* 200 wenn aktiv, sonst 403 (deaktiviert = Seitenaufruf 403). */
function vc_modul_zugriffscode(array $register, array $freigeschaltet, string $id): int
{
    return vc_modul_aktiv($register, $freigeschaltet, $id) ? 200 : 403;
}

/*
 * Menue fuer die Navigation: Kern-Menue unveraendert, danach die Menuepunkte aktiver Module in Registerreihenfolge.
 * Jeder Modul-Eintrag erhaelt den Schluessel 'modul'. Deaktivierte Module erscheinen nicht.
 */
function vc_menue_eintraege(array $kernMenue, array $register, array $freigeschaltet): array
{
    $liste = $kernMenue;
    foreach ($register as $modul) {
        if (!is_array($modul) || !is_string($modul['id'] ?? null)) {
            continue;
        }
        if (!vc_modul_aktiv($register, $freigeschaltet, $modul['id'])) {
            continue;
        }
        $menue = is_array($modul['menue'] ?? null) ? $modul['menue'] : [];
        foreach ($menue as $m) {
            if (is_array($m)) {
                $m['modul'] = $modul['id'];
                $liste[] = $m;
            }
        }
    }
    return $liste;
}

/* Uebersicht fuer den Adminbereich (nur lesen): Kennung, Name, aktiv ja/nein, Sperr-Hinweis (aus der Datenbank, Kennung => Text). */
function vc_modul_uebersicht(array $register, array $freigeschaltet, array $sperrhinweise = []): array
{
    $ausgabe = [];
    foreach ($register as $modul) {
        if (!is_array($modul) || !is_string($modul['id'] ?? null)) {
            continue;
        }
        $sperr = $sperrhinweise[$modul['id']] ?? null;
        $ausgabe[] = [
            'id' => $modul['id'],
            'name' => is_string($modul['name'] ?? null) ? $modul['name'] : $modul['id'],
            'aktiv' => vc_modul_aktiv($register, $freigeschaltet, $modul['id']),
            'sperrhinweis' => (is_string($sperr) && trim($sperr) !== '') ? trim($sperr) : null,
        ];
    }
    return $ausgabe;
}

/* Auswirkungsanzeige am Schalter (Konzept Abschnitt 5, Punkt 3). Nur Text; liest keine Werte. */
function vc_modul_auswirkungstext(bool $aktivNeu): string
{
    return $aktivNeu
        ? 'Auswirkung: Der Menüpunkt erscheint in der Navigation, die Seiten des Moduls sind erreichbar. Die Tabellen bleiben unverändert.'
        : 'Auswirkung: Der Menüpunkt verschwindet, Aufrufe der Modulseiten liefern 403. Die Tabellen bleiben bestehen.';
}

/*
 * Schreibt die Freischaltung eines registrierten Moduls. Konzept Abschnitt 5, Punkt 5 (Schutz vor gleichzeitigem Aendern):
 * Geschrieben wird nur, wenn der Zustand noch dem angezeigten Wert $erwartetAktiv entspricht. Die Pruefung steckt im
 * Schreibbefehl (WHERE aktiv = <angezeigter Wert>). Ohne Treffer wird nichts geschrieben, sondern VC_MODUL_STAND_MELDUNG
 * zurueckgegeben. Kein stilles Ueberschreiben.
 * Verbindung vc_admin ueber admin-db.env (kern_benutzer_pdo aus web/kern/benutzer.php).
 * Nur mit angemeldetem Konto und nur fuer eine Kennung, die im Register steht.
 * Protokoll (E-25): Jede Aenderung schreibt eine Zeile in kern_module_protokoll, in derselben Transaktion wie die Aenderung.
 * Rueckgabe: ['ok' => bool, 'fehler' => [...], 'meldung' => string]. Keine Werte in Meldungen oder im Fehlerprotokoll.
 */
function vc_modul_freischaltung_setzen(string $modul, bool $aktiv, ?string $angemeldet, bool $erwartetAktiv, array $register = VC_MODUL_REGISTER): array
{
    if ($angemeldet === null || trim($angemeldet) === '') {
        return ['ok' => false, 'fehler' => ['Die Anmeldung fehlt: Die Freischaltung wurde nicht geändert.'], 'meldung' => ''];
    }
    $eintrag = vc_modul_finden($register, $modul);
    if ($eintrag === null) {
        return ['ok' => false, 'fehler' => ['Das Modul ist nicht registriert.'], 'meldung' => ''];
    }
    if ($aktiv === $erwartetAktiv) {
        return ['ok' => false, 'fehler' => ['Die Angabe ist ungültig: Die Freischaltung wurde nicht geändert.'], 'meldung' => ''];
    }
    $standAbweichend = ['ok' => false, 'fehler' => [VC_MODUL_STAND_MELDUNG], 'meldung' => ''];
    try {
        $pdo = kern_benutzer_pdo(null);
        $pdo->beginTransaction();
        try {
            $alterWert = null;
            if ($aktiv) {
                // Angezeigt: deaktiviert (Zeile mit aktiv = 0 oder keine Zeile).
                $stmt = $pdo->prepare(VC_MODUL_SQL_AKTIVIEREN);
                $stmt->execute([$modul]);
                if ($stmt->rowCount() === 1) {
                    $alterWert = 0;
                } else {
                    try {
                        $stmt = $pdo->prepare(VC_MODUL_SQL_ANLEGEN);
                        $stmt->execute([$modul]);
                    } catch (PDOException $e) {
                        if ($e->getCode() === '23000') {
                            // Zeile existiert inzwischen: Zustand hat sich geaendert.
                            $pdo->rollBack();
                            return $standAbweichend;
                        }
                        throw $e;
                    }
                }
            } else {
                // Angezeigt: aktiv (Zeile mit aktiv = 1).
                $alterWert = 1;
                $stmt = $pdo->prepare(VC_MODUL_SQL_DEAKTIVIEREN);
                $stmt->execute([$modul]);
                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    return $standAbweichend;
                }
            }
            // Protokoll (E-25): dieselbe Transaktion wie die Aenderung.
            $stmt = $pdo->prepare(VC_MODUL_SQL_PROTOKOLL);
            $stmt->execute([$modul, $alterWert, $aktiv ? 1 : 0, $angemeldet]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } catch (Throwable $e) {
        error_log('VC Kern Modul: Schreibfehler der Freischaltung (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => ['Die Freischaltung konnte nicht gespeichert werden.'], 'meldung' => ''];
    }
    $name = is_string($eintrag['name'] ?? null) ? $eintrag['name'] : $modul;
    return ['ok' => true, 'fehler' => [], 'meldung' => $name . ($aktiv ? ' wurde freigeschaltet.' : ' wurde deaktiviert.')];
}

/*
 * Normalisiert den Sperr-Hinweis: Leerraum am Rand entfernt, leer = null (kein Hinweis).
 * Wirft InvalidArgumentException bei mehr als VC_MODUL_SPERRHINWEIS_MAX Zeichen (M4-02).
 */
function vc_modul_sperrhinweis_normalisieren(string $text): ?string
{
    $ergebnis = trim($text);
    if ($ergebnis === '') {
        return null;
    }
    if (mb_strlen($ergebnis, 'UTF-8') > VC_MODUL_SPERRHINWEIS_MAX) {
        throw new InvalidArgumentException('Der Sperr-Hinweis darf höchstens ' . VC_MODUL_SPERRHINWEIS_MAX . ' Zeichen lang sein.');
    }
    return $ergebnis;
}

/*
 * Setzt den Sperr-Hinweis eines registrierten Moduls (M4-02, E-26: nur manueller Text, ohne Wirkung auf die Freischaltung).
 * Quelle ist allein die Spalte kern_module_freischaltung.sperrhinweis. Ohne Zeile wird sie mit aktiv = 0 angelegt
 * (fehlende Zeile = deaktiviert). Ohne Textaenderung: keine Schreibung und keine Protokollzeile.
 * Protokoll (E-25) in derselben Transaktion: alt_text/neu_text = Text; alter_wert/neuer_wert = Freischaltung unveraendert
 * (alter_wert NULL bei neu angelegter Zeile, neuer_wert dann 0).
 * Stand-Schutz (Konzept 5.5, wie DesignSpeicher): $gesehen ist der beim Oeffnen angezeigte Hinweis (leer = kein Hinweis).
 * Weicht der Datenbankwert unter Zeilensperre ab, wird nichts geschrieben und VC_MODUL_SPERRHINWEIS_STAND_MELDUNG zurueckgegeben.
 * Rueckgabe wie vc_modul_freischaltung_setzen(). Keine Werte in Meldungen oder im Fehlerprotokoll.
 */
function vc_modul_sperrhinweis_setzen(string $modul, string $text, string $gesehen, ?string $angemeldet, array $register = VC_MODUL_REGISTER): array
{
    if ($angemeldet === null || trim($angemeldet) === '') {
        return ['ok' => false, 'fehler' => ['Die Anmeldung fehlt: Der Sperr-Hinweis wurde nicht geändert.'], 'meldung' => ''];
    }
    $eintrag = vc_modul_finden($register, $modul);
    if ($eintrag === null) {
        return ['ok' => false, 'fehler' => ['Das Modul ist nicht registriert.'], 'meldung' => ''];
    }
    try {
        $neu = vc_modul_sperrhinweis_normalisieren($text);
    } catch (InvalidArgumentException $e) {
        return ['ok' => false, 'fehler' => ['Der Sperr-Hinweis ist zu lang (höchstens 255 Zeichen). Er wurde nicht geändert.'], 'meldung' => ''];
    }
    try {
        $gesehenNeu = vc_modul_sperrhinweis_normalisieren($gesehen);
    } catch (InvalidArgumentException $e) {
        // Mehr als 255 Zeichen kann nie dem gespeicherten Wert entsprechen: der Stand ist veraltet.
        return ['ok' => false, 'fehler' => [VC_MODUL_SPERRHINWEIS_STAND_MELDUNG], 'meldung' => ''];
    }
    try {
        $pdo = kern_benutzer_pdo(null);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(VC_MODUL_SQL_SPERRHINWEIS_LESEN);
            $stmt->execute([$modul]);
            $zeile = $stmt->fetch();
            $vorhanden = $zeile !== false;
            $alt = ($vorhanden && $zeile['sperrhinweis'] !== null) ? (string) $zeile['sperrhinweis'] : null;
            $aktiv = $vorhanden ? (int) $zeile['aktiv'] : 0;
            if ($alt !== $gesehenNeu) {
                $pdo->rollBack();
                return ['ok' => false, 'fehler' => [VC_MODUL_SPERRHINWEIS_STAND_MELDUNG], 'meldung' => ''];
            }
            if ($alt === $neu) {
                $pdo->rollBack();
                return ['ok' => true, 'fehler' => [], 'meldung' => 'Der Sperr-Hinweis ist unverändert.'];
            }
            if ($vorhanden) {
                $stmt = $pdo->prepare(VC_MODUL_SQL_SPERRHINWEIS_SETZEN);
                $stmt->execute([$neu, $modul]);
                $alterWert = $aktiv;
            } else {
                $stmt = $pdo->prepare(VC_MODUL_SQL_SPERRHINWEIS_ANLEGEN);
                $stmt->execute([$modul, $neu]);
                $alterWert = null;
            }
            // Protokoll (E-25): dieselbe Transaktion wie die Aenderung.
            $stmt = $pdo->prepare(VC_MODUL_SQL_PROTOKOLL_TEXT);
            $stmt->execute([$modul, $alterWert, $aktiv, $angemeldet, $alt, $neu]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } catch (Throwable $e) {
        error_log('VC Kern Modul: Schreibfehler des Sperr-Hinweises (Details nicht protokolliert).');
        return ['ok' => false, 'fehler' => ['Der Sperr-Hinweis konnte nicht gespeichert werden.'], 'meldung' => ''];
    }
    $name = is_string($eintrag['name'] ?? null) ? $eintrag['name'] : $modul;
    return ['ok' => true, 'fehler' => [], 'meldung' => $name . ($neu === null ? ': Sperr-Hinweis entfernt.' : ': Sperr-Hinweis gespeichert.')];
}

/*
 * Liest die Sperr-Hinweise je Modul als [Kennung => ?string] (nur SELECT, Verbindung vc_web wie vc_modul_freischaltungen_lesen).
 * Rueckgabe null bei Lesefehler. $verbindung: nur fuer Tests (Attrappe).
 */
function vc_modul_sperrhinweise_lesen(?callable $verbindung = null): ?array
{
    try {
        $pdo = $verbindung !== null ? $verbindung('web-db.env') : _vc_modul_lese_verbindung();
        $zeilen = $pdo->query(VC_MODUL_SQL_SPERRHINWEISE_LESEN)->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Modul: Lesefehler der Sperr-Hinweise (Details nicht protokolliert).');
        return null;
    }
    $ergebnis = [];
    foreach ($zeilen as $zeile) {
        $ergebnis[(string) $zeile['modul']] = $zeile['sperrhinweis'] === null ? null : (string) $zeile['sperrhinweis'];
    }
    return $ergebnis;
}

/*
 * Liest die Freischaltung je Modul als [Kennung => bool]. Nur SELECT, Verbindung vc_web (web-db.env).
 * Rueckgabe null bei Lesefehler; der Aufrufer behandelt null wie "alles deaktiviert".
 * $verbindung: nur fuer Tests (Attrappe), erhaelt den Dateinamen 'web-db.env'.
 */
function vc_modul_freischaltungen_lesen(?callable $verbindung = null): ?array
{
    try {
        $pdo = $verbindung !== null ? $verbindung('web-db.env') : _vc_modul_lese_verbindung();
        $zeilen = $pdo->query('SELECT modul, aktiv FROM kern_module_freischaltung')->fetchAll();
    } catch (Throwable $e) {
        error_log('VC Kern Modul: Lesefehler der Freischaltung (Details nicht protokolliert).');
        return null;
    }
    $ergebnis = [];
    foreach ($zeilen as $zeile) {
        $ergebnis[(string) $zeile['modul']] = ((int) $zeile['aktiv']) === 1;
    }
    return $ergebnis;
}

/* Private Hilfsfunktion: Lese-Verbindung vc_web wie in vereinsdaten.php. Wirft bei Problemen eine Exception. */
function _vc_modul_lese_verbindung(): PDO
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
 * Schutz fuer Modulseiten: liefert 403 und beendet die Ausfuehrung, wenn das Modul nicht aktiv ist.
 * Modulseiten rufen diese Funktion als erste Anweisung auf. Der 403-Pfad selbst wird im Test
 * ueber vc_modul_zugriffscode() geprueft; der echte HTTP-Aufruf nur auf der Testseite.
 */
function vc_modul_seite_schuetzen(string $id): void
{
    $frei = vc_modul_freischaltungen_lesen() ?? [];
    if (vc_modul_zugriffscode(VC_MODUL_REGISTER, $frei, $id) === 200) {
        return;
    }
    http_response_code(403);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>403</title></head><body><p>Diese Seite ist nicht freigeschaltet.</p></body></html>';
    exit;
}
