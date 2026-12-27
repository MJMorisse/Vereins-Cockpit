<?php
declare(strict_types=1);

// Tests fuer das Rendering der Templates (M4-10, Teil 2e). Ausfuehrung: php tests/template_rendering_test.php
// Keine Datenbank, keine Netzwerkzugriffe. Die Live-Ausgabe bekommt explizite Werte und Vorlage (kein Lesen aus der Datenbank).

require_once __DIR__ . '/../web/basis/vorlage.php';
require_once __DIR__ . '/../web/kern/gestaltung/vorschau.php';
require_once __DIR__ . '/../web/kern/gestaltung/templates/Templates.php';
require_once __DIR__ . '/../web/kern/gestaltung/bestaetigung.php';

$trt_fehlgeschlagen = [];
$trt_anzahl = 0;

function trt_pruefe(string $name, bool $bedingung): void
{
    global $trt_fehlgeschlagen, $trt_anzahl;
    $trt_anzahl++;
    if (!$bedingung) {
        $trt_fehlgeschlagen[] = $name;
    }
}

/** True, wenn der Aufruf eine InvalidArgumentException wirft. */
function trt_wirft(callable $aufruf): bool
{
    try {
        $aufruf();
        return false;
    } catch (InvalidArgumentException $ausnahme) {
        return true;
    }
}

const TRT_VEREIN = ['name' => 'Beispielverein', 'logo' => false, 'email' => '', 'telefon' => ''];
const TRT_SEITENINHALT = '<p>TRT-SEITENINHALT</p>';

/* Markierungen je Template (Attribut-Form, damit CSS-Regeln mit denselben Namen nicht mitzaehlen). */
const TRT_MARKEN = [
    'sport' => ['kopf' => 'vc-sp-kopf', 'fuss' => 'vc-sp-fuss', 'login' => 'vc-sp-login'],
    'vereinsseite' => ['kopf' => 'vc-vk-kopf', 'fuss' => 'vc-vk-footer', 'login' => 'vc-vk-login'],
    'schlicht' => ['kopf' => 'vc-sl-kopf', 'fuss' => 'vc-sl-fuss', 'login' => 'vc-sl-login'],
];

// 1. Whitelist: genau drei Templates, alles andere ist nicht renderbar (E-30: Klar und Nacht gestrichen).
trt_pruefe('Auswahl ist genau sport, vereinsseite, schlicht', Templates::AUSWAHL === ['sport', 'vereinsseite', 'schlicht']);
foreach (Templates::AUSWAHL as $design) {
    trt_pruefe($design . ' ist renderbar', Templates::renderbar($design));
}
trt_pruefe('Unbekanntes Template ist nicht renderbar', !Templates::renderbar('klar'));
trt_pruefe('Nacht ist nicht renderbar (E-30)', !Templates::renderbar('nacht'));
trt_pruefe('Leere Vorlage ist nicht renderbar', !Templates::renderbar(''));
trt_pruefe('cssRegeln wirft bei unbekanntem Template', trt_wirft(static fn () => Templates::cssRegeln('klar')));
trt_pruefe('kopfHtml wirft bei unbekanntem Template', trt_wirft(static fn () => Templates::kopfHtml('klar', TRT_VEREIN, 'start')));
trt_pruefe('fussHtml wirft bei unbekanntem Template', trt_wirft(static fn () => Templates::fussHtml('klar', TRT_VEREIN, false)));
trt_pruefe('vorschauHtml wirft bei unbekanntem Template', trt_wirft(static fn () => Templates::vorschauHtml('klar', 'X')));
trt_pruefe('Vorschau lehnt unbekanntes Template ab', trt_wirft(static fn () => vc_designvorschau_html(DesignWerte::STANDARD, 'X', 'klar')));

// 2. Rendering aller drei Templates: Kopf mit Menue, Fuss, Vorschauinhalt, CSS.
foreach (Templates::AUSWAHL as $design) {
    $m = TRT_MARKEN[$design];
    $css = Templates::cssRegeln($design);
    trt_pruefe($design . ': CSS mit Root-Klasse .vc-vk', str_contains($css, '.vc-vk {'));

    $kopf = Templates::kopfHtml($design, TRT_VEREIN, 'start');
    trt_pruefe($design . ': Kopf hat Klasse ' . $m['kopf'], str_contains($kopf, 'class="' . $m['kopf'] . '"'));
    trt_pruefe($design . ': Kopf hat Hauptmenue mit Startseite', str_contains($kopf, '<nav aria-label="Hauptmenü">') && str_contains($kopf, 'href="index.php"'));
    trt_pruefe($design . ': Kopf zeigt den Vereinsnamen', str_contains($kopf, 'Beispielverein'));
    trt_pruefe($design . ': aktiver Menuepunkt erhaelt aria-current', str_contains(Templates::kopfHtml($design, TRT_VEREIN, 'aktuelles'), 'aria-current="page"'));

    $fuss = Templates::fussHtml($design, TRT_VEREIN, false);
    trt_pruefe($design . ': Fuss hat Klasse ' . $m['fuss'], str_contains($fuss, 'class="' . $m['fuss'] . '"'));
    trt_pruefe($design . ': Fuss ohne Login-Platzhalter (oeffentlich)', !str_contains($fuss, 'class="' . $m['login'] . '"'));
    trt_pruefe($design . ': Login-Platzhalter nur in der Vorschau', str_contains(Templates::fussHtml($design, TRT_VEREIN, true), 'class="' . $m['login'] . '"'));

    $inhalt = Templates::inhaltVorschauHtml($design, 'Beispielverein');
    trt_pruefe($design . ': Vorschauinhalt nicht leer und mit Vereinsnamen', $inhalt !== '' && str_contains($inhalt, 'Beispielverein'));
    trt_pruefe($design . ': Kopf enthaelt keinen Vorschauinhalt', !str_contains($kopf, $inhalt));
}

