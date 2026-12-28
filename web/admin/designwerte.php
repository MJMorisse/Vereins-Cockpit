<?php
declare(strict_types=1);

/*
 * Adminseite Designwerte (M3-02, Konzept Abschnitt 9, Eintrag vom 25.12.2026; M4-10, E-30 bis E-34; M3-07.3, E-35 bis E-38).
 * Nur nach Anmeldung, mit CSRF-Pruefung. Kein SQL hier: Zugriff nur ueber web/kern/gestaltung/designwerte_schnittstelle.php.
 * Aufbau: Hauptübersicht "Designwerte pflegen" mit drei Bereichen: Vorlage, Vereinsfarben (bis zu drei, leer = nicht gesetzt), Schriften, Logo und Abstand (M3-08).
 * Detailbereich: Hauptfarbe und Nebenfarbe (abgeleitet aus Vereinsfarbe 1 und 2), Akzentfarbe (Standard = Vereinsfarbe 3, E-36),
 * Textfarbe und Hintergrundfarbe (nur hier, E-37). Abgeleitete Werte haben einen Haken "Standard verwenden".
 * Ablauf: "Pruefen" zeigt die geaenderten Felder, die Auswirkung und die betroffenen oeffentlichen Seiten.
 * "Speichern" schreibt erst nach der Bestaetigung (Feld bestaetigt=1). Funktioniert ohne JavaScript.
 * Vorschau (E-16, E-31): Darstellung mit Uebernahmen (E-37, E-38) wie beim Speichern, ohne Speichern. Kontrast (M3-04, E-17): nicht blockierende Hinweise.
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';
require_once __DIR__ . '/../kern/gestaltung/bestaetigung.php';
require_once __DIR__ . '/../kern/gestaltung/vorschau.php';
require_once __DIR__ . '/../kern/gestaltung/kontrast.php';
require_once __DIR__ . '/../kern/gestaltung/DesignSpeicher.php';
require_once __DIR__ . '/../kern/gestaltung/templates/Templates.php';

function dwa_h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function dwa_post(string $schluessel): string
{
    return is_string($_POST[$schluessel] ?? null) ? $_POST[$schluessel] : '';
}

const DWA_BEZEICHNUNG = [
    'design' => 'Vorlage',
    'vereinsfarbe_1' => 'Vereinsfarbe 1 (Hauptfarbe)',
    'vereinsfarbe_2' => 'Vereinsfarbe 2 (Nebenfarbe)',
    'vereinsfarbe_3' => 'Vereinsfarbe 3 (Standard der Akzentfarbe)',
    'farbe_primaer' => 'Hauptfarbe',
    'farbe_sekundaer' => 'Nebenfarbe',
    'farbe_akzent' => 'Akzentfarbe',
    'farbe_text' => 'Textfarbe',
    'farbe_hintergrund' => 'Hintergrundfarbe',
    'schrift_ueberschrift' => 'Schrift Überschriften',
    'schrift_fliesstext' => 'Schrift Fließtext',
    'logo_position' => 'Logo-Ausrichtung',
    'abstand' => 'Abstand',
];

/* Hauptansicht: Vereinsfarben (E-37). Leer = nicht gesetzt, nicht #000000. */
const DWA_VEREINSFARBEN = [
    'vereinsfarbe_1' => 'Vereinsfarbe 1 (Hauptfarbe)',
    'vereinsfarbe_2' => 'Vereinsfarbe 2 (Nebenfarbe)',
    'vereinsfarbe_3' => 'Vereinsfarbe 3 (Standard der Akzentfarbe)',
];

/* Detailbereich: Farben in dieser Reihenfolge (E-36, E-37). */
const DWA_DETAIL_FARBEN = ['farbe_primaer', 'farbe_sekundaer', 'farbe_akzent', 'farbe_text', 'farbe_hintergrund'];

/* Abgeleitete Seitenfarben mit Haken "Standard verwenden" => Quelle (E-36, E-37). Text und Hintergrund haben keinen Haken. */
const DWA_ABGELEITET = [
    'farbe_primaer' => 'vereinsfarbe_1',
    'farbe_sekundaer' => 'vereinsfarbe_2',
    'farbe_akzent' => 'vereinsfarbe_3',
];

