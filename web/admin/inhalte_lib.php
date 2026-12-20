<?php
declare(strict_types=1);

/*
 * Pflege der Inhalte (Impressum, Datenschutz, Kontakt-Einleitung) im Adminbereich.
 * Reine Hilfsfunktionen. Schreiben nur ueber die Kern-Schnittstelle kern/seitentexte.php.
 * Keine Ausgabe beim Laden.
 */
require_once __DIR__ . '/../kern/seitentexte.php';

const INHALTE_BEZEICHNUNG = [
    'impressum' => 'Impressum',
    'datenschutz' => 'Datenschutzerklärung',
    'kontakt' => 'Kontakt (Einleitung)',
];

function inhalte_esc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/*
 * Ablauf nach dem Absenden (CSRF hat der Aufrufer geprueft).
 * $speichern: Callable mit Signatur wie kern_seitentext_speichern().
 * Rueckgabe: ['gespeichert' => bool, 'meldungen' => list<string>, 'werte' => [titel, text], 'stand' => [titel, text]].
 */
function inhalte_post_verarbeiten(string $schluessel, array $post, string $benutzer, callable $speichern): array
{
    $werte = [
        'titel' => is_string($post['titel'] ?? null) ? $post['titel'] : '',
        'text' => is_string($post['text'] ?? null) ? $post['text'] : '',
    ];
    $stand = [
        'titel' => is_string($post['stand_titel'] ?? null) ? $post['stand_titel'] : null,
        'text' => is_string($post['stand_text'] ?? null) ? $post['stand_text'] : null,
    ];

    if ($stand['titel'] === null || $stand['text'] === null) {
        return ['gespeichert' => false, 'meldungen' => ['Der Stand fehlt. Bitte laden Sie die Seite neu.'], 'werte' => $werte, 'stand' => $stand];
    }

    $pruefung = kern_seitentext_pruefen($werte);
    if ($pruefung['fehler'] !== []) {
        return ['gespeichert' => false, 'meldungen' => $pruefung['fehler'], 'werte' => $werte, 'stand' => $stand];
    }

    $neu = $pruefung['werte'];
    if ($neu['titel'] === $stand['titel'] && $neu['text'] === $stand['text']) {
        return ['gespeichert' => false, 'meldungen' => ['Es gibt keine Änderung.'], 'werte' => $neu, 'stand' => $stand];
    }

    $ergebnis = $speichern($schluessel, $neu, $benutzer, $stand);
    if (($ergebnis['ok'] ?? false) === true) {
        return ['gespeichert' => true, 'meldungen' => [], 'werte' => $neu, 'stand' => $neu];
    }

    $meldungen = is_array($ergebnis['fehler'] ?? null) ? $ergebnis['fehler'] : ['Die Inhalte konnten nicht gespeichert werden.'];
    if (($ergebnis['konflikt'] ?? false) === true && isset($ergebnis['alt']) && is_array($ergebnis['alt'])) {
        // Eigene Eingabe bleibt im Formular, der Stand wird auf den aktuellen Wert gesetzt.
        return ['gespeichert' => false, 'meldungen' => $meldungen, 'werte' => $neu, 'stand' => $ergebnis['alt']];
    }
    return ['gespeichert' => false, 'meldungen' => $meldungen, 'werte' => $neu, 'stand' => $stand];
}

/*
 * Formular fuer einen Seitentext. Pflichtfelder, Auswirkung und Hinweise. Alle Werte maskiert.
 * $meldungen: Liste; $gespeichert: true = Status "gespeichert", false = "nicht gespeichert", null = keine Rueckmeldung.
 */
function inhalte_formular_html(string $schluessel, array $werte, array $stand, string $token, ?bool $gespeichert, array $meldungen): string
{
    $h = '';
    if ($gespeichert === true) {
        $h .= '<p role="status"><strong>Status: gespeichert.</strong></p>' . "\n";
    } elseif ($gespeichert === false) {
        $h .= '<p role="alert"><strong>Status: nicht gespeichert.</strong></p>' . "\n";
    }
    if ($meldungen !== []) {
        $h .= "<ul>\n";
        foreach ($meldungen as $m) {
            $h .= '<li>' . inhalte_esc((string) $m) . "</li>\n";
        }
        $h .= "</ul>\n";
    }

    $h .= '<form method="post" action="inhalte.php?seite=' . inhalte_esc($schluessel) . '">' . "\n";
    $h .= '<input type="hidden" name="csrf_token" value="' . inhalte_esc($token) . '">' . "\n";
    $h .= '<input type="hidden" name="schluessel" value="' . inhalte_esc($schluessel) . '">' . "\n";
    $h .= '<input type="hidden" name="stand_titel" value="' . inhalte_esc((string) ($stand['titel'] ?? '')) . '">' . "\n";
    $h .= '<input type="hidden" name="stand_text" value="' . inhalte_esc((string) ($stand['text'] ?? '')) . '">' . "\n";
    $h .= '<p><label for="titel">Titel (Pflichtfeld, höchstens 200 Zeichen)</label><br>' . "\n"
        . '<input type="text" id="titel" name="titel" maxlength="200" required value="' . inhalte_esc((string) ($werte['titel'] ?? '')) . '"></p>' . "\n";
    $h .= '<p><label for="text">Text (Pflichtfeld, höchstens 20000 Zeichen; Leerzeile = neuer Absatz)</label><br>' . "\n"
        . '<textarea id="text" name="text" rows="14" cols="70" maxlength="20000" required>' . inhalte_esc((string) ($werte['text'] ?? '')) . "</textarea></p>\n";
    if ($schluessel === 'kontakt') {
        $h .= '<p>Name, E-Mail und Telefon pflegen Sie unter <a href="stammdaten.php">Stammdaten</a>. Hier nur die Einleitung der Kontaktseite.</p>' . "\n";
    }
    $h .= '<p><button type="submit">Speichern</button></p>' . "\n";
    $h .= "</form>\n";
    return $h;
}