// 3. Live-Seite: Kopf, Menue und Fuss aus dem Template, Seiteninhalt darunter, kein Vorschauinhalt.
foreach (Templates::AUSWAHL as $design) {
    $m = TRT_MARKEN[$design];
    $live = vc_seite_html('start', 'Startseite', TRT_VEREIN, TRT_SEITENINHALT, Templates::startwerte($design), $design);
    trt_pruefe($design . ': Live enthaelt den Seiteninhalt', str_contains($live, TRT_SEITENINHALT));
    trt_pruefe($design . ': Live hat Template-Hauptcontainer', str_contains($live, '<main id="inhalt" class="inhalt vc-vk" tabindex="-1">'));
    trt_pruefe($design . ': Live hat Template-Kopf', str_contains($live, Templates::kopfHtml($design, TRT_VEREIN, 'start')));
    trt_pruefe($design . ': Live hat Template-Fuss ohne Login', str_contains($live, Templates::fussHtml($design, TRT_VEREIN, false)));
    trt_pruefe($design . ': Live ohne Login-Platzhalter', !str_contains($live, 'class="' . $m['login'] . '"'));
    trt_pruefe($design . ': Live ohne Vorschauinhalt', !str_contains($live, Templates::inhaltVorschauHtml($design, 'Beispielverein')));
    trt_pruefe($design . ': Live-Seite ohne Kopf aus der heutigen Darstellung', !str_contains($live, '<header class="kopf">'));
}

// 4. Vorschau gleich Live: gleiche Quelle fuer Kopf, Menue, Fuss und CSS.
foreach (Templates::AUSWAHL as $design) {
    $werte = Templates::startwerte($design);
    $vorschau = vc_designvorschau_html($werte, 'Beispielverein', $design);
    $live = vc_seite_html('start', 'Startseite', TRT_VEREIN, TRT_SEITENINHALT, $werte, $design);
    trt_pruefe($design . ': Vorschau-Kopf gleich Live-Kopf', str_contains($vorschau, Templates::kopfHtml($design, TRT_VEREIN, 'start')) && str_contains($live, Templates::kopfHtml($design, TRT_VEREIN, 'start')));
    trt_pruefe($design . ': Vorschau und Live nutzen dasselbe Template-CSS', str_contains($vorschau, Templates::cssRegeln($design)) && str_contains($live, Templates::cssRegeln($design)));
    trt_pruefe($design . ': Vorschau enthaelt den Platzhalterinhalt', str_contains($vorschau, Templates::inhaltVorschauHtml($design, 'Beispielverein')));
}

// 5. Ohne Vorlage und mit nicht renderbarer Vorlage: heutige Darstellung, kein Template-CSS.
$ohne = vc_seite_html('start', 'Startseite', TRT_VEREIN, TRT_SEITENINHALT, DesignWerte::STANDARD, '');
trt_pruefe('Ohne Vorlage: heutiger Kopf', str_contains($ohne, '<header class="kopf">'));
trt_pruefe('Ohne Vorlage: kein Template-CSS', !str_contains($ohne, '.vc-vk {'));
trt_pruefe('Ohne Vorlage: Seiteninhalt vorhanden', str_contains($ohne, TRT_SEITENINHALT));
$unbekannt = vc_seite_html('start', 'Startseite', TRT_VEREIN, TRT_SEITENINHALT, DesignWerte::STANDARD, 'klar');
trt_pruefe('Unbekannte Vorlage faellt auf die heutige Darstellung zurueck', str_contains($unbekannt, '<header class="kopf">'));

// 6. Overrides bleiben beim Wechsel des Templates unveraendert (E-34).
$overrides = Templates::overrides('sport', ['farbe_primaer' => '#ff0000', 'abstand' => 'kompakt']);
trt_pruefe('Overrides: nur Abweichungen gespeichert', $overrides === ['farbe_primaer' => '#ff0000', 'abstand' => 'kompakt']);
$nachWechsel = Templates::vollstaendig('schlicht', $overrides);
trt_pruefe('Wechsel: Abweichung Hauptfarbe bleibt', $nachWechsel['farbe_primaer'] === '#ff0000');
trt_pruefe('Wechsel: Abweichung Abstand bleibt', $nachWechsel['abstand'] === 'kompakt');
trt_pruefe('Wechsel: Startwert des neuen Templates fuer den Rest', $nachWechsel['schrift_ueberschrift'] === 'serif');
trt_pruefe('Wechsel: uebrige Felder gleich Startwert Schlicht', $nachWechsel['farbe_akzent'] === Templates::startwerte('schlicht')['farbe_akzent']);

