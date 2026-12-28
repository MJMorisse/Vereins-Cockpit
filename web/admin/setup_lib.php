<?php
declare(strict_types=1);

// Setup-Assistent im Adminbereich (M4-03, Asana 1221371282003870).
// Reine Hilfsfunktionen: Schritte, Formulare, Eingabe aus POST, Vorschau. Keine Datenbank, keine Ausgabe beim Laden.
// Schreiben laeuft nur ueber die Kern-Schnittstellen (Konzept Abschnitt 5, Punkt 2; Protokoll Abschnitt 5, Punkt 4):
//   Name und Kontakt: stammdaten_post_verarbeiten() -> kern_vereinsdaten_speichern()
//   Logo:             kern_logo_hochladen() -> kern_vereinsdaten_speichern()
//   Farben:           dw_speichern() (web/kern/gestaltung/designwerte_schnittstelle.php, DW_VEREIN_ID)
// Der Schritt Startseite speichert nichts: Link und Vorschau mit dem gespeicherten Stand.
require_once __DIR__ . '/stammdaten_lib.php';
require_once __DIR__ . '/../kern/gestaltung/DesignWerte.php';
require_once __DIR__ . '/../kern/gestaltung/DesignSpeicher.php';
require_once __DIR__ . '/../kern/gestaltung/vorschau.php';

const SETUP_SCHRITTE = [
    'name' => 'Name und Kontakt',
    'logo' => 'Logo',
    'farben' => 'Farben',
    'startseite' => 'Startseite',
];
const SETUP_STANDARD_SCHRITT = 'name';
/** Abfrage im Schritt Farben (E-38): nur die drei Vereinsfarben. Die Seitenfarben leitet die Speicherlogik daraus ab (E-37). */
const SETUP_FARBFELDER = ['vereinsfarbe_1', 'vereinsfarbe_2', 'vereinsfarbe_3'];
/** Seitenfarben, die aus den Vereinsfarben abgeleitet werden, sofern sie nicht gespeichert ueberschrieben sind (E-31, E-37). */
const SETUP_SEITENFARBEN = ['farbe_primaer', 'farbe_sekundaer', 'farbe_akzent'];
const SETUP_FARBBEZEICHNUNGEN = [
    'vereinsfarbe_1' => 'Vereinsfarbe 1 (Primärfarbe)',
    'vereinsfarbe_2' => 'Vereinsfarbe 2 (Sekundärfarbe)',
    'vereinsfarbe_3' => 'Vereinsfarbe 3 (Standard der Akzentfarbe)',
];
/** Name des Ankreuzfeldes "nicht gesetzt" je Vereinsfarbe. Ein Farbwähler kann nicht leer sein (sonst #000000). */
const SETUP_LEER_PRAEFIX = 'leer_';
/** Anzeige im Farbwähler, wenn die Farbe nicht gesetzt ist. Wird nur angezeigt, nicht gespeichert. */
const SETUP_FARBE_LEER_ANZEIGE = '#ffffff';
const SETUP_MELDUNG_FARBEN_HINWEIS = 'Ist Vereinsfarbe 1 nicht gesetzt, übernimmt die gewählte Vorlage ihre Startwerte. Eine nicht gesetzte Farbe wird nicht als Schwarz gespeichert.';

const SETUP_MELDUNG_LESEN = 'Die Vereinsdaten können gerade nicht geladen werden. Bitte später erneut versuchen.';
const SETUP_MELDUNG_DESIGN_LESEN = 'Die Designwerte können gerade nicht geladen werden. Bitte später erneut versuchen.';
const SETUP_MELDUNG_LOGO_STAND_FEHLT = 'Der Stand des Logos fehlt. Bitte laden Sie die Seite neu.';
const SETUP_MELDUNG_LOGO_GESPEICHERT = 'Das Logo wurde gespeichert.';
const SETUP_MELDUNG_FARBEN_STAND_FEHLT = 'Der Stand der Designwerte fehlt. Es wurde nichts gespeichert. Bitte laden Sie die Seite neu.';
const SETUP_MELDUNG_FARBEN_GESPEICHERT = 'Die Designwerte wurden gespeichert.';
const SETUP_MELDUNG_KONTRAST = 'Hinweis zum Kontrast: ';
const SETUP_MELDUNG_LOGO_HINWEIS = 'Erlaubt sind PNG, JPG und WebP, höchstens 2 MB. SVG ist nicht erlaubt.';
const SETUP_MELDUNG_STARTSEITE_KEIN_SPEICHERN = 'Dieser Schritt speichert nichts. Die Vorschau zeigt den gespeicherten Stand.';
const SETUP_MELDUNG_VORSCHAU = 'Die Vorschau kann mit diesen Werten nicht erzeugt werden.';
const SETUP_MELDUNG_VORSCHAU_LESEN = 'Die Vorschau kann gerade nicht erstellt werden, weil die gespeicherten Werte nicht gelesen werden konnten. Bitte später erneut versuchen.';
const SETUP_BEISPIELNAME = 'Beispielverein';

