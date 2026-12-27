<?php
declare(strict_types=1);

/*
 * Vorschau der Designwerte (M3-03, Konzept Abschnitt 9, Eintrag vom 25.12.2026).
 * Nur Darstellung: kein Speichern, kein SQL, keine Bilder, keine externen Schriften oder Quellen.
 * Der Stil kommt aus CssVariablen::ausgeben() und damit aus denselben Listen wie der Schreibweg.
 * M4-10 (E-31, Teil 2d): Mit einem Template kommen Markup und CSS aus templates/Templates.php, dieselben
 * Funktionen wie fuer die Live-Ausgabe (web/basis/vorlage.php).
 * Kontrastwarnungen gehoeren zu M3-04 und werden hier nicht angezeigt.
 */
require_once __DIR__ . '/CssVariablen.php';
require_once __DIR__ . '/templates/Templates.php';

/**
 * Erzeugt HTML mit Stil und einem Seitenausschnitt fuer die gewaehlten Designwerte.
 *
 * @param array<string, mixed> $werte Formularwerte; ungueltige Werte werden abgelehnt.
 * @param string $beispielname Text im Kopf; wird HTML-escaped.
 * @param string|null $design Template (Auswahl aus Templates::AUSWAHL) oder null fuer die heutige Darstellung.
 *                            Fuer ein Template kommen Kopf, Inhalt, Fuss und CSS aus Templates (wie live).
 * @throws InvalidArgumentException bei ungueltigen Werten (siehe CssVariablen::ausgeben) oder unbekanntem Template
 */
function vc_designvorschau_html(array $werte, string $beispielname = 'Beispielverein', ?string $design = null): string
{
    $stil = CssVariablen::ausgeben($werte);
    $name = htmlspecialchars($beispielname, ENT_QUOTES, 'UTF-8');

    if ($design !== null && !in_array($design, Templates::AUSWAHL, true)) {
        throw new InvalidArgumentException('Unbekanntes Template.');
    }
    if ($design !== null) {
        return '<style id="vc-designvorschau-stil">' . "\n"
            . $stil . "\n"
            . Templates::cssRegeln($design) . "\n"
            . '</style>' . "\n"
            . Templates::vorschauHtml($design, $beispielname);
    }

    $regeln = [
        '.vc-vorschau { box-sizing: border-box; max-width: 40rem; padding: var(--vc-abstand); background: var(--vc-farbe-hintergrund); color: var(--vc-farbe-text); font-family: var(--vc-schrift-fliesstext); border: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-vorschau-kopf { display: flex; align-items: center; justify-content: var(--vc-logo-ausrichtung); gap: var(--vc-abstand); padding: var(--vc-abstand); background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); }',
        '.vc-vorschau-logo { font-weight: bold; border: 2px dashed currentColor; padding: 0.25rem 0.5rem; }',
        '.vc-vorschau-nav { display: flex; gap: var(--vc-abstand); padding: var(--vc-abstand); border-bottom: 1px solid var(--vc-farbe-sekundaer); color: var(--vc-farbe-sekundaer); }',
        '.vc-vorschau-ueberschrift { font-family: var(--vc-schrift-ueberschrift); color: var(--vc-farbe-primaer); margin: var(--vc-abstand) 0 0.5rem; }',
        '.vc-vorschau-text { margin: 0 0 var(--vc-abstand); }',
        '.vc-vorschau-akzent { margin: 0 0 var(--vc-abstand); padding-left: var(--vc-abstand); border-left: 4px solid var(--vc-farbe-akzent); }',
        '.vc-vorschau-knopf { display: inline-block; padding: 0.4rem var(--vc-abstand); background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); }',
    ];

    $ausschnitt = [
        '<div class="vc-vorschau">',
        '<div class="vc-vorschau-kopf"><span class="vc-vorschau-logo">Logo</span><span>' . $name . '</span></div>',
        '<nav class="vc-vorschau-nav"><span>Start</span><span>Aktuelles</span><span>Kontakt</span></nav>',
        '<h3 class="vc-vorschau-ueberschrift">Willkommen</h3>',
        '<p class="vc-vorschau-text">Beispieltext: So koennte die Startseite mit den gewaehlten Werten aussehen.</p>',
        '<p class="vc-vorschau-akzent">Hinweis mit Akzentfarbe</p>',
        '<span class="vc-vorschau-knopf">Mehr erfahren</span>',
        '</div>',
    ];

    return '<style id="vc-designvorschau-stil">' . "\n"
        . $stil . "\n"
        . implode("\n", $regeln) . "\n"
        . '</style>' . "\n"
        . implode("\n", $ausschnitt);
}
