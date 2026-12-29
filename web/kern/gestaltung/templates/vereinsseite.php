<?php
declare(strict_types=1);

/*
 * Template "Vereinsseite" (M4-10, Arbeitspaket 2a; E-30, E-31, E-33; Teil 2c: Aufteilung in Kopf, Inhalt, Fuss).
 * Kopf: Logo, Name und Menue aus VC_MENUE mit aktivem Punkt. Fuss: Name, Kontakt, optional Login-Platzhalter.
 * Inhalt: Teaser, Kachelreihe, Nachrichten, Zahlenband, Spielliste, Sponsorenfeld, Aufrufbereich.
 * Der Inhalt ist nur Platzhalter der Vorschau. Oeffentliche Seiten zeigen dort den Seiteninhalt (web/basis/vorlage.php).
 * Nur Markup und CSS-Regeln: keine Daten, keine Bilder, keine externen Quellen, keine Scripte.
 * Farben und Schriften kommen ausschliesslich ueber die CSS-Variablen aus CssVariablen::ausgeben().
 */
require_once __DIR__ . '/menue.php';

/** CSS-Regeln des Templates. Nutzt nur die Variablen --vc-* und feste Layoutwerte. */
function vc_template_vereinsseite_css(): string
{
    return implode("\n", [
        '.vc-vk { box-sizing: border-box; max-width: 48rem; padding: var(--vc-abstand); background: var(--vc-farbe-hintergrund); color: var(--vc-farbe-text); font-family: var(--vc-schrift-fliesstext); }',
        '.vc-vk-kopf { display: flex; align-items: center; justify-content: var(--vc-logo-ausrichtung); gap: var(--vc-abstand); padding: var(--vc-abstand) 0; }',
        '.vc-vk-kopf img { display: block; width: auto; height: auto; max-width: 100%; max-height: 5rem; object-fit: contain; flex-shrink: 1; margin-top: 0.5rem; }',
        '.vc-vk-logo { padding: 0.25rem 0.5rem; border: 2px dashed var(--vc-farbe-sekundaer); font-weight: bold; }',
        '.vc-vk-name { font-family: var(--vc-schrift-ueberschrift); font-size: 1.25rem; color: var(--vc-farbe-primaer); overflow-wrap: normal; }',
        '.vc-vk-menue { background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); }',
        '.vc-vk-menue ul { display: flex; flex-wrap: wrap; gap: 0.5rem var(--vc-abstand); margin: 0; padding: 0.5rem var(--vc-abstand); list-style: none; }',
        '.vc-vk-menue a { color: inherit; }',
        '.vc-vk-menue a.aktiv { font-weight: bold; text-decoration: underline; }',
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
        '.vc-vk-footer a { color: var(--vc-farbe-text); text-decoration: underline; }',
        '.vc-vk-login input { margin-left: 0.25rem; }',
    ]);
}

/*
 * Kopfbereich: Logo, Name und Menue aus VC_MENUE. $verein: name (roh), logo (bool). $aktiv: id aus VC_MENUE.
 */
function vc_template_vereinsseite_kopf_html(array $verein, string $aktiv): string
{
    $n = htmlspecialchars((string) $verein['name'], ENT_QUOTES, 'UTF-8');
    $logo = empty($verein['logo'])
        ? '<span class="vc-vk-logo">Logo</span>'
        : '<img src="logo_anzeigen.php" alt="Logo ' . $n . '">';

    return '<div class="vc-vk vc-vk-kopfbereich">' . "\n"
        . '<header class="vc-vk-kopf">' . $logo . '<span class="vc-vk-name">' . $n . "</span></header>\n"
        . '<div class="vc-vk-menue">' . "\n" . vc_menue_html($aktiv) . "</div>\n"
        . '</div>';
}

/*
 * Platzhalterinhalt der Vorschau (Teaser bis Aufruf). $verein wird HTML-escaped.
 */
function vc_template_vereinsseite_inhalt_html(string $verein = 'Muster SV e. V.'): string
{
    $n = htmlspecialchars($verein, ENT_QUOTES, 'UTF-8');

    return implode("\n", [
        '<div class="vc-vk-vorschauinhalt">',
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
        '</div>',
    ]);
}

/*
 * Fussbereich: Name, Kontakt (E-Mail, Telefon aus den Vereinsangaben) und optional der Login-Platzhalter.
 * $mitLogin: nur in der Vorschau. Oeffentliche Seiten zeigen keinen Login-Platzhalter.
 */
function vc_template_vereinsseite_fuss_html(array $verein, bool $mitLogin = false): string
{
    $name = trim((string) $verein['name']);
    $n = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $kontakt = [];
    $email = trim((string) ($verein['email'] ?? ''));
    if ($email !== '') {
        $e = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $kontakt[] = 'E-Mail: <a href="mailto:' . $e . '">' . $e . '</a>';
    }
    $telefon = trim((string) ($verein['telefon'] ?? ''));
    if ($telefon !== '') {
        $kontakt[] = 'Telefon: ' . htmlspecialchars($telefon, ENT_QUOTES, 'UTF-8');
    }
    $login = $mitLogin
        ? '<label class="vc-vk-login">Login <input type="text" disabled placeholder="Benutzername"></label>'
        : '';

    return '<div class="vc-vk vc-vk-fussbereich">' . "\n"
        . '<footer class="vc-vk-footer">' . ($name === '' ? '' : '<span>' . $n . '</span>')
        . ($kontakt === [] ? '' : '<span>' . implode(' | ', $kontakt) . '</span>')
        . $login . "</footer>\n</div>";
}

/*
 * Vollstaendiges Markup fuer die Vorschau: Kopf, Platzhalterinhalt, Fuss mit Login-Platzhalter.
 * $verein wird HTML-escaped. Standard: Platzhalter.
 */
function vc_template_vereinsseite_html(string $verein = 'Muster SV e. V.'): string
{
    $angaben = ['name' => $verein, 'logo' => false, 'email' => '', 'telefon' => ''];

    return vc_template_vereinsseite_kopf_html($angaben, 'start') . "\n"
        . vc_template_vereinsseite_inhalt_html($verein) . "\n"
        . vc_template_vereinsseite_fuss_html($angaben, true);
}
