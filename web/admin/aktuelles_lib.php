<?php
declare(strict_types=1);

/*
 * Adminbereich: Aktuelles pflegen (Liste, Formular). Reine Ausgabe- und Eingabe-Hilfsfunktionen.
 * Schreiben und Lesen nur ueber kern/aktuelles.php. Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/../kern/aktuelles.php';

function aktuelles_esc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/* Liest das Formular aus POST. Unbekannte oder falsche Typen werden zu leeren Werten. */
function aktuelles_werte_aus_post(array $post): array
{
    $text = static fn(string $k): string => is_string($post[$k] ?? null) ? $post[$k] : '';
    return [
        'titel' => $text('titel'),
        'anreisser' => $text('anreisser'),
        'text' => $text('text'),
        'datum' => $text('datum'),
        'veroeffentlicht' => isset($post['veroeffentlicht']) ? 1 : 0,
    ];
}

/* Liste aller Eintraege mit Bearbeiten- und Loeschen-Knopf. Veroeffentlichungsstatus wird als Text angezeigt. */
function aktuelles_liste_html(array $eintraege, string $token): string
{
    if ($eintraege === []) {
        return "<p>Noch keine Einträge.</p>\n";
    }
    $h = "<table>\n<caption>Aktuelles-Einträge</caption>\n<thead><tr><th scope=\"col\">Datum</th><th scope=\"col\">Titel</th><th scope=\"col\">Status</th><th scope=\"col\">Aktion</th></tr></thead>\n<tbody>\n";
    foreach ($eintraege as $e) {
        $id = (int) $e['id'];
        $status = ((int) $e['veroeffentlicht']) === 1 ? 'veröffentlicht' : 'nicht veröffentlicht';
        $h .= '<tr><td>' . aktuelles_esc((string) $e['datum']) . '</td><td>' . aktuelles_esc((string) $e['titel']) . '</td><td>' . $status . '</td><td>'
            . '<a href="aktuelles.php?id=' . $id . '">Bearbeiten<span class="nur-fuer-screenreader"> ' . aktuelles_esc((string) $e['titel']) . '</span></a> '
            . '<form method="post" action="aktuelles.php" style="display:inline">'
            . '<input type="hidden" name="csrf_token" value="' . aktuelles_esc($token) . '">'
            . '<input type="hidden" name="aktion" value="loeschen">'
            . '<input type="hidden" name="id" value="' . $id . '">'
            . '<button type="submit">Löschen<span class="nur-fuer-screenreader"> ' . aktuelles_esc((string) $e['titel']) . '</span></button>'
            . "</form></td></tr>\n";
    }
    return $h . "</tbody>\n</table>\n";
}

/* Formular fuer Anlegen (id = null) oder Aendern. Pflichtfelder sind markiert. Alle Werte maskiert. */
function aktuelles_formular_html(array $werte, ?int $id, string $token, array $meldungen): string
{
    $h = '';
    foreach ($meldungen as $m) {
        $h .= '<p role="alert">' . aktuelles_esc((string) $m) . "</p>\n";
    }
    $h .= '<form method="post" action="aktuelles.php">' . "\n"
        . '<input type="hidden" name="csrf_token" value="' . aktuelles_esc($token) . '">' . "\n"
        . '<input type="hidden" name="aktion" value="speichern">' . "\n"
        . ($id === null ? '' : '<input type="hidden" name="id" value="' . $id . '">' . "\n");
    $h .= '<p><label for="titel">Titel (Pflichtfeld, höchstens 200 Zeichen)</label><br><input type="text" id="titel" name="titel" maxlength="200" required value="' . aktuelles_esc((string) ($werte['titel'] ?? '')) . '"></p>' . "\n";
    $h .= '<p><label for="datum">Datum (Pflichtfeld)</label><br><input type="date" id="datum" name="datum" required value="' . aktuelles_esc((string) ($werte['datum'] ?? '')) . '"></p>' . "\n";
    $h .= '<p><label for="anreisser">Anreißer (Pflichtfeld, höchstens 300 Zeichen)</label><br><input type="text" id="anreisser" name="anreisser" maxlength="300" required value="' . aktuelles_esc((string) ($werte['anreisser'] ?? '')) . '"></p>' . "\n";
    $h .= '<p><label for="text">Text (Pflichtfeld, höchstens 20000 Zeichen; Leerzeile = neuer Absatz)</label><br><textarea id="text" name="text" rows="12" cols="70" maxlength="20000" required>' . aktuelles_esc((string) ($werte['text'] ?? '')) . "</textarea></p>\n";
    $checked = ((int) ($werte['veroeffentlicht'] ?? 0)) === 1 ? ' checked' : '';
    $h .= '<p><input type="checkbox" id="veroeffentlicht" name="veroeffentlicht" value="1"' . $checked . '> <label for="veroeffentlicht">Veröffentlicht (nur dann auf der öffentlichen Seite sichtbar)</label></p>' . "\n";
    $h .= '<p><button type="submit">Speichern</button></p>' . "\n</form>\n";
    return $h;
}
