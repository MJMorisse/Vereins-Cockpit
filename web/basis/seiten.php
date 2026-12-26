<?php
declare(strict_types=1);

/*
 * Inhalte der oeffentlichen Seiten als reine Funktionen (ohne Datenbank, ohne Ausgabe).
 * Die Seitendateien (index.php, aktuelles.php, ...) laden die Daten und rufen diese Funktionen auf.
 * Alle Daten laufen durch vc_e() bzw. vc_freitext_html() (Konzept 6.3).
 * Lesefehler (null) und leerer Inhalt ([] bzw. fehlender Eintrag) haben je eigene Meldungen.
 */
require_once __DIR__ . '/vorlage.php';
require_once __DIR__ . '/../kern/aktuelles.php';
require_once __DIR__ . '/../kern/seitentexte.php';
require_once __DIR__ . '/../kern/mannschaften.php';

/* Datum JJJJ-MM-TT als TT.MM.JJJJ. Unlesbare Werte werden maskiert unveraendert ausgegeben. */
function seite_datum_de(string $iso): string
{
    $objekt = DateTimeImmutable::createFromFormat('!Y-m-d', $iso);
    return $objekt === false ? vc_e($iso) : $objekt->format('d.m.Y');
}

/*
 * Textseite (Impressum, Datenschutz). $lesefehler: Datenbank nicht lesbar (eigener Satz).
 * Fehlender oder leerer Text: klar sichtbarer Hinweis, kein Inhalt erfunden.
 */
function seite_text_inhalt_html(?array $eintrag, bool $lesefehler = false): string
{
    if ($lesefehler) {
        return "<p>Der Inhalt kann derzeit nicht geladen werden. Bitte versuchen Sie es später erneut.</p>\n";
    }
    if ($eintrag === null || trim($eintrag['text']) === '') {
        return "<p>Der Inhalt ist derzeit nicht verfügbar.</p>\n";
    }
    return vc_freitext_html($eintrag['text']);
}

/*
 * Kontaktseite: Einleitung aus den Seitentexten, Name, E-Mail, Telefon und Logo aus den Vereinsangaben. Kein Formular.
 * $lesefehler: Seitentexte nicht lesbar (nur die Einleitung betroffen).
 * $vereinsLesefehler: Vereinsangaben nicht lesbar. E-Mail und Telefon zeigen dann "derzeit nicht verfügbar"
 * statt "nicht angegeben" (fehlende Angaben ohne Lesefehler bleiben "nicht angegeben").
 */
function seite_kontakt_inhalt_html(?array $eintrag, array $verein, bool $lesefehler = false, bool $vereinsLesefehler = false): string
{
    if ($lesefehler) {
        $h = "<p>Die Einleitung kann derzeit nicht geladen werden.</p>\n";
    } else {
        $h = $eintrag === null ? '' : vc_freitext_html($eintrag['text']);
    }
    $fehlt = $vereinsLesefehler ? 'derzeit nicht verfügbar' : 'nicht angegeben';
    $h .= "<dl class=\"kontakt\">\n";
    $h .= '<dt>Name</dt><dd>' . vc_e($verein['name']) . "</dd>\n";
    if ($verein['email'] !== '') {
        $h .= '<dt>E-Mail</dt><dd><a href="mailto:' . vc_e($verein['email']) . '">' . vc_e($verein['email']) . "</a></dd>\n";
    } else {
        $h .= "<dt>E-Mail</dt><dd>$fehlt</dd>\n";
    }
    if ($verein['telefon'] !== '') {
        $h .= '<dt>Telefon</dt><dd>' . vc_e($verein['telefon']) . "</dd>\n";
    } else {
        $h .= "<dt>Telefon</dt><dd>$fehlt</dd>\n";
    }
    $h .= "</dl>\n";
    if ($verein['logo']) {
        $h .= '<p><img class="kontakt-logo" src="logo_anzeigen.php" alt="Logo ' . vc_e($verein['name']) . '"></p>' . "\n";
    }
    return $h;
}

/*
 * Aktuelles-Liste: Titel (verlinkt), Datum, Anreisser. $eintraege: null = Lesefehler, [] = keine veroeffentlichten Eintraege.
 */