/** Schritt aus der Adresse. Unbekannte oder fehlende Angabe ergibt den Standardschritt. */
function setup_schritt(?string $angefragt): string
{
    if ($angefragt !== null && array_key_exists($angefragt, SETUP_SCHRITTE)) {
        return $angefragt;
    }
    return SETUP_STANDARD_SCHRITT;
}

/** Meldungen als Absaetze, escaped. */
function setup_meldungen_html(array $meldungen): string
{
    $h = '';
    foreach ($meldungen as $m) {
        $h .= '<p role="status">' . stammdaten_esc((string) $m) . "</p>\n";
    }
    return $h;
}

/** Schritt-Leiste: der aktuelle Schritt ohne Link, die anderen mit Link. */
function setup_navigation_html(string $aktuell): string
{
    $h = "<nav aria-label=\"Schritte\">\n<ol>\n";
    foreach (SETUP_SCHRITTE as $schluessel => $titel) {
        if ($schluessel === $aktuell) {
            $h .= '<li><strong aria-current="step">' . stammdaten_esc($titel) . "</strong></li>\n";
        } else {
            $h .= '<li><a href="setup.php?schritt=' . $schluessel . '">' . stammdaten_esc($titel) . "</a></li>\n";
        }
    }
    return $h . "</ol>\n</nav>\n";
}

/**
 * Werte und Stand aus den gelesenen Vereinsdaten. null = Lesefehler: leere Felder.
 * @param array<string,string>|null $vd
 * @return array{werte: array<string,string>, stand: array<string,?string>}
 */
function setup_name_daten(?array $vd): array
{
    $vd = $vd ?? [];
    $werte = [];
    foreach (STAMMDATEN_FELDER as $feld) {
        $werte[$feld] = (string) ($vd[$feld] ?? '');
    }
    return ['werte' => $werte, 'stand' => stammdaten_stand_aus_werten($vd)];
}

/**
 * Formular Name und Kontakt. Felder und Stand-Felder wie in stammdaten.php, Absendeziel ist dieser Schritt.
 * Pflicht: Name. Dazu mindestens E-Mail oder Telefon (E-06).
 * @param array<string,string> $werte
 * @param array<string,?string> $stand
 * @param list<string> $meldungen
 */
function setup_name_formular_html(array $werte, array $stand, string $token, array $meldungen): string
{
    $h = setup_meldungen_html($meldungen);
    $h .= '<p>Pflicht ist der Name des Vereins. Außerdem brauchen Sie mindestens eine Kontaktmöglichkeit: E-Mail oder Telefon.</p>' . "\n";
    $h .= '<form method="post" action="setup.php?schritt=name" novalidate>' . "\n";
    $h .= '  <input type="hidden" name="csrf_token" value="' . stammdaten_esc($token) . '">' . "\n";
    foreach (STAMMDATEN_FELDER as $feld) {
        $h .= '  <input type="hidden" name="stand_' . $feld . '" value="' . stammdaten_esc((string) ($stand[$feld] ?? '')) . '">' . "\n";
    }
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('name')) . ' <input type="text" name="name" maxlength="100" value="'
        . stammdaten_esc($werte['name'] ?? '') . '"></label>' . "\n";
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('kontakt_email')) . ' <input type="email" name="kontakt_email" maxlength="254" value="'
        . stammdaten_esc($werte['kontakt_email'] ?? '') . '"></label>' . "\n";
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('kontakt_telefon')) . ' <input type="tel" name="kontakt_telefon" maxlength="30" value="'
        . stammdaten_esc($werte['kontakt_telefon'] ?? '') . '"></label>' . "\n";
    $h .= stammdaten_auswirkung_html(stammdaten_geaendert($werte, $stand));
    $h .= '  <button type="submit">Speichern</button>' . "\n";
    return $h . "</form>\n";
}

