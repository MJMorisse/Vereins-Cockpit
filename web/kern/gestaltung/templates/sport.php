<?php
declare(strict_types=1);

/*
 * Template "Sport" (M4-10, Teil 2d; E-30, E-31, E-33). Kraeftig und kantig.
 * Kopf: schraege Kopfkante, Logo, Name und Menue aus VC_MENUE mit aktivem Punkt.
 * Inhalt (nur Vorschau): grosser Startbereich mit Headline und Knopf, Spielkarten mit Akzentleiste.
 * Fuss: dunkler Bereich (Farben aus Text und Hintergrund), Name, Kontakt, optional Login-Platzhalter (nur Vorschau).
 * Nur Markup und CSS-Regeln: keine Daten, keine Bilder, keine externen Quellen, keine Scripte.
 * Farben und Schriften ausschliesslich ueber die CSS-Variablen aus CssVariablen::ausgeben().
 * Gemeinsame Root-Klasse .vc-vk: pro Seite ist nur das CSS eines Templates geladen (Templates::cssRegeln).
 */
require_once __DIR__ . '/menue.php';

/** CSS-Regeln des Templates "Sport". Nutzt nur die Variablen --vc-* und feste Layoutwerte. */
function vc_template_sport_css(): string
{
    return implode("\n", [
        '.vc-vk { box-sizing: border-box; width: 100%; max-width: none; background: var(--vc-farbe-hintergrund); color: var(--vc-farbe-text); font-family: var(--vc-schrift-fliesstext); }',
        '.vc-vk h2 { margin: 0 0 0.5rem; font-family: var(--vc-schrift-ueberschrift); font-size: 1.8rem; line-height: 1.1; text-transform: uppercase; color: var(--vc-farbe-primaer); }',
        '.vc-sp-kopf { position: relative; padding: var(--vc-abstand) var(--vc-abstand) 3rem; background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); clip-path: polygon(0 0, 100% 0, 100% calc(100% - 1.5rem), 0 100%); }',
        '.vc-sp-kopfzeile { display: flex; align-items: center; justify-content: var(--vc-logo-ausrichtung); gap: var(--vc-abstand); }',
        '.vc-sp-logo { padding: 0.25rem 0.5rem; border: 2px dashed var(--vc-farbe-sekundaer); font-weight: bold; }',
        '.vc-sp-kopfzeile img { display: block; width: auto; height: auto; max-width: 100%; max-height: 5rem; object-fit: contain; flex-shrink: 1; margin-top: 0.5rem; }',
        '.vc-sp-name { font-family: var(--vc-schrift-ueberschrift); font-size: 1.4rem; font-weight: bold; text-transform: uppercase; overflow-wrap: normal; }',
        '.vc-sp-menue ul { display: flex; flex-wrap: wrap; gap: 0.5rem var(--vc-abstand); margin: 0.5rem 0 0; padding: 0; list-style: none; }',
        '.vc-sp-menue a { color: inherit; font-weight: bold; text-transform: uppercase; }',
        '.vc-sp-menue a.aktiv { text-decoration: underline; }',
        '.vc-sp-start { padding: 2rem var(--vc-abstand); border-left: 8px solid var(--vc-farbe-akzent); }',
        '.vc-sp-knopf { display: inline-block; margin-top: var(--vc-abstand); padding: 0.6rem 1.2rem; background: var(--vc-farbe-primaer); color: var(--vc-farbe-hintergrund); font-weight: bold; text-transform: uppercase; }',
        '.vc-sp-karten { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: var(--vc-abstand); padding: var(--vc-abstand); }',
        '.vc-sp-karte { position: relative; padding: var(--vc-abstand) var(--vc-abstand) var(--vc-abstand) calc(var(--vc-abstand) + 6px); border: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-sp-akzent { position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: var(--vc-farbe-akzent); }',
        '.vc-sp-karte h3 { margin: 0 0 0.25rem; font-family: var(--vc-schrift-ueberschrift); font-size: 1.1rem; color: var(--vc-farbe-primaer); }',
        '.vc-sp-fuss { padding: var(--vc-abstand); background: var(--vc-farbe-text); color: var(--vc-farbe-hintergrund); font-size: 0.85rem; }',
        '.vc-sp-fuss a { color: var(--vc-farbe-hintergrund); text-decoration: underline; }',
        '.vc-sp-login input { margin-left: 0.25rem; }',
    ]);
}

/* Kopfbereich mit schraeger Kante: Logo, Name und Menue aus VC_MENUE. $verein: name, logo (bool). */
function vc_template_sport_kopf_html(array $verein, string $aktiv): string
{
    $n = htmlspecialchars((string) $verein['name'], ENT_QUOTES, 'UTF-8');
    $logo = empty($verein['logo'])
        ? '<span class="vc-sp-logo">Logo</span>'
        : '<img src="logo_anzeigen.php" alt="Logo ' . $n . '">';

    return '<div class="vc-vk vc-sp-kopfbereich">' . "\n"
        . '<header class="vc-sp-kopf">' . "\n"
        . '<div class="vc-sp-kopfzeile">' . $logo . '<span class="vc-sp-name">' . $n . "</span></div>\n"
        . '<div class="vc-sp-menue">' . "\n" . vc_menue_html($aktiv) . "</div>\n"
        . "</header>\n</div>";
}

/* Platzhalterinhalt der Vorschau: grosser Startbereich und Spielkarten. $verein wird HTML-escaped. */
function vc_template_sport_inhalt_html(string $verein = 'Muster SV e. V.'): string
{
    $n = htmlspecialchars($verein, ENT_QUOTES, 'UTF-8');

    return implode("\n", [
        '<div class="vc-sp-vorschauinhalt">',
        '<section class="vc-sp-start"><h2>Willkommen beim ' . $n . '</h2><p>Platzhaltertext fuer den Einstieg auf der Startseite.</p><span class="vc-sp-knopf">Jetzt mitmachen</span></section>',
        '<div class="vc-sp-karten">'
            . '<article class="vc-sp-karte"><span class="vc-sp-akzent"></span><h3>Spiel 1</h3><p>TT.MM. - ' . $n . ' gegen Gegner A</p></article>'
            . '<article class="vc-sp-karte"><span class="vc-sp-akzent"></span><h3>Spiel 2</h3><p>TT.MM. - ' . $n . ' gegen Gegner B</p></article>'
            . '<article class="vc-sp-karte"><span class="vc-sp-akzent"></span><h3>Spiel 3</h3><p>TT.MM. - ' . $n . ' gegen Gegner C</p></article>'
            . '</div>',
        '</div>',
    ]);
}

/*
 * Dunkler Fussbereich: Name, Kontakt (E-Mail, Telefon aus den Vereinsangaben) und optional der Login-Platzhalter.
 * $mitLogin nur in der Vorschau.
 */
function vc_template_sport_fuss_html(array $verein, bool $mitLogin = false): string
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
        ? '<label class="vc-sp-login">Login <input type="text" disabled placeholder="Benutzername"></label>'
        : '';

    return '<div class="vc-vk vc-sp-fussbereich">' . "\n"
        . '<footer class="vc-sp-fuss">'
        . (($name === '' && $kontakt === []) ? '' : '<span>' . implode(' | ', array_merge($name === '' ? [] : [$n], $kontakt)) . '</span>')
        . $login . "</footer>\n</div>";
}
