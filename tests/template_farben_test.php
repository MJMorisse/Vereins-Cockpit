<?php
declare(strict_types=1);

// Zuordnung der Farben in den Templates (Entscheidung des Projektinhabers, 27.12.2026):
// Rahmen und Trennlinien nutzen die Sekundaerfarbe (--vc-farbe-sekundaer),
// Akzente (Leisten, Hinweise, Akzentflaechen) nutzen die Akzentfarbe (--vc-farbe-akzent).
// Ausfuehrung: php tests/template_farben_test.php. Keine Datenbank, keine Netzwerkzugriffe.

require_once __DIR__ . '/../web/basis/vorlage.php';
require_once __DIR__ . '/../web/kern/gestaltung/vorschau.php';
require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';

$tfa_fehlgeschlagen = [];
$tfa_anzahl = 0;

function tfa_pruefe(string $name, bool $bedingung): void
{
    global $tfa_fehlgeschlagen, $tfa_anzahl;
    $tfa_anzahl++;
    if (!$bedingung) {
        $tfa_fehlgeschlagen[] = $name;
    }
}

/** Zeile der CSS-Regel mit genau diesem Selektor, sonst leerer String. */
function tfa_regel(string $css, string $selektor): string
{
    foreach (explode("\n", $css) as $zeile) {
        if (str_starts_with($zeile, $selektor . ' {')) {
            return $zeile;
        }
    }

    return '';
}

const TFA_SEKUNDAER = 'var(--vc-farbe-sekundaer)';
const TFA_AKZENT = 'var(--vc-farbe-akzent)';

// Rahmen und Trennlinien: Selektor => Beginn der Deklaration, die die Farbe enthalten muss.
$tfa_rahmen = [
    'sport' => [
        '.vc-sp-karte' => 'border: 1px solid',
        '.vc-sp-logo' => 'border: 2px dashed',
    ],
    'vereinsseite' => [
        '.vc-vk-karte' => 'border: 1px solid',
        '.vc-vk-spiele li' => 'border-bottom: 1px solid',
        '.vc-vk-sponsor' => 'border: 2px dashed',
        '.vc-vk-footer' => 'border-top: 1px solid',
        '.vc-vk-logo' => 'border: 2px dashed',
    ],
    'schlicht' => [
        '.vc-sl-kopf' => 'border-bottom: 1px solid',
        '.vc-sl-fuss' => 'border-top: 1px solid',
        '.vc-sl-logo' => 'border: 1px solid',
    ],
];

// Akzente (Leisten und Akzentflaechen): Selektor => Beginn der Deklaration, die die Akzentfarbe enthalten muss.
$tfa_akzente = [
    'sport' => [
        '.vc-sp-start' => 'border-left: 8px solid',
        '.vc-sp-akzent' => 'background:',
    ],
    'vereinsseite' => [
        '.vc-vk-teaser' => 'border-left: 4px solid',
        '.vc-vk-aufruf' => 'border-top: 4px solid',
    ],
];

foreach ($tfa_rahmen as $design => $regeln) {
    $css = Templates::cssRegeln($design);
    foreach ($regeln as $selektor => $beginn) {
        $regel = tfa_regel($css, $selektor);
        tfa_pruefe(
            $design . ' ' . $selektor . ': Rahmen oder Trennlinie nutzt die Sekundaerfarbe',
            $regel !== '' && str_contains($regel, $beginn) && str_contains($regel, TFA_SEKUNDAER) && !str_contains($regel, TFA_AKZENT)
        );
    }
}

foreach ($tfa_akzente as $design => $regeln) {
    $css = Templates::cssRegeln($design);
    foreach ($regeln as $selektor => $beginn) {
        $regel = tfa_regel($css, $selektor);
        tfa_pruefe(
            $design . ' ' . $selektor . ': Akzent nutzt die Akzentfarbe',
            $regel !== '' && str_contains($regel, $beginn) && str_contains($regel, TFA_AKZENT)
        );
    }
}

// Keine Rahmenlinie unten oder rechts und kein Rahmen-Shorthand mit der Akzentfarbe.
foreach (Templates::AUSWAHL as $design) {
    $css = Templates::cssRegeln($design);
    foreach (explode("\n", $css) as $zeile) {
        if (!str_contains($zeile, TFA_AKZENT)) {
            continue;
        }
        $rahmen_mit_akzent = preg_match('/(^|[\s{;])border(-bottom|-right)?:[^;]*' . preg_quote(TFA_AKZENT, '/') . '/', $zeile) === 1;
        tfa_pruefe($design . ': Akzentfarbe nicht fuer Rahmen unten, rechts oder als Shorthand', !$rahmen_mit_akzent);
    }
}

echo $tfa_anzahl . ' Pruefungen, ' . count($tfa_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($tfa_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($tfa_fehlgeschlagen === [] ? 0 : 1);
