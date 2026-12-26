<?php
declare(strict_types=1);

// Stammdaten im Adminbereich: Name, Kontakt-E-Mail, Kontakt-Telefon.
// Reine Hilfsfunktionen (Stand, Validierung, Ablauf, Formular). Keine Datenbank, keine Ausgabe beim Laden.
// Lesen und Speichern laufen ausschliesslich ueber die Kern-Schnittstelle web/kern/vereinsdaten.php.
require_once __DIR__ . '/../kern/vereinsdaten.php';

const STAMMDATEN_FELDER = ['name', 'kontakt_email', 'kontakt_telefon'];
const STAMMDATEN_MAX_STAND_BYTES = 1024;
const STAMMDATEN_MELDUNG_STAND_FEHLT = 'Der Stand der Vereinsdaten fehlt. Es wurde nichts gespeichert. Bitte laden Sie die Seite neu.';
const STAMMDATEN_MELDUNG_KONTAKT_FEHLT = 'Bitte geben Sie mindestens eine Kontaktmöglichkeit an: E-Mail oder Telefon.';
const STAMMDATEN_MELDUNG_KEINE_AENDERUNG = 'Keine Änderung: Die Angaben sind unverändert. Es wurde nichts gespeichert.';
const STAMMDATEN_MELDUNG_GESPEICHERT = 'Die Vereinsdaten wurden gespeichert.';
const STAMMDATEN_HINWEIS_KONFLIKT = 'Ihre Eingabe bleibt im Formular. Der Stand wurde auf den aktuellen Wert gesetzt. Bitte prüfen Sie Ihre Änderung und speichern Sie erneut.';

/** Escaped Text fuer HTML. */
function stammdaten_esc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/** Anzeigename eines Feldes. */
function stammdaten_bezeichnung(string $feld): string
{
    switch ($feld) {
        case 'name':
            return 'Name des Vereins';
        case 'kontakt_email':
            return 'Kontakt-E-Mail';
        case 'kontakt_telefon':
            return 'Kontakt-Telefon';
    }
    return $feld;
}

/**
 * Liest die Formularwerte aus POST. Fehlende oder keine Text-Angaben werden zu ''.
 * Die eigentliche Pruefung passiert in stammdaten_pruefen() und in der Kern-Schnittstelle.
 */
function stammdaten_werte_aus_post(array $post): array
{
    $werte = [];
    foreach (STAMMDATEN_FELDER as $feld) {
        $wert = $post[$feld] ?? '';
        $werte[$feld] = is_string($wert) ? $wert : '';
    }
    return $werte;
}

/**
 * Liest den Stand (Werte beim Oeffnen des Formulars) aus POST.
 * Gibt null zurueck, wenn ein Stand-Feld fehlt, kein Text ist oder zu lang ist.
 * Leer wird zu null (wie in der Datenbank: NULL und leer gelten als gleicher Stand).
 *
 * @return array<string,?string>|null
 */
function stammdaten_stand_aus_post(array $post): ?array
{
    $stand = [];
    foreach (STAMMDATEN_FELDER as $feld) {
        $wert = $post['stand_' . $feld] ?? null;
        if (!is_string($wert) || strlen($wert) > STAMMDATEN_MAX_STAND_BYTES) {
            return null;
        }
        $stand[$feld] = $wert === '' ? null : $wert;
    }
    return $stand;
}

/**
 * Baut den Stand aus den Werten, die kern_vereinsdaten_lesen() liefert.
 * Fehlende Schluessel werden zu null.
 *
 * @param array<string,mixed> $vd
 * @return array<string,?string>
 */
function stammdaten_stand_aus_werten(array $vd): array
{
    $stand = [];
    foreach (STAMMDATEN_FELDER as $feld) {
        $wert = $vd[$feld] ?? null;
        $stand[$feld] = ($wert === null || $wert === '') ? null : (string) $wert;
    }
    return $stand;
}

/**
 * Welche Felder hat der Benutzer gegenueber dem Stand geaendert?
 * Verglichen wird der getrimmte Eingabewert mit dem Stand ('' und fehlend gelten als gleich).
 * Rueckgabe: Liste der Feldnamen in der Reihenfolge von STAMMDATEN_FELDER. Leer = nichts geaendert.
 *
 * @param array<string,string> $werte
 * @param array<string,?string> $stand
 * @return list<string>
 */
