<?php
declare(strict_types=1);

/*
 * Template "Vereinsseite" (M4-10, Arbeitspaket 2a; E-30, E-31, E-33).
 * Festes Layout: Topbar, Kopf, Menue mit aktivem Punkt, Teaser, Kachelreihe (5 Kacheln), 3 Nachrichtenkarten,
 * Zahlenband, Spielliste, Sponsorenfeld (3 Platzhalter), Aufrufbereich, Footer mit Login-Feld ohne Funktion.
 * Nur Markup und CSS-Regeln: keine Daten, keine Bilder, keine externen Quellen, keine Scripte.
 * Alle Texte sind Platzhalter. Farben und Schriften kommen ausschliesslich ueber die CSS-Variablen aus
 * CssVariablen::ausgeben(). Startwerte: Templates::startwerte('vereinsseite') (Arial, Farben wie Sport).
 * Verwendet von web/kern/gestaltung/vorschau.php. Die Live-Seite ist nicht Teil von 2a.
 */

/** CSS-Regeln des Templates. Nutzt nur die Variablen --vc-* und feste Layoutwerte. */
function vc_template_vereinsseite_css(): string
{
    return implode("\n", [
        '.vc-vk { box-sizing: border-box; max-width: 48rem; padding: var(--vc-abstand); background: var(--vc-farbe-hintergrund); color: var(--vc-farbe-text); font-family: var(--vc-schrift-fliesstext); }',
        '.vc-vk-topbar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: var(--vc-abstand); padding-bottom: 0.5rem; border-bottom: 1px solid var(--vc-farbe-sekundaer); color: var(--vc-farbe-sekundaer); font-size: 0.85rem; }',
        '.vc-vk-kopf { display: flex; align-items: center; justify-content: var(--vc-logo-ausrichtung); gap: var(--vc-abstand); padding: var(--vc-abstand) 0; }',
        '.vc-vk-logo { padding: 0.25rem 0.5rem; border: 2px dashed currentColor; font-weight: bold; }',
        '.vc-vk-name { font-family: var(--vc-schrift-ueberschrift); font-size: 1.25rem; color: var(--vc-farbe-primaer); }',
        '.vc-vk-menue { display: flex; flex-wrap: wrap; gap: 0.5rem var(--vc-abstand); padding: 0.5rem var(--vc-abstand); background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); }',
        '.vc-vk-aktiv { font-weight: bold; text-decoration: underline; }',
        '.vc-vk-teaser { margin: var(--vc-abstand) 0; padding: var(--vc-abstand); border-left: 4px solid var(--vc-farbe-akzent); }',
        '.vc-vk h2 { margin: 0 0 0.5rem; font-family: var(--vc-schrift-ueberschrift); font-size: 1.15rem; color: var(--vc-farbe-primaer); }',
        '.vc-vk-kacheln { display: grid; grid-template-columns: repeat(auto-fit, minmax(7rem, 1fr)); gap: 0.5rem; margin: var(--vc-abstand) 0; }',
        '.vc-vk-kachel { padding: 1rem 0.5rem; background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); text-align: center; font-weight: bold; }',
        '.vc-vk-karten { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: var(--vc-abstand); margin: var(--vc-abstand) 0; }',
        '.vc-vk-karte { padding: var(--vc-abstand); border: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-vk-karte h3 { margin: 0 0 0.5rem; font-family: var(--vc-schrift-ueberschrift); font-size: 1.05rem; color: var(--vc-farbe-primaer); }',
        '.vc-vk-zahlen { display: flex; flex-wrap: wrap; justify-content: space-around; gap: var(--vc-abstand); margin: var(--vc-abstand) 0; padding: var(--vc-abstand); background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); text-align: center; }',
        '.vc-vk-zahlen strong { display: block; font-size: 1.75rem; }',
        '.vc-vk-spiele ul { margin: 0; padding: 0; list-style: none; }',
        '.vc-vk-spiele li { padding: 0.5rem 0; border-bottom: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-vk-sponsoren { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; margin: var(--vc-abstand) 0; }',
        '.vc-vk-sponsor { padding: 1rem 0.5rem; border: 2px dashed var(--vc-farbe-sekundaer); text-align: center; color: var(--vc-farbe-sekundaer); }',
        '.vc-vk-aufruf { margin: var(--vc-abstand) 0; padding: var(--vc-abstand); border-top: 4px solid var(--vc-farbe-akzent); }',
        '.vc-vk-knopf { display: inline-block; padding: 0.4rem var(--vc-abstand); background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); }',
        '.vc-vk-footer { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: var(--vc-abstand); padding-top: var(--vc-abstand); border-top: 1px solid var(--vc-farbe-sekundaer); font-size: 0.85rem; }',
        '.vc-vk-login input { margin-left: 0.25rem; }',
    ]);
}

