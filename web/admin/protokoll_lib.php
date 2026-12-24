<?php
declare(strict_types=1);

/*
 * M2-03.4 Protokollanzeige im Adminbereich (Konzept 5.4; Abschnitt 9, Koordinator-Entscheidung 23.12.2026).
 * Nur Lesen. Die Daten kommen ueber web/kern/personen.php und web/kern/trainingszeiten.php (nur Lesen); dieses Modul hat kein SQL (Konzept 4, 5.1).
 * Angezeigt werden Bereich (Personen, Trainingszeiten), Feld, Zeitpunkt und Benutzer. Keine alten und neuen Werte, keine Personenangaben.
 */
require_once __DIR__ . '/dashboard_lib.php';

const VC_PROTOKOLL_LIMIT = 50;
const VC_PROTOKOLL_MELDUNG_LESEN = 'Das Protokoll kann gerade nicht geladen werden. Bitte später erneut versuchen.';

/* Eine Zeile der Anzeige. $quelle: 'personen' oder 'trainingszeiten'. Der Zeitpunkt bleibt roh, damit sortiert werden kann. */
function vc_protokoll_zeile(string $quelle, array $z): array
{
    return [
        'bereich' => $quelle === 'trainingszeiten' ? 'Trainingszeiten' : 'Personen',
        'feld' => vc_dashboard_feld((string) $z['feld']),
        'zeitpunkt' => (string) $z['zeitpunkt'],
        'benutzer' => (string) $z['benutzer'],
    ];
}

/*
 * Reine Logik: fuehrt beide Quellen zusammen, neueste zuerst, hoechstens VC_PROTOKOLL_LIMIT Eintraege.
 * Erwartet die Kern-Ausgabe (feld, benutzer, zeitpunkt). Werte aus der Kern-Ausgabe werden nicht uebernommen.
 * Zeitpunkt in der Rueckgabe: TT.MM.JJJJ HH:MM.
 */
function vc_protokoll_zusammenfuehren(array $personen, array $trainingszeiten): array
{
    $zeilen = [];
    foreach ($personen as $z) {
        $zeilen[] = vc_protokoll_zeile('personen', $z);
    }
    foreach ($trainingszeiten as $z) {
        $zeilen[] = vc_protokoll_zeile('trainingszeiten', $z);
    }
    usort($zeilen, static fn (array $a, array $b): int => strcmp($b['zeitpunkt'], $a['zeitpunkt']));
    $zeilen = array_slice($zeilen, 0, VC_PROTOKOLL_LIMIT);
    return array_map(static function (array $z): array {
        $z['zeitpunkt'] = vc_dashboard_zeit($z['zeitpunkt']);
        return $z;
    }, $zeilen);
}

/*
 * Alle Daten fuer die Seite. Rueckgabe: ['ok' => bool, 'eintraege' => Liste].
 * ok = false, wenn eine Quelle nicht gelesen werden konnte (null von der Kern-Funktion). Details gehen nur ins Fehlerprotokoll.
 */
function vc_protokoll_daten(): array
{
    $personen = kern_personen_protokoll_letzte(VC_PROTOKOLL_LIMIT);
    $trainingszeiten = kern_trainingszeiten_protokoll_letzte(VC_PROTOKOLL_LIMIT);
    if ($personen === null || $trainingszeiten === null) {
        return ['ok' => false, 'eintraege' => []];
    }
    return ['ok' => true, 'eintraege' => vc_protokoll_zusammenfuehren($personen, $trainingszeiten)];
}