/**
 * Logo-Schritt: aktuelles Logo (falls vorhanden), Auswirkung, Upload-Formular.
 * Die Pruefung der Datei (PNG, JPG, WebP, hoechstens 2 MB, kein SVG) macht kern_logo_pruefen() in web/kern/logo.php.
 */
function setup_logo_html(string $token, string $stand, array $meldungen): string
{
    $h = setup_meldungen_html($meldungen);
    if ($stand !== '') {
        $h .= "<section>\n<h2>Aktuelles Logo</h2>\n";
        $h .= '<img src="../logo_anzeigen.php" alt="Vereinslogo" width="240">' . "\n</section>\n";
    } else {
        $h .= "<p>Es ist noch kein Logo hinterlegt.</p>\n";
    }
    $h .= "<section>\n<h2>Auswirkung</h2>\n<p>Ein neues Logo ersetzt das bisherige. Es erscheint an folgender Stelle:</p>\n<ul>\n";
    foreach (kern_vereinsdaten_auswirkungen(['logo_pfad']) as $stelle) {
        $h .= '<li>' . stammdaten_esc($stelle) . "</li>\n";
    }
    $h .= "</ul>\n</section>\n";
    $h .= '<form method="post" action="setup.php?schritt=logo" enctype="multipart/form-data">' . "\n";
    $h .= '  <input type="hidden" name="csrf_token" value="' . stammdaten_esc($token) . '">' . "\n";
    $h .= '  <input type="hidden" name="stand_logo_pfad" value="' . stammdaten_esc($stand) . '">' . "\n";
    $h .= '  <label>Logo-Datei <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label>' . "\n";
    $h .= '  <p>' . stammdaten_esc(SETUP_MELDUNG_LOGO_HINWEIS) . "</p>\n";
    $h .= '  <button type="submit">Hochladen</button>' . "\n";
    return $h . "</form>\n";
}

/**
 * Eingabe fuer dw_speichern(): die Farben aus dem Formular (fehlt eine Farbe, gilt der Stand), alle anderen Designwerte aus dem Stand.
 * So enthaelt die Eingabe alle Schluessel, die DesignSpeicher verlangt.
 * Vorlage: wird als design uebernommen, wenn $design nicht null ist (E-38). Sonst fehlt der Schluessel,
 * und DesignSpeicher behaelt den gespeicherten Wert.
 * @param array<array-key,mixed> $post
 * @param array<string,string> $stand
 * @return array<string,string>
 */
function setup_farben_eingabe(array $post, array $stand, ?string $design = null): array
{
    $eingabe = [];
    foreach (array_keys(DesignWerte::STANDARD) as $schluessel) {
        if (in_array($schluessel, SETUP_FARBFELDER, true)) {
            // Ankreuzfeld "nicht gesetzt" hat Vorrang: der Wert ist dann leer, nicht #000000 (E-38).
            if (($post[SETUP_LEER_PRAEFIX . $schluessel] ?? null) === '1') {
                $eingabe[$schluessel] = '';
                continue;
            }
            // Fehlt das Feld oder ist es kein Text, gilt der Stand.
            $wert = $post[$schluessel] ?? null;
            $eingabe[$schluessel] = is_string($wert) ? $wert : (string) ($stand[$schluessel] ?? '');
        } else {
            $eingabe[$schluessel] = (string) ($stand[$schluessel] ?? '');
        }
    }
    if ($design !== null) {
        $eingabe[DesignWerte::DESIGN_SCHLUESSEL] = $design;
    }
    return $eingabe;
}

/**
 * Stand der Designwerte aus dem Formular. Alle Schluessel muessen als Text vorhanden sein, sonst null.
 * @param array<array-key,mixed> $post
 * @return array<string,string>|null
 */
function setup_farben_stand_aus_post(array $post): ?array
{
    $stand = [];
    foreach (array_keys(DesignWerte::STANDARD) as $schluessel) {
        $wert = $post['stand_' . $schluessel] ?? null;
        if (!is_string($wert) || strlen($wert) > 64) {
            return null;
        }
        $stand[$schluessel] = $wert;
    }
    return $stand;
}