/* Auswahl Vorlage (E-30, E-35): Schluessel => Anzeige. Leer = keine Vorlage, heutige Darstellung. */
const DWA_VORLAGE_NAMEN = [
    '' => 'Keine Vorlage (heutige Darstellung)',
    'sport' => 'Sport',
    'vereinsseite' => 'Klubhaus',
    'schlicht' => 'Schlicht',
];

/* Auswahllisten (Schluessel => Anzeige). Werte kommen aus web/kern/gestaltung/DesignWerte.php. */
const DWA_AUSWAHL = [
    'schrift_ueberschrift' => ['serif' => 'Serifenschrift', 'arial' => 'Arial'],
    'schrift_fliesstext' => ['serif' => 'Serifenschrift', 'arial' => 'Arial'],
    'logo_position' => ['links' => 'links', 'mitte' => 'Mitte', 'rechts' => 'rechts'],
    'abstand' => ['kompakt' => 'kompakt', 'normal' => 'normal', 'grosszuegig' => 'großzügig'],
];

/* Kontrastanzeige je Vorlage (M3-04, Regel E-17; M4-10, Korrektur 1): nur die Paare, die die Vorlage ausgibt. Nur Hinweis, nie blockierend. */
function dwa_kontrast_html(array $werte, string $design): string
{
    $pruefung = DesignWerte::pruefe($werte, $design);
    if ($pruefung['fehler'] !== []) {
        return '<p class="hinweis">Der Kontrast wird angezeigt, sobald alle Farben gültig sind.</p>';
    }
    $voll = DesignWerte::vervollstaendigen($pruefung['werte']);
    $html = '<ul class="kontrast">';
    foreach (DesignWerte::kontrastPaare($design) as [$text, $hintergrund]) {
        $bezeichnung = DWA_BEZEICHNUNG[$text] . ' auf ' . DWA_BEZEICHNUNG[$hintergrund];
        $bewertung = Kontrast::bewerte($voll[$text], $voll[$hintergrund]);
        $zahl = dwa_h(Kontrast::formatiere($bewertung['verhaeltnis']));
        $mindest = dwa_h(number_format($bewertung['mindestwert'], 1, ',', ''));
        $html .= '<li>' . dwa_h($bezeichnung) . ': ' . $zahl . ':1';
        $html .= $bewertung['ausreichend']
            ? ' (ausreichend, Mindestwert ' . $mindest . ':1)'
            : ' <strong>Warnung:</strong> unter dem Mindestwert ' . $mindest . ':1';
        $html .= '</li>';
    }
    return $html . '</ul>';
}

/* Anzeige eines Werts in der Prüfliste: leere Vereinsfarbe heißt "nicht gesetzt". */
function dwa_wert_anzeige(string $schluessel, string $wert): string
{
    if (array_key_exists($schluessel, DWA_VEREINSFARBEN) && $wert === '') {
        return 'nicht gesetzt';
    }
    return $wert;
}

/**
 * Farbfelder vor der Prüfung (M3-07.3, E-37, E-38).
 * "nicht gesetzt" macht eine Vereinsfarbe leer. "Standard verwenden" ersetzt die abgeleitete Seitenfarbe durch den Wert,
 * den Vereinsfarben und Vorlage ergeben (Templates::basis, dieselbe Ableitung wie bei der Ausgabe).
 * Fehler in den Vereinsfarben lassen die Eingabe unverändert; die Prüfung meldet sie dann.
 *
 * @param array<string, string> $eingabe
 * @return array<string, string>
 */
function dwa_farben_verarbeiten(array $eingabe, string $designGueltig): array
{
    foreach (array_keys(DWA_VEREINSFARBEN) as $s) {
        if (dwa_post('leer_' . $s) === '1') {
            $eingabe[$s] = '';
        }
    }
    $vorab = DesignWerte::pruefe(array_diff_key($eingabe, DWA_ABGELEITET), $designGueltig);
    if ($vorab['fehler'] !== []) {
        return $eingabe;
    }
    $abgeleitet = Templates::basis(
        $designGueltig === '' ? null : $designGueltig,
        DesignWerte::vervollstaendigen($vorab['werte'])
    );
    foreach (array_keys(DWA_ABGELEITET) as $seitenfarbe) {
        if (dwa_post('standard_' . $seitenfarbe) === '1') {
            $eingabe[$seitenfarbe] = $abgeleitet[$seitenfarbe];
        }
    }
    return $eingabe;
}

