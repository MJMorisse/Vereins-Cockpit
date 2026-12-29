<?php
declare(strict_types=1);

/*
 * Template "Schlicht" (M4-10, Teil 2d; E-30, E-31, E-33). Ruhige Textseite.
 * Schmale Textspalte, Serif-Ueberschriften (ueber die Variable --vc-schrift-ueberschrift), keine Karten.
 * Kopf: Logo, Name und Menue aus VC_MENUE mit aktivem Punkt.
 * Inhalt (nur Vorschau): Ueberschriften und Absaetze, keine Karten.
 * Fuss: Name, Kontakt, optional Login-Platzhalter (nur Vorschau).
 * Nur Markup und CSS-Regeln: keine Daten, keine Bilder, keine externen Quellen, keine Scripte.
 * Farben und Schriften ausschliesslich ueber die CSS-Variablen aus CssVariablen::ausgeben().
 * Gemeinsame Root-Klasse .vc-vk: pro Seite ist nur das CSS eines Templates geladen (Templates::cssRegeln).
 */
require_once __DIR__ . '/menue.php';

/** CSS-Regeln des Templates "Schlicht". Nutzt nur die Variablen --vc-* und feste Layoutwerte. */
function vc_template_schlicht_css(): string
{
    return implode("\n", [
        '.vc-vk { box-sizing: border-box; max-width: 40rem; margin: 0 auto; padding: var(--vc-abstand); background: var(--vc-farbe-hintergrund); color: var(--vc-farbe-text); font-family: var(--vc-schrift-fliesstext); }',
        '.vc-vk h2 { margin: var(--vc-abstand) 0 0.5rem; font-family: var(--vc-schrift-ueberschrift); font-size: 1.4rem; font-weight: normal; color: var(--vc-farbe-primaer); }',
        '.vc-vk p { margin: 0 0 var(--vc-abstand); line-height: 1.6; }',
        '.vc-sl-kopf { display: flex; align-items: center; justify-content: var(--vc-logo-ausrichtung); gap: var(--vc-abstand); padding: var(--vc-abstand) 0; border-bottom: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-sl-kopf img { display: block; width: auto; height: auto; max-width: 100%; max-height: 5rem; object-fit: contain; flex-shrink: 1; margin-top: 0.5rem; }',
        '.vc-sl-logo { padding: 0.25rem 0.5rem; border: 1px solid var(--vc-farbe-sekundaer); }',
        '.vc-sl-name { font-family: var(--vc-schrift-ueberschrift); font-size: 1.3rem; color: var(--vc-farbe-primaer); overflow-wrap: normal; }',
        '.vc-sl-menue ul { display: flex; flex-wrap: wrap; gap: 0.25rem var(--vc-abstand); margin: 0; padding: 0.5rem 0; list-style: none; }',
        '.vc-sl-menue a { color: var(--vc-farbe-primaer); }',
        '.vc-sl-menue a.aktiv { text-decoration: underline; }',
        '.vc-sl-fuss { margin-top: var(--vc-abstand); padding-top: var(--vc-abstand); border-top: 1px solid var(--vc-farbe-sekundaer); font-size: 0.9rem; color: var(--vc-farbe-sekundaer); }',
        '.vc-sl-fuss p { margin: 0 0 0.25rem; }',
        '.vc-sl-fuss a { color: var(--vc-farbe-text); text-decoration: underline; }',
        '.vc-sl-login input { margin-left: 0.25rem; }',
    ]);
}

/* Kopfbereich: Logo, Name und Menue aus VC_MENUE. $verein: name, logo (bool). */
function vc_template_schlicht_kopf_html(array $verein, string $aktiv): string
{
    $n = htmlspecialchars((string) $verein['name'], ENT_QUOTES, 'UTF-8');
    $logo = empty($verein['logo'])
        ? '<span class="vc-sl-logo">Logo</span>'
        : '<img src="logo_anzeigen.php" alt="Logo ' . $n . '">';

    return '<div class="vc-vk vc-sl-kopfbereich">' . "\n"
        . '<header class="vc-sl-kopf">' . $logo . '<span class="vc-sl-name">' . $n . "</span></header>\n"
        . '<div class="vc-sl-menue">' . "\n" . vc_menue_html($aktiv) . "</div>\n"
        . "</div>";
}

/* Platzhalterinhalt der Vorschau: Ueberschriften und Absaetze ohne Karten. $verein wird HTML-escaped. */
function vc_template_schlicht_inhalt_html(string $verein = 'Muster SV e. V.'): string
{
    $n = htmlspecialchars($verein, ENT_QUOTES, 'UTF-8');

    return implode("\n", [
        '<div class="vc-sl-vorschauinhalt">',
        '<h2>Willkommen beim ' . $n . '</h2>',
        '<p>Platzhaltertext fuer die Startseite. Dieser Absatz zeigt die schmale Textspalte.</p>',
        '<h2>Mitteilung</h2>',
        '<p>Platzhaltertext fuer eine Mitteilung ohne Karte.</p>',
        '<h2>Mitmachen</h2>',
        '<p>Platzhaltertext fuer einen Aufruf. Mehr dazu auf der Seite Aktuelles.</p>',
        '</div>',
    ]);
}

/*
 * Fussbereich: Name, Kontakt (E-Mail, Telefon aus den Vereinsangaben) und optional der Login-Platzhalter.
 * $mitLogin nur in der Vorschau.
 */
function vc_template_schlicht_fuss_html(array $verein, bool $mitLogin = false): string
{
    $name = trim((string) $verein['name']);
    $n = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $zeilen = $name === '' ? [] : ['<p>' . $n . '</p>'];
    $email = trim((string) ($verein['email'] ?? ''));
    if ($email !== '') {
        $e = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $zeilen[] = '<p>E-Mail: <a href="mailto:' . $e . '">' . $e . '</a></p>';
    }
    $telefon = trim((string) ($verein['telefon'] ?? ''));
    if ($telefon !== '') {
        $zeilen[] = '<p>Telefon: ' . htmlspecialchars($telefon, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    if ($mitLogin) {
        $zeilen[] = '<label class="vc-sl-login">Login <input type="text" disabled placeholder="Benutzername"></label>';
    }

    return '<div class="vc-vk vc-sl-fussbereich">' . "\n"
        . '<footer class="vc-sl-fuss">' . implode('', $zeilen) . "</footer>\n</div>";
}