/**
 * Pruefung vor der Vorschau, ohne Speichern. Fehler blockieren die Vorschau; Kontrastwarnungen nicht (E-17).
 * Wirksamer Wert wie auf der Live-Seite (E-31): Eine Seitenfarbe mit Markierung 'override' bleibt beim gespeicherten Wert
 * (aus $eingabe, dem Stand). Alle anderen Seitenfarben werden aus den Vereinsfarben 1 bis 3 abgeleitet (E-37, E-36).
 * Ist Vereinsfarbe 1 leer, gelten die Startwerte der Vorlage. Fehlt eine Markierung, gilt 'abgeleitet'.
 * Uebernahmen (E-37, E-38) wie beim Speichern (E-31): DesignSpeicher::uebernahmenAnwenden() mit den gespeicherten Rohwerten $dbRoh.
 * Sie laufen nur bei geaenderten Stilfeldern. Eine Uebernahme leert die alte Seitenfarbe, sie gilt danach als abgeleitet.
 * Das Feld design (aus dem Formular) gehoert nicht zur Farbpruefung und wird entfernt.
 * @param array<string,string> $eingabe
 * @param array<string,string> $markierungen Farbschluessel => DesignSpeicher::MARKIERUNG_*
 * @param array<string,string> $dbRoh gespeicherte Rohwerte (DesignSpeicher::ladeMarkierungen()['roh']); leer = keine Uebernahme
 * @return array{werte: ?array<string,string>, fehler: list<string>, warnungen: list<string>}
 */
function setup_farben_pruefen(array $eingabe, string $design = '', array $markierungen = [], array $dbRoh = []): array
{
    unset($eingabe[DesignWerte::DESIGN_SCHLUESSEL]);
    // Uebernahmen (E-37, E-38) wie beim Speichern (E-31): dieselbe Funktion mit derselben Bedingung (mindestens ein geaendertes Stilfeld).
    // Vergleich gegen die gespeicherten Werte, weil setup.php den gesehenen Stand nicht an diese Funktion weitergibt.
    $stand = DesignSpeicher::stilAusRoh($dbRoh);
    $vorab = DesignWerte::pruefe(array_diff_key($eingabe, array_flip(SETUP_SEITENFARBEN)));
    if ($vorab['fehler'] !== []) {
        $fehler = [];
        foreach ($vorab['fehler'] as $schluessel => $text) {
            $fehler[] = $schluessel . ': ' . $text;
        }
        return ['werte' => null, 'fehler' => $fehler, 'warnungen' => []];
    }
    $neuStil = array_merge($stand, $vorab['werte']);
    $vomBenutzer = array_column(DesignSpeicher::aenderungen($stand, $neuStil), 'schluessel');
    $uebernahme = DesignSpeicher::uebernahmenAnwenden($dbRoh, $neuStil, $vomBenutzer);
    foreach (array_merge($uebernahme['uebernommen'], $uebernahme['geleert']) as $schluessel) {
        $eingabe[$schluessel] = $uebernahme['neu'][$schluessel];
    }
    $geleert = $uebernahme['geleert'];
    // Override: der gespeicherte Wert (Stand) bleibt, solange er nicht geleert wurde. Abgeleitete Seitenfarben kommen nicht aus der Eingabe.
    $overrides = [];
    foreach (SETUP_SEITENFARBEN as $schluessel) {
        if (!in_array($schluessel, $geleert, true) && ($markierungen[$schluessel] ?? '') === DesignSpeicher::MARKIERUNG_OVERRIDE && is_string($eingabe[$schluessel] ?? null)) {
            $overrides[$schluessel] = $eingabe[$schluessel];
        }
        unset($eingabe[$schluessel]);
    }
    $pruefung = DesignWerte::pruefe($eingabe + $overrides, $design);
    if ($pruefung['fehler'] !== []) {
        $fehler = [];
        foreach ($pruefung['fehler'] as $schluessel => $text) {
            $fehler[] = $schluessel . ': ' . $text;
        }
        return ['werte' => null, 'fehler' => $fehler, 'warnungen' => []];
    }
    $werte = DesignWerte::vervollstaendigen($pruefung['werte']);
    // Abgeleitete Seitenfarben aus den Vereinsfarben (E-37). Vorlage ('' = keine) bestimmt die Startwerte bei leerer Vereinsfarbe 1.
    $abgeleitet = Templates::basis($design === '' ? null : $design, $werte);
    foreach (SETUP_SEITENFARBEN as $schluessel) {
        $werte[$schluessel] = array_key_exists($schluessel, $overrides)
            ? $pruefung['werte'][$schluessel]
            : $abgeleitet[$schluessel];
    }
    return [
        'werte' => $werte,
        'fehler' => [],
        'warnungen' => array_values($pruefung['warnungen']),
    ];
}

/**
 * Vorschau der Startseite mit den gegebenen Werten. Speichert nichts. Ohne Name: Beispielname.
 * @param array<string,string> $werte
 */