/**
 * Vorschau nach E-31 (M3-07.3): Uebernahmen (E-37, E-38) mit derselben Funktion und derselben Bedingung wie beim Speichern,
 * danach die wirksamen Werte wie auf der Live-Seite (Templates). Schreibt nichts.
 * Die gespeicherten Rohwerte kommen ueber DesignSpeicher::ladeMarkierungen(); fehlen sie, gibt es keine Uebernahme.
 *
 * @param array<string, string> $neu validierte, vollstaendige neue Werte
 * @param array<string, string> $alt Werte beim Oeffnen (vollstaendig)
 * @return array<string, string>
 */
function dwa_vorschau_werte(array $neu, array $alt, string $designGesehen, string $designNeu): array
{
    $dbRoh = [];
    try {
        $dbRoh = (new DesignSpeicher(dw_verbindung()))->ladeMarkierungen(DW_VEREIN_ID)['roh'];
    } catch (Throwable $e) {
        error_log('VC Admin Designwerte Vorschau: Lesefehler (Details nicht protokolliert).');
    }
    $vomBenutzer = array_column(DesignSpeicher::aenderungen($alt, $neu), 'schluessel');
    if ($designNeu !== $designGesehen) {
        $vomBenutzer[] = DesignWerte::DESIGN_SCHLUESSEL;
    }
    $uebernahme = DesignSpeicher::uebernahmenAnwenden($dbRoh, $neu, $vomBenutzer);
    $designZiel = $designNeu === '' ? null : $designNeu;
    // Leere Overrides sind Marker fuer "kein Override" (E-34): sie zaehlen nicht, der Startwert bzw. die Ableitung gilt.
    $overrides = array_filter(
        Templates::overrides($designZiel, $uebernahme['neu']),
        static fn (string $wert): bool => $wert !== ''
    );
    return Templates::vollstaendig($designZiel, $overrides);
}

$angemeldet = vc_admin_angemeldet();
if ($angemeldet === null) {
    vc_admin_weiterleiten('login.php');
}
$benutzerName = is_string($angemeldet) && $angemeldet !== '' ? $angemeldet : 'Admin (Name nicht ermittelbar)';
$token = vc_admin_csrf_token();
$schluessel = DesignSpeicher::schluessel();

