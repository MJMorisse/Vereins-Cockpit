<?php
declare(strict_types=1);

/*
 * Gemeinsame Kopf- und Fusszeile fuer alle oeffentlichen Seiten.
 * Neue Seite = ein Eintrag in VC_MENUE (keine Kopie des Kopfbereichs).
 * Vereinsangaben kommen ueber die Kern-Schnittstelle (kern/vereinsdaten.php). Bei DB-Fehler: Platzhalter "Ihr Verein".
 * Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/../kern/vereinsdaten.php';
require_once __DIR__ . '/../kern/module.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';
require_once __DIR__ . '/../kern/gestaltung/CssVariablen.php';

/* Menue in fester Reihenfolge. id wird als aktive Seite markiert. */
const VC_MENUE = [
    ['id' => 'start', 'text' => 'Startseite', 'ziel' => 'index.php'],
    ['id' => 'aktuelles', 'text' => 'Aktuelles', 'ziel' => 'aktuelles.php'],
    ['id' => 'kontakt', 'text' => 'Kontakt', 'ziel' => 'kontakt.php'],
    ['id' => 'impressum', 'text' => 'Impressum', 'ziel' => 'impressum.php'],
    ['id' => 'datenschutz', 'text' => 'Datenschutz', 'ziel' => 'datenschutz.php'],
];

const VC_VEREINS_PLATZHALTER = 'Ihr Verein';

/* Maskierung fuer HTML-Ausgabe. Jede Ausgabe aus Daten laeuft hier durch. */
function vc_e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/* Vereinsangaben fuer Kopf und Fuss. Bei DB-Fehler: Platzhalter und leere Angaben. */
function vc_vereinsangaben(): array
{
    $vd = kern_vereinsdaten_lesen(['name', 'logo_pfad', 'kontakt_email', 'kontakt_telefon']);
    $name = trim((string) ($vd['name'] ?? ''));
    return [
        'name' => $name === '' ? VC_VEREINS_PLATZHALTER : $name,
        'logo' => trim((string) ($vd['logo_pfad'] ?? '')) !== '',
        'email' => trim((string) ($vd['kontakt_email'] ?? '')),
        'telefon' => trim((string) ($vd['kontakt_telefon'] ?? '')),
    ];
}

/* Hauptmenue in fester Reihenfolge; die aktive Seite erhaelt aria-current="page". */
function vc_menue_html(string $aktiv): string
{
    $h = "<nav aria-label=\"Hauptmenü\">\n<ul class=\"menue\">\n";
    /* Modul-Menuepunkte kommen aus dem Register (web/kern/module.php); ohne registrierte Module keine Abfrage. */
    $frei = VC_MODUL_REGISTER === [] ? [] : (vc_modul_freischaltungen_lesen() ?? []);
    foreach (vc_menue_eintraege(VC_MENUE, VC_MODUL_REGISTER, $frei) as $eintrag) {
        $ist = $eintrag['id'] === $aktiv;
        $h .= '<li><a href="' . vc_e($eintrag['ziel']) . '"' . ($ist ? ' aria-current="page" class="aktiv"' : '') . '>'
            . vc_e($eintrag['text']) . "</a></li>\n";
    }
    return $h . "</ul>\n</nav>\n";
}

/* Freitext als Absaetze (Leerzeile = neuer Absatz, Zeilenumbruch = <br>). Erst maskieren, dann Umbrueche setzen. */
function vc_freitext_html(string $text): string
{
    $absaetze = preg_split('/\n\s*\n/', trim($text)) ?: [];
    $h = '';
    foreach ($absaetze as $absatz) {
        $absatz = trim($absatz);
        if ($absatz === '') {
            continue;
        }
        $h .= '<p>' . nl2br(vc_e($absatz), false) . "</p>\n";
    }
    return $h;
}

/* CSS-Variablen der Designwerte. Ungueltige Werte: Standardwerte, die Seite faellt nicht aus. */
function vc_designwerte_stil(array $werte): string
{
    try {
        return CssVariablen::ausgeben($werte);
    } catch (InvalidArgumentException $e) {
        return CssVariablen::ausgeben(DesignWerte::STANDARD);
    }
}

/*
 * Vollstaendige Seite mit gemeinsamem Kopf und Fuss.
 * $aktiv: id aus VC_MENUE. $h1: der einzige h1 der Seite. $inhaltHtml: bereits erzeugtes, maskiertes HTML.
 * $designwerte: optional. Ohne Angabe liest die Seite die Designwerte (vc_web); bei Fehler gelten die Standardwerte.
 */
function vc_seite_html(string $aktiv, string $h1, array $verein, string $inhaltHtml, ?array $designwerte = null): string
{
    $stil = vc_designwerte_stil($designwerte ?? dw_lesen_oeffentlich());
    $h = "<!DOCTYPE html>\n<html lang=\"de\">\n<head>\n<meta charset=\"utf-8\">\n"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
        . '<title>' . vc_e($h1) . ' - ' . vc_e($verein['name']) . "</title>\n"
        . "<link rel=\"stylesheet\" href=\"basis/style.css\">\n<style id=\"vc-designwerte\">\n" . $stil . "\n</style>\n</head>\n<body>\n"
        . "<a class=\"sprunglink\" href=\"#inhalt\">Zum Inhalt springen</a>\n";

    $logo = $verein['logo']
        ? '<img src="logo_anzeigen.php" alt="Logo ' . vc_e($verein['name']) . '">'
        : 'Logo';
    $h .= '<header class="kopf">' . "\n" . '<div class="logo">' . $logo . "</div>\n"
        . '<p class="vereinsname">' . vc_e($verein['name']) . "</p>\n"
        . vc_menue_html($aktiv)
        . "</header>\n";

    $h .= '<main id="inhalt" class="inhalt" tabindex="-1">' . "\n"
        . '<h1>' . vc_e($h1) . "</h1>\n"
        . $inhaltHtml
        . "</main>\n";

    $kontakt = [];
    if ($verein['email'] !== '') {
        $kontakt[] = 'E-Mail: <a href="mailto:' . vc_e($verein['email']) . '">' . vc_e($verein['email']) . '</a>';
    }
    if ($verein['telefon'] !== '') {
        $kontakt[] = 'Telefon: ' . vc_e($verein['telefon']);
    }
    $h .= '<footer class="fuss">' . "\n" . '<p>' . vc_e($verein['name']) . '</p>'
        . ($kontakt === [] ? '' : '<p>' . implode(' | ', $kontakt) . '</p>')
        . "</footer>\n";

    return $h . "</body>\n</html>\n";
}
