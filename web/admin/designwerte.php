<?php
declare(strict_types=1);

/*
 * Adminseite Designwerte (M3-02, Konzept Abschnitt 9, Eintrag vom 25.12.2026; M4-10, E-30 bis E-34).
 * Nur nach Anmeldung, mit CSRF-Pruefung. Kein SQL hier: Zugriff nur ueber web/kern/gestaltung/designwerte_schnittstelle.php.
 * Ablauf: "Pruefen" zeigt die geaenderten Felder, die Auswirkung und die betroffenen oeffentlichen Seiten.
 * "Speichern" schreibt erst nach der Bestaetigung (Feld bestaetigt=1). Funktioniert ohne JavaScript.
 * Vorlage (Feld design): keine Vorlage, Sport, Vereinsseite oder Schlicht (E-30, E-34).
 * Vorschau (M3-03, E-31): nur Darstellung der eingegebenen Werte, ohne Speichern. Kontrast (M3-04): nicht blockierende Hinweise, Regel E-17.
 * Leere Vereinsfarben sind nicht gesetzt (E-38): Sie bleiben leer, die Vorschau zeigt den Fallback.
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';
require_once __DIR__ . '/../kern/gestaltung/bestaetigung.php';
require_once __DIR__ . '/../kern/gestaltung/vorschau.php';
require_once __DIR__ . '/../kern/gestaltung/kontrast.php';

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
    'vereinsfarbe_1' => 'Vereinsfarbe 1',
    'vereinsfarbe_2' => 'Vereinsfarbe 2',
    'vereinsfarbe_3' => 'Vereinsfarbe 3',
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

/* Eingabe: bis zu drei Vereinsfarben (E-15, E-37), Text und Hintergrund (Standard E-37) sowie Akzent (Override mit abgeleitetem Standard, E-37; Detailbereich). */
const DWA_FARBEN = ['vereinsfarbe_1', 'vereinsfarbe_2', 'vereinsfarbe_3'];
const DWA_TEXTFARBEN = ['farbe_text', 'farbe_hintergrund'];

/* Platzhalter des Farbwaehlers fuer leere (nicht gesetzte) Felder. Er wird nie als Farbwert gespeichert (E-38). */
const DWA_PLATZHALTER = '#ffffff';

/* Farbwert fuer den Farbwaehler: gueltiges #RRGGBB, sonst Weiss (Platzhalter fuer leere Vereinsfarben). */
function dwa_farbwert(string $wert): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $wert) === 1 ? strtolower($wert) : DWA_PLATZHALTER;
}

/* Abgeleiteter Standard der Akzentfarbe (E-37, E-38): Vereinsfarbe 3, sonst Vereinsfarbe 1, sonst Startwert der Vorlage. */
function dwa_akzent_standard(array $werte, string $design): string
{
    return DesignWerte::ableiten([
        'vereinsfarbe_1' => (string) ($werte['vereinsfarbe_1'] ?? ''),
        'vereinsfarbe_2' => (string) ($werte['vereinsfarbe_2'] ?? ''),
        'vereinsfarbe_3' => (string) ($werte['vereinsfarbe_3'] ?? ''),
    ], DesignWerte::startwerteFuer($design))['farbe_akzent'];
}

/* Anzeige eines Farbwerts; leer = nicht gesetzt. */
function dwa_farbtext(string $wert): string
{
    return $wert === '' ? 'nicht gesetzt' : $wert;
}

/* Abgeleitete Rollen (E-37) als Hinweis unter den Vereinsfarben. Nur bei gueltigen Eingaben. */
function dwa_abgeleitet_html(array $werte, string $design): string
{
    if (DesignWerte::pruefe($werte, $design)['fehler'] !== []) {
        return '';
    }
    $voll = DesignWerte::vervollstaendigen($werte, $design);
    return '<p class="hinweis">Daraus abgeleitet:</p><ul class="hinweis">'
        . '<li>Hauptfarbe: ' . dwa_h($voll['farbe_primaer']) . '</li>'
        . '<li>Nebenfarbe: ' . dwa_h($voll['farbe_sekundaer']) . '</li>'
        . '</ul>';
}

/* Auswahl Vorlage (E-30): Schluessel => Anzeige. Leer = keine Vorlage, heutige Darstellung. */
const DWA_VORLAGE_NAMEN = [
    '' => 'Keine Vorlage (heutige Darstellung)',
    'sport' => 'Sport',
    'vereinsseite' => 'Vereinsseite',
    'schlicht' => 'Schlicht',
];