function setup_vorschau_html(array $werte, ?string $name): string
{
    $anzeigename = ($name !== null && trim($name) !== '') ? $name : SETUP_BEISPIELNAME;
    try {
        return vc_designvorschau_html($werte, $anzeigename);
    } catch (Throwable $e) {
        return '<p role="alert">' . stammdaten_esc(SETUP_MELDUNG_VORSCHAU) . "</p>\n";
    }
}

/**
 * Formular Farben. Farbfelder sind Farbwaehler (#RRGGBB). Die uebrigen Designwerte bleiben als verstecktes Feld erhalten.
 * @param array<string,string> $werte angezeigte Werte
 * @param array<string,string> $stand Stand beim Oeffnen (alle Designwerte)
 * @param list<string> $meldungen
 */
function setup_farben_html(array $werte, array $stand, string $token, array $meldungen, ?string $vorschau): string
{
    $h = setup_meldungen_html($meldungen);
    if ($vorschau !== null) {
        $h .= "<section>\n<h2>Vorschau der Startseite</h2>\n" . $vorschau . "\n</section>\n";
    }
    $h .= "<section>\n<h2>Auswirkung</h2>\n<ul>\n";
    foreach (DesignSpeicher::auswirkungen(SETUP_FARBFELDER) as $text) {
        $h .= '<li>' . stammdaten_esc($text) . "</li>\n";
    }
    $h .= "</ul>\n</section>\n";
    $h .= '<p>' . stammdaten_esc(SETUP_MELDUNG_FARBEN_HINWEIS) . "</p>\n";
    $h .= '<form method="post" action="setup.php?schritt=farben" novalidate>' . "\n";
    $h .= '  <input type="hidden" name="csrf_token" value="' . stammdaten_esc($token) . '">' . "\n";
    foreach (array_keys(DesignWerte::STANDARD) as $schluessel) {
        $h .= '  <input type="hidden" name="stand_' . $schluessel . '" value="' . stammdaten_esc((string) ($stand[$schluessel] ?? '')) . "\">\n";
    }
    foreach (SETUP_FARBFELDER as $schluessel) {
        $gesetzt = (string) ($werte[$schluessel] ?? '');
        $h .= '  <label>' . stammdaten_esc(SETUP_FARBBEZEICHNUNGEN[$schluessel]) . ' <input type="color" name="' . $schluessel . '" value="'
            . stammdaten_esc($gesetzt !== '' ? $gesetzt : SETUP_FARBE_LEER_ANZEIGE) . "\"></label>\n";
        $h .= '  <label><input type="checkbox" name="' . SETUP_LEER_PRAEFIX . $schluessel . '" value="1"'
            . ($gesetzt === '' ? ' checked' : '') . '> nicht gesetzt</label>' . "\n";
    }
    foreach (array_keys(DesignWerte::STANDARD) as $schluessel) {
        if (!in_array($schluessel, SETUP_FARBFELDER, true)) {
            $h .= '  <input type="hidden" name="' . $schluessel . '" value="' . stammdaten_esc((string) ($stand[$schluessel] ?? '')) . "\">\n";
        }
    }
    $h .= '  <button type="submit" name="aktion" value="vorschau">Vorschau aktualisieren</button>' . "\n";
    $h .= '  <button type="submit" name="aktion" value="speichern">Farben speichern</button>' . "\n";
    return $h . "</form>\n";
}

/**
 * Schritt Startseite: Link und Vorschau mit dem gespeicherten Stand. Keine Eingabe, kein Speichern.
 * @param array<string,string>|null $designwerte gespeicherte Werte; null = Lesefehler
 */
function setup_startseite_html(?array $designwerte, ?string $name, array $meldungen): string
{
    $h = setup_meldungen_html($meldungen);
    $h .= '<p>' . stammdaten_esc(SETUP_MELDUNG_STARTSEITE_KEIN_SPEICHERN) . "</p>\n";
    $h .= '<p><a href="../index.php" target="_blank" rel="noopener">Startseite öffnen</a> (öffnet die öffentliche Seite in einem neuen Fenster)</p>' . "\n";
    if ($designwerte === null) {
        return $h . '<p>Die Vorschau ist gerade nicht verfügbar.</p>' . "\n";
    }
    $h .= "<section>\n<h2>Vorschau</h2>\n";
    $h .= setup_vorschau_html(DesignWerte::vervollstaendigen($designwerte), $name);
    return $h . "\n</section>\n";
}