// 7. Bestaetigung und Vorlagenauswahl (Verhalten der Funktionen, kein Lesen des Quelltextes).
// Die Adminseite web/admin/designwerte.php braucht HTTP und Sitzung; geprueft werden die Funktionen, die sie aufruft.
$trt_schreibaufrufe = 0;
$trt_schreiben = function (array $e, array $g, string $b) use (&$trt_schreibaufrufe): array {
    $trt_schreibaufrufe++;
    return ['ok' => true, 'konflikt' => false, 'fehler' => [], 'geaendert' => ['farbe_primaer']];
};
$trt_eingabe = DesignWerte::STANDARD + ['design' => 'sport'];
$trt_stand = DesignWerte::STANDARD + ['design' => ''];

$trt_ohne = dw_bestaetigt_speichern($trt_eingabe, $trt_stand, 'Test', false, $trt_schreiben);
trt_pruefe('Admin: ohne Bestaetigung wird nichts geschrieben', $trt_schreibaufrufe === 0 && $trt_ohne['ok'] === false);

$trt_mit = dw_bestaetigt_speichern($trt_eingabe, $trt_stand, 'Test', true, $trt_schreiben);
trt_pruefe('Admin: mit Bestaetigung wird genau einmal geschrieben', $trt_schreibaufrufe === 1 && $trt_mit['ok'] === true);

trt_pruefe('Admin: Vorlagen-Whitelist gleich Templates::AUSWAHL', DesignWerte::DESIGNE === Templates::AUSWAHL);
foreach (Templates::AUSWAHL as $trt_design) {
    trt_pruefe($trt_design . ': wird vom Speichern angenommen', DesignWerte::pruefeDesign($trt_design) === null);
}
trt_pruefe('Admin: keine Vorlage (heutige Darstellung) wird angenommen', DesignWerte::pruefeDesign('') === null);
trt_pruefe('Admin: Klar wird abgelehnt (E-30)', DesignWerte::pruefeDesign('klar') !== null);
trt_pruefe('Admin: Nacht wird abgelehnt (E-30)', DesignWerte::pruefeDesign('nacht') !== null);
trt_pruefe('Admin: Liste betroffener Seiten ist nicht leer', dw_betroffene_seiten() !== []);

// 8. Platzhalter-Ausnahme (M4-10, Korrektur 2): Platzhalterinhalt steht nur in der Vorschau, nie auf der Live-Seite.
// Platzhaltertexte stammen woertlich aus den Template-Dateien (templates/sport.php, vereinsseite.php, schlicht.php).
$trt_live_marken = ['Platzhaltertext', 'Muster SV e. V.', 'Sponsor 1', 'Nachricht 1', 'Spiel 1', 'Gegner A', 'Benutzername'];
$trt_vorschau_marken = [
    'sport' => ['Platzhaltertext', 'Willkommen beim Muster SV e. V.', 'Spiel 1', 'Gegner A', 'Jetzt mitmachen', 'Benutzername'],
    'vereinsseite' => ['Platzhaltertext', 'Willkommen beim Muster SV e. V.', 'Sponsor 1', 'Nachricht 1', 'Gegner A', 'Benutzername'],
    'schlicht' => ['Platzhaltertext', 'Willkommen beim Muster SV e. V.', 'Mitteilung', 'Benutzername'],
];
foreach (Templates::AUSWAHL as $design) {
    $live = vc_seite_html('start', 'Startseite', TRT_VEREIN, TRT_SEITENINHALT, Templates::startwerte($design), $design);
    $vorschau = vc_designvorschau_html(Templates::startwerte($design), 'Muster SV e. V.', $design);

    $live_ohne_platzhalter = true;
    foreach ($trt_live_marken as $marke) {
        if (str_contains($live, $marke)) {
            $live_ohne_platzhalter = false;
        }
    }
    trt_pruefe($design . ': Live-Seite ohne Platzhaltertexte', $live_ohne_platzhalter);

    $vorschau_mit_platzhalter = true;
    foreach ($trt_vorschau_marken[$design] as $marke) {
        if (!str_contains($vorschau, $marke)) {
            $vorschau_mit_platzhalter = false;
        }
    }
    trt_pruefe($design . ': Vorschau mit Platzhaltertexten aus der Template-Datei', $vorschau_mit_platzhalter);
}

echo $trt_anzahl . ' Pruefungen, ' . count($trt_fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($trt_fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($trt_fehlgeschlagen === [] ? 0 : 1);