/* Kontrastanzeige je Vorlage (M3-04, Regel E-17; M4-10, Korrektur 1): nur die Paare, die die Vorlage ausgibt. Nur Hinweis, nie blockierend. */
function dwa_kontrast_html(array $werte, string $design): string
{
    $pruefung = DesignWerte::pruefe($werte, $design);
    if ($pruefung['fehler'] !== []) {
        return '<p class="hinweis">Der Kontrast wird angezeigt, sobald alle Farben g&uuml;ltig sind.</p>';
    }
    $voll = DesignWerte::vervollstaendigen($pruefung['werte'], $design);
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

/* Auswahllisten (Schluessel => Anzeige). Werte kommen aus web/kern/gestaltung/DesignWerte.php. */
const DWA_AUSWAHL = [
    'schrift_ueberschrift' => ['serif' => 'Serifenschrift', 'arial' => 'Arial'],
    'schrift_fliesstext' => ['serif' => 'Serifenschrift', 'arial' => 'Arial'],
    'logo_position' => ['links' => 'links', 'mitte' => 'Mitte', 'rechts' => 'rechts'],
    'abstand' => ['kompakt' => 'kompakt', 'normal' => 'normal', 'grosszuegig' => 'großzügig'],
];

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
    // "Nicht setzen" bzw. "Standard verwenden": Der Farbwaehler liefert immer einen Wert, deshalb gilt das Kontrollkaestchen.
    foreach (array_merge(DesignWerte::VEREINSFARBEN, ['farbe_akzent']) as $s) {
        if (dwa_post('leer_' . $s) === '1') {
            $eingabe[$s] = '';
        }
    }
    // Leer bleibt leer (E-38): Ein Vereinsfarben-Feld, das vorher nicht gesetzt war und unveraendert auf dem
    // Platzhalter steht, bleibt nicht gesetzt. Der Platzhalter wird nie als Farbe gespeichert.
    foreach (DesignWerte::VEREINSFARBEN as $s) {
        if (dwa_post('gesehen_' . $s) === '' && strtolower($eingabe[$s]) === DWA_PLATZHALTER) {
            $eingabe[$s] = '';
        }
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
        $anzeige = $eingabe;
        $anzeigeDesign = $designEingabe;
        $stand = $gesehenRoh;
        $standDesign = $designGesehen;
        $designGueltig = DesignWerte::pruefeDesign($designEingabe) === null ? $designEingabe : '';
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
            // Startwerte der gewaehlten Vorlage (E-38); der gesehene Stand nutzt die Vorlage beim Oeffnen.
            $neu = DesignWerte::vervollstaendigen($pruefung['werte'], $designGueltig);
            $alt = DesignWerte::vervollstaendigen($gesehenPruefung['werte'], $designGesehen);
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
                        } elseif (in_array($s, DesignWerte::VEREINSFARBEN, true)) {
                            $pruefListe[] = [DWA_BEZEICHNUNG[$s], dwa_farbtext((string) $alt[$s]), dwa_farbtext((string) $neu[$s])];
                        } else {
                            $pruefListe[] = [DWA_BEZEICHNUNG[$s], (string) $alt[$s], (string) $neu[$s]];
                        }
                    }
                    // Abgeleitete Rollen (E-37) zeigen, was sich durch die Vereinsfarben auf den Seiten aendert.
                    foreach (DesignWerte::ABGELEITET as $s) {
                        if ($alt[$s] !== $neu[$s]) {
                            $pruefListe[] = [DWA_BEZEICHNUNG[$s] . ' (abgeleitet)', (string) $alt[$s], (string) $neu[$s]];
                        }
                    }
                    $auswirkung = DesignSpeicher::auswirkungen($geaendert);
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
<title>Designwerte</title>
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
</style>
</head>
<body>
<p><a href="index.php">Zur&uuml;ck zum Adminbereich</a></p>
<h1>Designwerte</h1>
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
<fieldset>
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
<fieldset>
<legend>Vereinsfarben</legend>
<p class="hinweis">Bis zu drei Vereinsfarben. Vereinsfarbe 1 ist die Hauptfarbe. Fehlt Vereinsfarbe 2 oder 3, übernimmt die Vereinsfarbe 1 die Rolle. Ist Vereinsfarbe 1 nicht gesetzt, gelten die Startfarben der gewählten Vorlage.</p>
<?php foreach (DWA_FARBEN as $s): ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?></label><br>
<input type="color" id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h(dwa_farbwert($anzeige[$s])) ?>">
<label><input type="checkbox" name="leer_<?= dwa_h($s) ?>" value="1"<?= $anzeige[$s] === '' ? ' checked' : '' ?>> nicht setzen</label>
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
</p>
<?php endforeach; ?>
<?= dwa_abgeleitet_html($anzeige, $anzeigeDesign) ?>
</fieldset>
<fieldset>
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
<details<?= ($meldungen !== [] || $kontrastHinweise !== []) ? ' open' : '' ?>>
<summary>Text, Hintergrund und Akzent (Detailbereich)</summary>
<fieldset>
<legend>Text und Hintergrund</legend>
<?php foreach (DWA_TEXTFARBEN as $s): ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?></label><br>
<input type="color" id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h(dwa_farbwert($anzeige[$s])) ?>">
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
</p>
<?php endforeach; ?>
<?= dwa_kontrast_html($anzeige, $anzeigeDesign) ?>
</fieldset>
<fieldset>
<legend>Akzent</legend>
<?php $akzentStandard = dwa_akzent_standard($anzeige, $anzeigeDesign); ?>
<p class="hinweis">Die Akzentfarbe ist ein eigener Wert. Ohne Eingabe gilt der abgeleitete Standard: Vereinsfarbe 3, sonst Vereinsfarbe 1, sonst Startfarbe der Vorlage.</p>
<p>
<label for="wert_farbe_akzent">Akzentfarbe</label><br>
<input type="color" id="wert_farbe_akzent" name="wert_farbe_akzent" value="<?= dwa_h(dwa_farbwert($anzeige['farbe_akzent'] !== '' ? $anzeige['farbe_akzent'] : $akzentStandard)) ?>">
<label><input type="checkbox" name="leer_farbe_akzent" value="1"<?= ($anzeige['farbe_akzent'] === '' || $anzeige['farbe_akzent'] === $akzentStandard) ? ' checked' : '' ?>> Standard verwenden (abgeleitet)</label>
<input type="hidden" name="gesehen_farbe_akzent" value="<?= dwa_h($stand['farbe_akzent']) ?>">
</p>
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
<?php try { echo vc_designvorschau_html($anzeige, 'Beispielverein', $anzeigeDesign === '' ? null : $anzeigeDesign); } catch (InvalidArgumentException $ausnahme) { ?>
<p role="status">Die Vorschau ist erst verf&uuml;gbar, wenn alle Eingaben g&uuml;ltig sind.</p>
<?php } ?>
</section>
<?php endif; ?>
</body>
</html>
