<?php
declare(strict_types=1);

/*
 * Hauptmenue der oeffentlichen Seiten (M4-10, Teil 2c). VC_MENUE ist die einzige Quelle der Menuepunkte.
 * Alle Templates und web/basis/vorlage.php lesen das Menue von hier. Reihenfolge und Ziele unveraendert.
 * Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/../../module.php';

/* Menue in fester Reihenfolge. id wird als aktive Seite markiert. */
const VC_MENUE = [
    ['id' => 'start', 'text' => 'Startseite', 'ziel' => 'index.php'],
    ['id' => 'aktuelles', 'text' => 'Aktuelles', 'ziel' => 'aktuelles.php'],
    ['id' => 'kontakt', 'text' => 'Kontakt', 'ziel' => 'kontakt.php'],
    ['id' => 'impressum', 'text' => 'Impressum', 'ziel' => 'impressum.php'],
    ['id' => 'datenschutz', 'text' => 'Datenschutz', 'ziel' => 'datenschutz.php'],
];

/*
 * Hauptmenue in fester Reihenfolge; die aktive Seite erhaelt aria-current="page".
 * Modul-Menuepunkte kommen aus dem Register (web/kern/module.php); ohne registrierte Module keine Abfrage.
 */
function vc_menue_html(string $aktiv): string
{
    $h = "<nav aria-label=\"Hauptmenü\">\n<ul class=\"menue\">\n";
    $frei = VC_MODUL_REGISTER === [] ? [] : (vc_modul_freischaltungen_lesen() ?? []);
    foreach (vc_menue_eintraege(VC_MENUE, VC_MODUL_REGISTER, $frei) as $eintrag) {
        $ist = $eintrag['id'] === $aktiv;
        $h .= '<li><a href="' . htmlspecialchars($eintrag['ziel'], ENT_QUOTES, 'UTF-8') . '"'
            . ($ist ? ' aria-current="page" class="aktiv"' : '') . '>'
            . htmlspecialchars($eintrag['text'], ENT_QUOTES, 'UTF-8') . "</a></li>\n";
    }
    return $h . "</ul>\n</nav>\n";
}