$meldungen = [];
$hinweis = null;
$stufe = 'formular';   // formular | pruefen | gespeichert
$anzeige = null;      // Werte fuer das Formular (null = aus der Datenbank lesen)
$stand = null;        // Werte beim Oeffnen (Hidden-Felder)
$standardAn = [];     // Haken "Standard verwenden" je abgeleiteter Seitenfarbe
$vorschauWerte = null; // Werte der Vorschau nach E-31 (mit Uebernahmen), null = Formularwerte
$geaendert = [];
$pruefListe = [];
$auswirkung = [];
$anzeigeDesign = '';
$standDesign = '';
$kontrastHinweise = [];
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($methode === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $aktion = dwa_post('aktion');
    $eingabe = [];
    $gesehenRoh = [];
    foreach ($schluessel as $s) {
        $eingabe[$s] = dwa_post('wert_' . $s);
        $gesehenRoh[$s] = dwa_post('gesehen_' . $s);
    }
    $vorlageSchluessel = DesignWerte::DESIGN_SCHLUESSEL;
    $designGesehen = dwa_post('gesehen_' . $vorlageSchluessel);
    $designEingabe = array_key_exists('wert_' . $vorlageSchluessel, $_POST)
        ? dwa_post('wert_' . $vorlageSchluessel)
        : $designGesehen;
    $bestaetigt = dwa_post('bestaetigt') === '1';

    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif ($aktion === 'pruefen' || $aktion === 'speichern') {
        $stand = $gesehenRoh;
        $standDesign = $designGesehen;
        $anzeigeDesign = $designEingabe;
        $designGueltig = DesignWerte::pruefeDesign($designEingabe) === null ? $designEingabe : '';
        $eingabe = dwa_farben_verarbeiten($eingabe, $designGueltig);
        foreach (array_keys(DWA_ABGELEITET) as $seitenfarbe) {
            $standardAn[$seitenfarbe] = dwa_post('standard_' . $seitenfarbe) === '1';
        }
        $anzeige = $eingabe;
        $pruefung = DesignWerte::pruefe($eingabe, $designGueltig);
        $kontrastHinweise = $pruefung['fehler'] === [] ? $pruefung['warnungen'] : [];
        $gesehenPruefung = DesignWerte::pruefe($gesehenRoh);
        $designFehler = DesignWerte::pruefeDesign($designEingabe);
        if ($pruefung['fehler'] !== [] || $designFehler !== null) {
            foreach ($pruefung['fehler'] as $s => $text) {
                $meldungen[] = (DWA_BEZEICHNUNG[$s] ?? $s) . ': ' . $text;
            }
            if ($designFehler !== null) {
                $meldungen[] = DWA_BEZEICHNUNG[$vorlageSchluessel] . ': ' . $designFehler;
            }
        } elseif ($gesehenPruefung['fehler'] !== [] || DesignWerte::pruefeDesign($designGesehen) !== null) {
            $meldungen[] = DesignSpeicher::STAND_MELDUNG;
        } else {
            $neu = DesignWerte::vervollstaendigen($pruefung['werte']);
            $alt = DesignWerte::vervollstaendigen($gesehenPruefung['werte']);
            $geaendert = array_column(DesignSpeicher::aenderungen($alt, $neu), 'schluessel');
            if ($designEingabe !== $designGesehen) {
                array_unshift($geaendert, $vorlageSchluessel);
            }
            if ($aktion === 'pruefen') {
                if ($geaendert === []) {
                    $hinweis = "Es gibt keine \u{c4}nderung.";
                } else {
                    foreach ($geaendert as $s) {
                        if ($s === $vorlageSchluessel) {
                            $pruefListe[] = [DWA_BEZEICHNUNG[$s], DWA_VORLAGE_NAMEN[$designGesehen], DWA_VORLAGE_NAMEN[$designEingabe]];
                        } else {
                            $pruefListe[] = [
                                DWA_BEZEICHNUNG[$s],
                                dwa_wert_anzeige($s, (string) $alt[$s]),
                                dwa_wert_anzeige($s, (string) $neu[$s]),
                            ];
                        }
                    }
                    $auswirkung = DesignSpeicher::auswirkungen($geaendert);
                    $vorschauWerte = dwa_vorschau_werte($neu, $alt, $designGesehen, $designEingabe);
                    $stufe = 'pruefen';
                }
            } else {
                // Speichern nur mit Bestaetigung (bestaetigt=1), Pruefung der Vorlage: web/kern/gestaltung/bestaetigung.php.
                $ergebnis = dw_bestaetigt_speichern(
                    $eingabe + [$vorlageSchluessel => $designEingabe],
                    $gesehenRoh + [$vorlageSchluessel => $designGesehen],
                    $benutzerName,
                    $bestaetigt,
                    'dw_speichern'
                );
                if ($ergebnis['ok']) {
                    $hinweis = $ergebnis['geaendert'] === []
                        ? "Es gab keine \u{c4}nderung."
                        : 'Die Designwerte wurden gespeichert.';
                    $stufe = 'gespeichert';
                    $anzeige = null;
                    $stand = null;
                } elseif ($ergebnis['konflikt']) {
                    // Stand-Schutz: nichts geschrieben. Formular mit den aktuellen Werten neu laden.
                    $meldungen = $ergebnis['fehler'];
                    $anzeige = null;
                    $stand = null;
                } else {
                    $meldungen = $ergebnis['fehler'];
                }
            }
        }
    } else {
        $meldungen[] = 'Diese Aktion ist nicht bekannt.';
    }
}

