<?php
declare(strict_types=1);

/*
 * Gemeinsame Kopf- und Fusszeile fuer alle oeffentlichen Seiten.
 * Neue Seite = ein Eintrag in VC_MENUE (web/kern/gestaltung/templates/menue.php), keine Kopie des Kopfbereichs.
 * Kopf, Menue und Fuss kommen aus der gewaehlten Vorlage (design); ohne Vorlage gilt die heutige Darstellung.
 * Vereinsangaben kommen ueber die Kern-Schnittstelle (kern/vereinsdaten.php). Bei DB-Fehler: Platzhalter "Ihr Verein".
 * Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/../kern/vereinsdaten.php';
require_once __DIR__ . '/../kern/module.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';
require_once __DIR__ . '/../kern/gestaltung/CssVariablen.php';
require_once __DIR__ . '/../kern/gestaltung/templates/menue.php';
require_once __DIR__ . '/../kern/gestaltung/templates/Templates.php';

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
 * $vorlage: optional. Null = Vorlage aus der Datenbank (vc_web). '' oder nicht renderbar = heutige Darstellung.
 *   Lesefehler bei der Vorlage = heutige Darstellung.
 */
function vc_seite_html(
    string $aktiv,
    string $h1,
    array $verein,
    string $inhaltHtml,
    ?array $designwerte = null,
    ?string $vorlage = null
): string {
    $design = $vorlage ?? (dw_lesen_vorlage_oeffentlich() ?? '');
    if (!Templates::renderbar($design)) {
        $design = '';
    }
    $stil = vc_designwerte_stil($designwerte ?? dw_lesen_oeffentlich());
    $vorlageCss = $design === '' ? '' : Templates::cssRegeln($design) . "\n";

    $h = "<!DOCTYPE html>\n<html lang=\"de\">\n<head>\n<meta charset=\"utf-8\">\n"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
        . '<title>' . vc_e($h1) . ' - ' . vc_e($verein['name']) . "</title>\n"
        . "<link rel=\"stylesheet\" href=\"basis/style.css\">\n<style id=\"vc-designwerte\">\n" . $stil . "\n" . $vorlageCss
        . "</style>\n</head>\n<body>\n"
        . "<a class=\"sprunglink\" href=\"#inhalt\">Zum Inhalt springen</a>\n";

    if ($design !== '') {
        $h .= Templates::kopfHtml($design, $verein, $aktiv);
        $klasse = 'inhalt vc-vk';
    } else {
        $logo = $verein['logo']
            ? '<img src="logo_anzeigen.php" alt="Logo ' . vc_e($verein['name']) . '">'
            : 'Logo';
        $h .= '<header class="kopf">' . "\n" . '<div class="logo">' . $logo . "</div>\n"
            . '<p class="vereinsname">' . vc_e($verein['name']) . "</p>\n"
            . vc_menue_html($aktiv)
            . "</header>\n";
        $klasse = 'inhalt';
    }

    $h .= '<main id="inhalt" class="' . $klasse . '" tabindex="-1">' . "\n"
        . '<h1>' . vc_e($h1) . "</h1>\n"
        . $inhaltHtml
        . "</main>\n";

    if ($design !== '') {
        // Oeffentliche Seiten ohne Login-Platzhalter (der steht nur in der Vorschau).
        return $h . Templates::fussHtml($design, $verein, false) . "</body>\n</html>\n";
    }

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
