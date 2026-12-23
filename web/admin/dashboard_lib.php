<?php
declare(strict_types=1);

/*
 * M2-04 Dashboard (Adminbereich, Startseite nach der Anmeldung). Nur Lesen.
 * Alle Daten kommen ueber die Schnittstellen der Besitzer (web/kern/*.php); dieses Modul hat kein SQL (Konzept 4, 5.1).
 * Angezeigt werden Bereich, Feld, Zeitpunkt und Benutzer. Keine Werte und keine Personenangaben.
 */
require_once __DIR__ . '/../kern/vereinsdaten.php';
require_once __DIR__ . '/../kern/seitentexte.php';
require_once __DIR__ . '/../kern/personen.php';
require_once __DIR__ . '/../kern/mannschaften.php';
require_once __DIR__ . '/../kern/trainingszeiten.php';

const VC_DASHBOARD_LIMIT = 10;

const VC_DASHBOARD_BEREICHE_NAMEN = [
    'vereinsdaten' => 'Vereinsangaben',
    'seitentexte' => 'Seitentexte',
    'personen' => 'Personen und Mannschaften',
    'mannschaften' => 'Mannschaften',
    'trainingszeiten' => 'Trainingszeiten',
];

const VC_DASHBOARD_FELDER = [
    'name' => 'Name',
    'logo_pfad' => 'Logo',
    'kontakt_email' => 'Kontakt-E-Mail',
    'kontakt_telefon' => 'Kontakt-Telefon',
    'titel' => 'Titel',
    'text' => 'Text',
    'vorname' => 'Vorname',
    'nachname' => 'Nachname',
    'email' => 'E-Mail',
    'telefon' => 'Telefon',
    'mitgliedsstatus' => 'Mitgliedsstatus',
    'mannschaft' => 'Zuordnung zu einer Mannschaft',
    'wochentag' => 'Wochentag',
    'beginn' => 'Beginn',
    'ende' => 'Ende',
    'ort' => 'Ort',
    'mannschaft_id' => 'Mannschaft',
    'archiviert_am' => 'Archiv',
];

const VC_DASHBOARD_SEITEN = [
    'impressum' => 'Impressum',
    'datenschutz' => 'Datenschutzerklärung',
    'kontakt' => 'Kontakt',
];

/* Feldname als Anzeigetext. Unbekannte Felder erscheinen als "Angabe". */
function vc_dashboard_feld(string $feld): string
{
    return VC_DASHBOARD_FELDER[$feld] ?? 'Angabe';
}

/* Eine Zeile der Liste. $zeitpunkt bleibt hier roh, damit sortiert werden kann. */
function vc_dashboard_zeile(string $quelle, array $z): array
{
    if ($quelle === 'vereinsdaten') {
        $bereich = 'Vereinsangaben';
        $was = vc_dashboard_feld((string) $z['schluessel']);
    } elseif ($quelle === 'seitentexte') {
        $bereich = 'Seitentexte';
        $seite = VC_DASHBOARD_SEITEN[(string) $z['schluessel']] ?? 'Seite';
        $was = $seite . ': ' . vc_dashboard_feld((string) $z['feld']);
    } elseif ($quelle === 'personen') {
        $feld = (string) $z['feld'];
        $bereich = $feld === 'mannschaft' ? 'Mannschaften' : 'Personen';
        $was = vc_dashboard_feld($feld);
    } elseif ($quelle === 'mannschaften') {
        $bereich = 'Mannschaften';
        $was = vc_dashboard_feld((string) $z['feld']);
    } else {
        $bereich = 'Trainingszeiten';
        $was = vc_dashboard_feld((string) $z['feld']);
    }
    return [
        'bereich' => $bereich,
        'was' => $was,
        'zeitpunkt' => (string) $z['zeitpunkt'],
        'benutzer' => (string) $z['benutzer'],
    ];
}

/* Zeitpunkt fuer die Anzeige (TT.MM.JJJJ HH:MM). Nicht lesbare Werte bleiben unveraendert. */
function vc_dashboard_zeit(string $wert): string
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $wert);
    return $d === false ? $wert : $d->format('d.m.Y H:i');
}

/*
 * Alle Dashboard-Daten. Rueckgabe:
 *   aenderungen: Liste der letzten Aenderungen, neueste zuerst (Zeitpunkt als Anzeigetext).
 *   lesefehler:  Schluessel der Bereiche (VC_DASHBOARD_BEREICHE_NAMEN), die gerade nicht geladen werden konnten.
 *   anzahl:      personen, mannschaften (nur aktive), trainingszeiten (nur aktive); null = Lesefehler.
 */
function vc_dashboard_daten(): array
{
    $quellen = [
        'vereinsdaten' => kern_vereinsdaten_protokoll_letzte(VC_DASHBOARD_LIMIT),
        'seitentexte' => kern_seitentexte_protokoll_letzte(VC_DASHBOARD_LIMIT),
        'personen' => kern_personen_protokoll_letzte(VC_DASHBOARD_LIMIT),
        'mannschaften' => kern_mannschaften_protokoll_letzte(VC_DASHBOARD_LIMIT),
        'trainingszeiten' => kern_trainingszeiten_protokoll_letzte(VC_DASHBOARD_LIMIT),
    ];

    $zeilen = [];
    $lesefehler = [];
    foreach ($quellen as $quelle => $eintraege) {
        if ($eintraege === null) {
            $lesefehler[] = $quelle;
            continue;
        }
        foreach ($eintraege as $eintrag) {
            $zeilen[] = vc_dashboard_zeile($quelle, $eintrag);
        }
    }

    usort($zeilen, static fn (array $a, array $b): int => strcmp($b['zeitpunkt'], $a['zeitpunkt']));
    $zeilen = array_slice($zeilen, 0, VC_DASHBOARD_LIMIT);
    $zeilen = array_map(static function (array $z): array {
        $z['zeitpunkt'] = vc_dashboard_zeit($z['zeitpunkt']);
        return $z;
    }, $zeilen);

    return [
        'aenderungen' => $zeilen,
        'lesefehler' => $lesefehler,
        'anzahl' => [
            'personen' => kern_personen_anzahl(),
            'mannschaften' => kern_mannschaften_anzahl(true),
            'trainingszeiten' => kern_trainingszeiten_anzahl(),
        ],
    ];
}