/* Formularwerte: aus der Datenbank, wenn nichts anderes vorliegt. */
$lesefehler = false;
if ($anzeige === null) {
    $aktuell = dw_lesen();
    $vorlage = dw_lesen_vorlage();
    if ($aktuell === null || $vorlage === null) {
        $lesefehler = true;
    } else {
        $anzeige = $aktuell;
        $stand = $aktuell;
        $anzeigeDesign = $vorlage;
        $standDesign = $vorlage;
        // Haken "Standard verwenden": gesetzt, wenn der gespeicherte Wert dem abgeleiteten Wert entspricht.
        $abgeleitetAnzeige = Templates::basis($vorlage === '' ? null : $vorlage, $aktuell);
        foreach (array_keys(DWA_ABGELEITET) as $seitenfarbe) {
            $standardAn[$seitenfarbe] = strtolower($aktuell[$seitenfarbe]) === strtolower($abgeleitetAnzeige[$seitenfarbe]);
        }
    }
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Designwerte pflegen</title>
<style>
body { font-family: sans-serif; margin: 1rem; line-height: 1.5; max-width: 40rem; }
input, select, button { font-size: 1rem; min-height: 44px; box-sizing: border-box; }
input, select { width: 100%; max-width: 30rem; padding: .4rem; }
input[type=color] { width: 6rem; padding: .2rem; }
button { padding: .5rem 1.2rem; margin-top: .5rem; }
:focus-visible { outline: 3px solid #1a5fb4; }
.fehler { border: 2px solid #b00020; padding: .5rem 1rem; color: #b00020; }
.hinweis { font-size: .9em; color: #444; }
fieldset { border: 1px solid #999; padding: 1rem; margin-bottom: 1rem; }
details { border: 1px solid #999; padding: .5rem 1rem; margin-bottom: 1rem; }
summary { min-height: 44px; display: flex; align-items: center; cursor: pointer; }
</style>
</head>
<body>
<p><a href="index.php">Zur&uuml;ck zum Adminbereich</a></p>
<h1>Designwerte pflegen</h1>
<?php if ($hinweis !== null): ?>
<p role="status"><?= dwa_h($hinweis) ?></p>
<?php endif; ?>
<?php if ($meldungen !== []): ?>
<div role="alert" class="fehler"><ul>
<?php foreach ($meldungen as $meldung): ?>
<li><?= dwa_h($meldung) ?></li>
<?php endforeach; ?>
</ul></div>
<?php endif; ?>

<?php if ($kontrastHinweise !== []): ?>
<div role="status" class="hinweis">
<p>Hinweis zum Kontrast (nicht blockierend, Speichern bleibt m&ouml;glich):</p>
<ul>
<?php foreach ($kontrastHinweise as $text): ?>
<li><?= dwa_h($text) ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>

<?php if (!$lesefehler && $stufe !== 'pruefen'): ?>
<?php $uebersichtGespeichert = dw_lesen(); $uebersichtVorlage = dw_lesen_vorlage(); ?>
<?php if ($uebersichtGespeichert === null || $uebersichtVorlage === null): ?>
<p role="alert" class="fehler"><?= dwa_h(DW_MELDUNG_LESEN) ?></p>
<?php else: ?>
<section aria-labelledby="dw-uebersicht">
<h2 id="dw-uebersicht">&Uuml;bersicht (gespeicherter Stand)</h2>
<ul>
<li><strong>Vorlage:</strong> <?= dwa_h(DWA_VORLAGE_NAMEN[$uebersichtVorlage] ?? DWA_VORLAGE_NAMEN[''])  ?> (<a href="#bereich-vorlage">zur Eingabe</a>)</li>
<li><strong>Vereinsfarben:</strong>
 1: <?= dwa_h(dwa_wert_anzeige('vereinsfarbe_1', (string) $uebersichtGespeichert['vereinsfarbe_1'])) ?>,
 2: <?= dwa_h(dwa_wert_anzeige('vereinsfarbe_2', (string) $uebersichtGespeichert['vereinsfarbe_2'])) ?>,
 3: <?= dwa_h(dwa_wert_anzeige('vereinsfarbe_3', (string) $uebersichtGespeichert['vereinsfarbe_3'])) ?>
 (<a href="#bereich-vereinsfarben">zur Eingabe</a>)</li>
<li><strong>Schriften, Logo und Abstand:</strong>
 &Uuml;berschrift <?= dwa_h(DWA_AUSWAHL['schrift_ueberschrift'][$uebersichtGespeichert['schrift_ueberschrift']] ?? $uebersichtGespeichert['schrift_ueberschrift']) ?>,
 Flie&szlig;text <?= dwa_h(DWA_AUSWAHL['schrift_fliesstext'][$uebersichtGespeichert['schrift_fliesstext']] ?? $uebersichtGespeichert['schrift_fliesstext']) ?>,
 Logo <?= dwa_h(DWA_AUSWAHL['logo_position'][$uebersichtGespeichert['logo_position']] ?? $uebersichtGespeichert['logo_position']) ?>,
 Abstand <?= dwa_h(DWA_AUSWAHL['abstand'][$uebersichtGespeichert['abstand']] ?? $uebersichtGespeichert['abstand']) ?>
 (<a href="#bereich-schriften">zur Eingabe</a>)</li>
</ul>
<p class="hinweis">Gespeicherte Werte wirken nach dem Speichern auf den &ouml;ffentlichen Seiten. Haupt-, Neben-, Akzent-, Text- und Hintergrundfarbe sind im Detailbereich unten einstellbar.</p>
</section>
<?php endif; ?>
<?php endif; ?>

<?php if ($lesefehler): ?>
<p role="alert" class="fehler"><?= dwa_h(DW_MELDUNG_LESEN) ?></p>
<p><a href="designwerte.php">Erneut laden</a></p>

<?php elseif ($stufe === 'pruefen'): ?>
<h2>Pr&uuml;fen vor dem Speichern</h2>
<p>Folgende Felder werden ge&auml;ndert:</p>
<ul>
<?php foreach ($pruefListe as $zeile): ?>
<li><?= dwa_h($zeile[0]) ?>: <?= dwa_h($zeile[1]) ?> &rarr; <?= dwa_h($zeile[2]) ?></li>
<?php endforeach; ?>
</ul>
<h3>Auswirkung</h3>
<ul>
<?php foreach ($auswirkung as $text): ?>
<li><?= dwa_h($text) ?></li>
<?php endforeach; ?>
</ul>
<h3>Betroffene &ouml;ffentliche Seiten</h3>
<p class="hinweis">Kopf und Fu&szlig; sind auf allen Seiten gemeinsam. Die &Auml;nderung betrifft deshalb alle Seiten dieser Liste.</p>
<ul>
<?php foreach (dw_betroffene_seiten() as $seite): ?>
<li><?= dwa_h($seite) ?></li>
<?php endforeach; ?>
</ul>
<form method="post" action="designwerte.php">
<input type="hidden" name="csrf_token" value="<?= dwa_h($token) ?>">
<input type="hidden" name="bestaetigt" value="1">
<input type="hidden" name="wert_<?= dwa_h(DesignWerte::DESIGN_SCHLUESSEL) ?>" value="<?= dwa_h($anzeigeDesign) ?>">
<input type="hidden" name="gesehen_<?= dwa_h(DesignWerte::DESIGN_SCHLUESSEL) ?>" value="<?= dwa_h($standDesign) ?>">
<?php foreach ($schluessel as $s): ?>
<input type="hidden" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h($anzeige[$s]) ?>">
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
<?php endforeach; ?>
<p class="hinweis">Mit Speichern best&auml;tigen Sie diese &Auml;nderung.</p>
<button type="submit" name="aktion" value="speichern">Speichern</button>
</form>
<p><a href="designwerte.php">Abbrechen (nichts wird gespeichert)</a></p>

<?php else: ?>
<form method="post" action="designwerte.php">
<input type="hidden" name="csrf_token" value="<?= dwa_h($token) ?>">
<fieldset id="bereich-vorlage">
<legend>Vorlage</legend>
<p>
<label for="wert_design">Vorlage</label><br>
<select id="wert_design" name="wert_design">
<?php foreach (DWA_VORLAGE_NAMEN as $wert => $text): ?>
<option value="<?= dwa_h((string) $wert) ?>"<?= $anzeigeDesign === (string) $wert ? ' selected' : '' ?>><?= dwa_h($text) ?></option>
<?php endforeach; ?>
</select>
<input type="hidden" name="gesehen_design" value="<?= dwa_h($standDesign) ?>">
</p>
<p class="hinweis">Die Vorlage legt Layout und Startwerte fest. Gespeichert werden nur Abweichungen. Beim Wechsel bleiben bestehende Abweichungen erhalten.</p>
</fieldset>
<fieldset id="bereich-vereinsfarben">
<legend>Vereinsfarben</legend>
<p class="hinweis">Bis zu drei Vereinsfarben: Vereinsfarbe 1 ist die Hauptfarbe, Vereinsfarbe 2 die Nebenfarbe, Vereinsfarbe 3 der Standard der Akzentfarbe. Eine nicht gesetzte Farbe bitte mit "nicht gesetzt" kennzeichnen; sie wird nicht als Schwarz gespeichert.</p>
<?php foreach (DWA_VEREINSFARBEN as $s => $titel): ?>
<?php $gesetzt = (string) ($anzeige[$s] ?? ''); ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h($titel) ?></label><br>
<input type="color" id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h($gesetzt !== '' ? $gesetzt : '#ffffff') ?>">
<label><input type="checkbox" name="leer_<?= dwa_h($s) ?>" value="1"<?= $gesetzt === '' ? ' checked' : '' ?>> nicht gesetzt</label>
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h((string) ($stand[$s] ?? '')) ?>">
</p>
<?php endforeach; ?>
</fieldset>
<fieldset id="bereich-schriften">
<legend>Schriften, Logo und Abstand</legend>
<?php foreach (['schrift_ueberschrift', 'schrift_fliesstext', 'logo_position', 'abstand'] as $s): ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?></label><br>
<select id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>">
<?php foreach (DWA_AUSWAHL[$s] as $wert => $text): ?>
<option value="<?= dwa_h((string) $wert) ?>"<?= $anzeige[$s] === (string) $wert ? ' selected' : '' ?>><?= dwa_h($text) ?></option>
<?php endforeach; ?>
</select>
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
</p>
<?php endforeach; ?>
</fieldset>
<details>
<summary>Detailbereich: Farben</summary>
<fieldset>
<legend>Farben</legend>
<p class="hinweis">Hauptfarbe, Nebenfarbe und Akzentfarbe sind aus den Vereinsfarben abgeleitet. Mit dem Haken "Standard verwenden" gilt die Ableitung; ohne Haken gilt der Wert im Feld als Überschreibung. Textfarbe und Hintergrundfarbe haben feste Standardwerte.</p>
<?php foreach (DWA_DETAIL_FARBEN as $s): ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?></label><br>
<input type="color" id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h($anzeige[$s]) ?>">
<?php if (array_key_exists($s, DWA_ABGELEITET)): ?>
<br><label><input type="checkbox" name="standard_<?= dwa_h($s) ?>" value="1"<?= !empty($standardAn[$s]) ? ' checked' : '' ?>> Standard verwenden (aus <?= dwa_h(DWA_BEZEICHNUNG[DWA_ABGELEITET[$s]]) ?>)</label>
<?php endif; ?>
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
</p>
<?php endforeach; ?>
<?= dwa_kontrast_html($anzeige, $anzeigeDesign) ?>
</fieldset>
</details>
<p class="hinweis">Eine Pr&uuml;fung zeigt vor dem Speichern die Auswirkung. Gespeichert wird erst nach der Best&auml;tigung.</p>
<button type="submit" name="aktion" value="pruefen">Pr&uuml;fen</button>
</form>
<?php endif; ?>
<?php if (!$lesefehler && $stufe !== 'gespeichert' && $anzeige !== null): ?>
<section aria-labelledby="dw-vorschau">
<h2 id="dw-vorschau">Vorschau</h2>
<p class="hinweis">Die Vorschau zeigt die eingegebenen Werte. Es wird nichts gespeichert.</p>
<?php try { echo vc_designvorschau_html($vorschauWerte ?? $anzeige, 'Beispielverein', $anzeigeDesign === '' ? null : $anzeigeDesign); } catch (InvalidArgumentException $ausnahme) { ?>
<p role="status">Die Vorschau ist erst verf&uuml;gbar, wenn alle Eingaben g&uuml;ltig sind.</p>
<?php } ?>
</section>
<?php endif; ?>
</body>
</html>