function stammdaten_geaendert(array $werte, array $stand): array
{
    $geaendert = [];
    foreach (STAMMDATEN_FELDER as $feld) {
        $neu = trim((string) ($werte[$feld] ?? ''));
        $alt = (string) ($stand[$feld] ?? '');
        if ($neu !== $alt) {
            $geaendert[] = $feld;
        }
    }
    return $geaendert;
}

/**
 * Validierung vor dem Speichern. Gibt eine Liste verstaendlicher Meldungen zurueck (leer = gueltig).
 * Name, E-Mail und Telefon-Format werden von der Kern-Pruefung geprueft (nicht leer, Laenge, Zeichen, filter_var).
 * Kontakt-Pflicht (E-06, Entscheidung 17.12.2026): mindestens E-Mail oder Telefon muss gefuellt sein.
 *
 * @param array<string,string> $werte
 * @return list<string>
 */
function stammdaten_pruefen(array $werte): array
{
    $fehler = kern_vereinsdaten_pruefen($werte)['fehler'];
    $email = trim((string) ($werte['kontakt_email'] ?? ''));
    $telefon = trim((string) ($werte['kontakt_telefon'] ?? ''));
    if ($email === '' && $telefon === '') {
        $fehler[] = STAMMDATEN_MELDUNG_KONTAKT_FEHLT;
    }
    return $fehler;
}

/**
 * Ablauf nach dem Absenden. Die CSRF-Pruefung hat der Aufrufer bereits gemacht.
 * Reihenfolge: Stand lesen, pruefen, Aenderung feststellen, erst dann speichern.
 * Ohne Aenderung wird das Speichern nicht aufgerufen (kein Protokolleintrag, keine Erfolgsmeldung).
 * Das Speichern wird als Callable uebergeben (Schnittstelle kern_vereinsdaten_speichern in der Seite),
 * damit der Ablauf ohne Datenbank testbar ist.
 *
 * Rueckgabe:
 *   meldungen    list<string>
 *   werte        array|null  eingegebene Werte; null = Seite laedt die Werte aus der Datenbank
 *   stand        array|null  Stand fuer das Formular; null = Seite laedt den Stand aus der Datenbank
 *   gespeichert  array|null  nur nach Erfolg: die gespeicherten Werte
 *
 * @param callable(array,string,array):array $speichern
 * @return array{meldungen:list<string>, werte:?array, stand:?array, gespeichert:?array}
 */
function stammdaten_post_verarbeiten(array $post, string $benutzer, callable $speichern): array
{
    $werte = stammdaten_werte_aus_post($post);
    $stand = stammdaten_stand_aus_post($post);

    if ($stand === null) {
        // Ohne vollstaendigen Stand wird nichts geschrieben (Konzept 5, Punkt 5).
        return ['meldungen' => [STAMMDATEN_MELDUNG_STAND_FEHLT], 'werte' => $werte, 'stand' => null, 'gespeichert' => null];
    }

    $fehler = stammdaten_pruefen($werte);
    if ($fehler !== []) {
        // Eingaben bleiben im Formular, nichts wird geschrieben.
        return ['meldungen' => $fehler, 'werte' => $werte, 'stand' => $stand, 'gespeichert' => null];
    }

    if (stammdaten_geaendert($werte, $stand) === []) {
        // Keine Aenderung: kein Schreibversuch, kein Protokoll.
        return ['meldungen' => [STAMMDATEN_MELDUNG_KEINE_AENDERUNG], 'werte' => $werte, 'stand' => $stand, 'gespeichert' => null];
    }

    $ergebnis = $speichern($werte, $benutzer, $stand);
    if (($ergebnis['ok'] ?? false) === true) {
        return ['meldungen' => [STAMMDATEN_MELDUNG_GESPEICHERT], 'werte' => null, 'stand' => null, 'gespeichert' => $werte];
    }

    $meldungen = is_array($ergebnis['fehler'] ?? null) ? $ergebnis['fehler'] : ['Die Vereinsdaten konnten nicht gespeichert werden.'];

    if (($ergebnis['konflikt'] ?? false) === true) {
        // Eigene Eingabe bleibt. Der Stand wird auf den aktuellen Wert gesetzt, damit erneut gespeichert werden kann.
        $meldungen[] = STAMMDATEN_HINWEIS_KONFLIKT;
        $neuerStand = isset($ergebnis['alt']) && is_array($ergebnis['alt']) ? stammdaten_stand_aus_werten($ergebnis['alt']) : null;
        return ['meldungen' => $meldungen, 'werte' => $werte, 'stand' => $neuerStand, 'gespeichert' => null];
    }

    return ['meldungen' => $meldungen, 'werte' => $werte, 'stand' => $stand, 'gespeichert' => null];
}

