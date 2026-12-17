<?php
declare(strict_types=1);

// Stammdaten im Adminbereich: Name, Kontakt-E-Mail, Kontakt-Telefon.
// Reine Hilfsfunktionen (Stand, Validierung, Formular). Keine Datenbank, keine Ausgabe beim Laden.
// Lesen und Speichern laufen ausschliesslich ueber die Kern-Schnittstelle web/kern/vereinsdaten.php.
require_once __DIR__ . '/../kern/vereinsdaten.php';

const STAMMDATEN_FELDER = ['name', 'kontakt_email', 'kontakt_telefon'];
const STAMMDATEN_MAX_STAND_BYTES = 1024;
const STAMMDATEN_MELDUNG_STAND_FEHLT = 'Der Stand der Vereinsdaten fehlt. Es wurde nichts gespeichert. Bitte laden Sie die Seite neu.';
const STAMMDATEN_MELDUNG_TELEFON_LEER = 'Bitte geben Sie eine Telefonnummer an (kontakt_telefon darf nicht leer sein).';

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
 * Validierung vor dem Speichern. Gibt eine Liste verstaendlicher Meldungen zurueck (leer = gueltig).
 * Name und E-Mail werden von der Kern-Pruefung geprueft (nicht leer, Laenge, Zeichen, filter_var).
 * Telefon muss zusaetzlich gefuellt sein.
 *
 * @param array<string,string> $werte
 * @return list<string>
 */
function stammdaten_pruefen(array $werte): array
{
    $fehler = kern_vereinsdaten_pruefen($werte)['fehler'];
    if (trim((string) ($werte['kontakt_telefon'] ?? '')) === '') {
        $fehler[] = STAMMDATEN_MELDUNG_TELEFON_LEER;
    }
    return $fehler;
}

/**
 * Baut den Inhalt der Stammdaten-Seite (Meldungen, Auswirkung, Formular).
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

    $h .= "<section>\n<h2>Auswirkung</h2>\n";
    $h .= "<p>Diese Angaben erscheinen auf der Startseite an folgenden Stellen:</p>\n<ul>\n";
    foreach (kern_vereinsdaten_auswirkungen(STAMMDATEN_FELDER) as $stelle) {
        $h .= '<li>' . stammdaten_esc($stelle) . "</li>\n";
    }
    $h .= "</ul>\n</section>\n";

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
    $h .= '  <button type="submit">Speichern</button>' . "\n";
    $h .= "</form>\n";

    return $h;
}