function seite_aktuelles_liste_html(?array $eintraege): string
{
    if ($eintraege === null) {
        return "<p>Die Meldungen können derzeit nicht geladen werden. Bitte versuchen Sie es später erneut.</p>\n";
    }
    if ($eintraege === []) {
        return "<p>Derzeit gibt es keine Meldungen.</p>\n";
    }
    $h = "<ul class=\"aktuelles-liste\">\n";
    foreach ($eintraege as $e) {
        $iso = (string) $e['datum'];
        $h .= '<li><article><h2><a href="aktuelles.php?id=' . (int) $e['id'] . '">' . vc_e((string) $e['titel']) . "</a></h2>\n"
            . '<p class="datum"><time datetime="' . vc_e($iso) . '">' . seite_datum_de($iso) . "</time></p>\n"
            . '<p>' . vc_e((string) $e['anreisser']) . "</p></article></li>\n";
    }
    return $h . "</ul>\n";
}

/* Aktuelles-Detail: Datum, Anreisser, Text, Rueckweg zur Liste. */
function seite_aktuelles_detail_html(array $e): string
{
    $iso = (string) $e['datum'];
    return '<p class="datum"><time datetime="' . vc_e($iso) . '">' . seite_datum_de($iso) . "</time></p>\n"
        . '<p class="anreisser">' . vc_e((string) $e['anreisser']) . "</p>\n"
        . vc_freitext_html((string) $e['text'])
        . "<p><a href=\"aktuelles.php\">Zurück zur Übersicht</a></p>\n";
}

/* Lesefehler (Datenbank nicht lesbar): eigene Meldung, kein 404 und keine Aussage ueber fehlende Eintraege. */
function seite_lesefehler_html(): string
{
    return "<p>Die Inhalte können gerade nicht geladen werden. Bitte später erneut versuchen.</p>\n"
        . "<p><a href=\"aktuelles.php\">Zur Übersicht aktueller Meldungen</a></p>\n";
}

/* Hinweis fuer nicht vorhandene oder nicht veroeffentlichte Eintraege (gleiche Ausgabe, kein Hinweis auf Gruende). */
function seite_nicht_gefunden_html(): string
{
    return "<p>Dieser Eintrag ist nicht verfügbar.</p>\n"
        . "<p><a href=\"aktuelles.php\">Zur Übersicht aktueller Meldungen</a></p>\n";
}

/*
 * Startseite: Begruessung und die drei neuesten veroeffentlichten Aktuelles-Eintraege.
 * $aktuelles: null = Lesefehler (eigener Satz), [] = keine veroeffentlichten Eintraege.
 * $mannschaften: null = Lesefehler oder nicht uebergeben (eigener Satz, keine Aussage ueber fehlende Mannschaften),
 * [] = keine aktiven Mannschaften (neutraler Hinweis). Kein Standard [], damit ein fehlender Wert nicht wie ein leerer Bestand aussieht.
 */
function seite_start_inhalt_html(?array $aktuelles, ?array $mannschaften = null): string
{
    $h = "<p class=\"intro\">Willkommen auf der Homepage Ihres Vereins.</p>\n"
        . "<div class=\"bereiche\">\n"
        . "<section class=\"bereich\"><h2>Termine</h2><p>folgt in Kürze</p></section>\n"
        . "<section class=\"bereich\"><h2>Mannschaften</h2>\n" . seite_mannschaften_liste_html($mannschaften) . "</section>\n"
        . "<section class=\"bereich\"><h2>Aktuelles</h2>\n";
    if ($aktuelles === null) {
        $h .= "<p>Aktuelles kann derzeit nicht geladen werden.</p>\n";
    } elseif ($aktuelles === []) {
        $h .= "<p>Derzeit keine Meldungen.</p>\n";
    } else {
        $h .= "<ul>\n";
        foreach (array_slice($aktuelles, 0, 3) as $e) {
            $h .= '<li><a href="aktuelles.php?id=' . (int) $e['id'] . '">' . vc_e((string) $e['titel']) . '</a> <span class="datum">'
                . seite_datum_de((string) $e['datum']) . "</span></li>\n";
        }
        $h .= "</ul>\n";
    }
    return $h . "</section>\n</div>\n";
}

/*
 * Mannschaften auf der Startseite (M4-05, Entscheidung E-28): nur Name, in der Reihenfolge der Liste.
 * $mannschaften: null = Lesefehler (eigener Satz), [] = keine aktiven Mannschaften (neutraler Hinweis).
 */
function seite_mannschaften_liste_html(?array $mannschaften): string
{
    if ($mannschaften === null) {
        return "<p>Die Mannschaften k\u{00f6}nnen derzeit nicht geladen werden.</p>\n";
    }
    if ($mannschaften === []) {
        return "<p>Derzeit sind keine Mannschaften ver\u{00f6}ffentlicht.</p>\n";
    }
    $h = "<ul class=\"mannschaften-liste\">\n";
    foreach ($mannschaften as $m) {
        $h .= '<li>' . vc_e((string) $m['name']) . "</li>\n";
    }
    return $h . "</ul>\n";
}