/**
 * Auswirkung (Konzept 5, Punkt 3): steht dauerhaft direkt vor dem Speichern-Knopf.
 * Je Feld die Stellen auf der Startseite. Geaenderte Felder (gegenueber dem Stand) sind zusaetzlich markiert.
 *
 * @param list<string> $geaendert
 */
function stammdaten_auswirkung_html(array $geaendert): string
{
    $h = "<section>\n<h2>Auswirkung</h2>\n";
    $h .= "<p>So wirkt sich jedes Feld auf der Startseite aus. Geänderte Felder sind markiert.</p>\n<ul>\n";
    foreach (STAMMDATEN_FELDER as $feld) {
        $markierung = in_array($feld, $geaendert, true) ? ' <strong>(geändert)</strong>' : '';
        foreach (kern_vereinsdaten_auswirkungen([$feld]) as $stelle) {
            $h .= '<li>' . stammdaten_esc(stammdaten_bezeichnung($feld)) . ' – ' . stammdaten_esc($stelle) . $markierung . "</li>\n";
        }
    }
    $h .= "</ul>\n</section>\n";
    return $h;
}

/**
 * Baut den Inhalt der Stammdaten-Seite (Meldungen, Gespeichert, Formular mit Auswirkung).
 * Kein vollstaendiges HTML-Dokument; die Seite umschliesst den Inhalt.
 * Ohne JavaScript nutzbar. Alle Werte werden escaped.
 *
 * @param array<string,string> $werte    angezeigte Formularwerte
 * @param array<string,?string> $stand   Stand beim Oeffnen (wird als verstecktes Feld mitgeschickt)
 * @param list<string> $meldungen        Meldungen fuer den Benutzer
 * @param array<string,string>|null $gespeichert  gespeicherte Werte nach Erfolg, sonst null
 */
function stammdaten_formular_html(array $werte, array $stand, string $token, array $meldungen, ?array $gespeichert = null): string
{
    $h = '';

    foreach ($meldungen as $m) {
        $h .= '<p>' . stammdaten_esc((string) $m) . "</p>\n";
    }

    if ($gespeichert !== null) {
        $h .= "<section>\n<h2>Gespeicherte Werte</h2>\n<ul>\n";
        foreach (STAMMDATEN_FELDER as $feld) {
            $text = (string) ($gespeichert[$feld] ?? '');
            $anzeige = $text === '' ? '(leer)' : $text;
            $h .= '<li>' . stammdaten_esc(stammdaten_bezeichnung($feld)) . ': ' . stammdaten_esc($anzeige) . "</li>\n";
        }
        $h .= "</ul>\n</section>\n";
    }

    $geaendert = stammdaten_geaendert($werte, $stand);

    $h .= '<form method="post" action="stammdaten.php" novalidate>' . "\n";
    $h .= '  <input type="hidden" name="csrf_token" value="' . stammdaten_esc($token) . '">' . "\n";
    foreach (STAMMDATEN_FELDER as $feld) {
        $standWert = (string) ($stand[$feld] ?? '');
        $h .= '  <input type="hidden" name="stand_' . $feld . '" value="' . stammdaten_esc($standWert) . '">' . "\n";
    }
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('name')) . ' <input type="text" name="name" maxlength="100" value="'
        . stammdaten_esc((string) ($werte['name'] ?? '')) . '"></label>' . "\n";
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('kontakt_email')) . ' <input type="email" name="kontakt_email" maxlength="254" value="'
        . stammdaten_esc((string) ($werte['kontakt_email'] ?? '')) . '"></label>' . "\n";
    $h .= '  <label>' . stammdaten_esc(stammdaten_bezeichnung('kontakt_telefon')) . ' <input type="tel" name="kontakt_telefon" maxlength="30" value="'
        . stammdaten_esc((string) ($werte['kontakt_telefon'] ?? '')) . '"></label>' . "\n";
    $h .= stammdaten_auswirkung_html($geaendert);
    $h .= '  <button type="submit">Speichern</button>' . "\n";
    $h .= "</form>\n";

    return $h;
}