/**
 * Markup des Templates. $verein wird HTML-escaped. Standard: Platzhalter.
 */
function vc_template_vereinsseite_html(string $verein = 'Muster SV e. V.'): string
{
    $n = htmlspecialchars($verein, ENT_QUOTES, 'UTF-8');

    return implode("\n", [
        '<div class="vc-vk">',
        '<div class="vc-vk-topbar"><span>' . $n . '</span><span>Kontakt</span><span>Impressum</span><span>Datenschutz</span></div>',
        '<header class="vc-vk-kopf"><span class="vc-vk-logo">Logo</span><span class="vc-vk-name">' . $n . '</span></header>',
        '<nav class="vc-vk-menue"><span class="vc-vk-aktiv" aria-current="page">Start</span><span>Aktuelles</span><span>Mannschaften</span><span>Training</span><span>Kontakt</span></nav>',
        '<section class="vc-vk-teaser"><h2>Willkommen beim ' . $n . '</h2><p>Platzhaltertext fuer den Einstieg auf der Startseite.</p></section>',
        '<div class="vc-vk-kacheln"><div class="vc-vk-kachel">Aktuelles</div><div class="vc-vk-kachel">Mannschaften</div><div class="vc-vk-kachel">Training</div><div class="vc-vk-kachel">Termine</div><div class="vc-vk-kachel">Verein</div></div>',
        '<div class="vc-vk-karten">'
            . '<article class="vc-vk-karte"><h3>Nachricht 1</h3><p>Platzhaltertext fuer eine Nachricht.</p></article>'
            . '<article class="vc-vk-karte"><h3>Nachricht 2</h3><p>Platzhaltertext fuer eine Nachricht.</p></article>'
            . '<article class="vc-vk-karte"><h3>Nachricht 3</h3><p>Platzhaltertext fuer eine Nachricht.</p></article>'
            . '</div>',
        '<div class="vc-vk-zahlen"><div><strong>00</strong><span>Mitglieder</span></div><div><strong>00</strong><span>Mannschaften</span></div><div><strong>00</strong><span>Trainingseinheiten</span></div></div>',
        '<section class="vc-vk-spiele"><h2>Naechste Spiele</h2><ul>'
            . '<li>TT.MM. - ' . $n . ' gegen Gegner A</li>'
            . '<li>TT.MM. - ' . $n . ' gegen Gegner B</li>'
            . '<li>TT.MM. - ' . $n . ' gegen Gegner C</li>'
            . '</ul></section>',
        '<section class="vc-vk-sponsorenbereich"><h2>Sponsoren</h2><div class="vc-vk-sponsoren"><div class="vc-vk-sponsor">Sponsor 1</div><div class="vc-vk-sponsor">Sponsor 2</div><div class="vc-vk-sponsor">Sponsor 3</div></div></section>',
        '<section class="vc-vk-aufruf"><h2>Mitmachen</h2><p>Platzhaltertext fuer einen Aufruf.</p><span class="vc-vk-knopf">Jetzt mitmachen</span></section>',
        '<footer class="vc-vk-footer"><span>' . $n . ' - Impressum - Datenschutz</span><label class="vc-vk-login">Login <input type="text" disabled placeholder="Benutzername"></label></footer>',
        '</div>',
    ]);
}
