<?php
declare(strict_types=1);

/*
 * Adminseite Designwerte (M3-02, Konzept Abschnitt 9, Eintrag vom 25.12.2026).
 * Nur nach Anmeldung, mit CSRF-Pruefung. Kein SQL hier: Zugriff nur ueber web/kern/gestaltung/designwerte_schnittstelle.php.
 * Ablauf: "Prüfen" zeigt die geaenderten Felder und die Auswirkung, danach "Speichern".
 * Funktioniert ohne JavaScript. Vorschau (M3-03): nur Darstellung der eingegebenen Werte, ohne Speichern. Kontrast (M3-04): nicht blockierende Hinweise, Regel E-17.
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';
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

const DWA_FARBEN = ['farbe_primaer', 'farbe_sekundaer', 'farbe_akzent', 'farbe_text', 'farbe_hintergrund'];

/* Kontrastpaare fuer die Anzeige neben den Farben (M3-04, Regel E-17). Nur Hinweis, nie blockierend. */
const DWA_KONTRAST_PAARE = [
    ['farbe_text', 'farbe_hintergrund', 'Textfarbe auf Hintergrundfarbe'],
    ['farbe_text', 'farbe_primaer', 'Textfarbe auf Hauptfarbe'],
];

/* Kontrastanzeige: Werte und Mindestwert. Ohne gueltige Farben nur ein Hinweis. */
function dwa_kontrast_html(array $werte): string
{
    $pruefung = DesignWerte::pruefe($werte);
    if ($pruefung['fehler'] !== []) {
        return '<p class="hinweis">Der Kontrast wird angezeigt, sobald alle Farben g&uuml;ltig sind.</p>';
    }
    $voll = DesignWerte::vervollstaendigen($pruefung['werte']);
    $html = '<ul class="kontrast">';
    foreach (DWA_KONTRAST_PAARE as [$text, $hintergrund, $bezeichnung]) {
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
    'schrift_ueberschrift' => ['systemsans' => 'Systemschrift', 'serif' => 'Serifenschrift', 'arial' => 'Arial'],
    'schrift_fliesstext' => ['systemsans' => 'Systemschrift', 'serif' => 'Serifenschrift', 'arial' => 'Arial'],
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
$auswirkung = [];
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

    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif ($aktion === 'pruefen' || $aktion === 'speichern') {
        $anzeige = $eingabe;
        $stand = $gesehenRoh;
        $pruefung = DesignWerte::pruefe($eingabe);
        $kontrastHinweise = $pruefung['fehler'] === [] ? $pruefung['warnungen'] : [];
        $gesehenPruefung = DesignWerte::pruefe($gesehenRoh);
        if ($pruefung['fehler'] !== []) {
            foreach ($pruefung['fehler'] as $s => $text) {
                $meldungen[] = (DWA_BEZEICHNUNG[$s] ?? $s) . ': ' . $text;
            }
        } elseif ($gesehenPruefung['fehler'] !== []) {
            $meldungen[] = DesignSpeicher::STAND_MELDUNG;
        } elseif ($aktion === 'pruefen') {
            $neu = DesignWerte::vervollstaendigen($pruefung['werte']);
            $alt = DesignWerte::vervollstaendigen($gesehenPruefung['werte']);
            $geaendert = array_column(DesignSpeicher::aenderungen($alt, $neu), 'schluessel');
            if ($geaendert === []) {
                $hinweis = 'Es gibt keine Änderung.';
            } else {
                $auswirkung = DesignSpeicher::auswirkungen($geaendert);
                $stufe = 'pruefen';
            }
        } else {
            $ergebnis = dw_speichern($eingabe, $gesehenRoh, $benutzerName);
            if ($ergebnis['ok']) {
                $hinweis = $ergebnis['geaendert'] === []
                    ? 'Es gab keine Änderung.'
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
    } else {
        $meldungen[] = 'Diese Aktion ist nicht bekannt.';
    }
}

/* Formularwerte: aus der Datenbank, wenn nichts anderes vorliegt. */
$lesefehler = false;
if ($anzeige === null) {
    $aktuell = dw_lesen();
    if ($aktuell === null) {
        $lesefehler = true;
    } else {
        $anzeige = $aktuell;
        $stand = $aktuell;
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
<p>Folgende Felder wurden ge&auml;ndert:</p>
<ul>
<?php foreach ($geaendert as $s): ?>
<li><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?>: <?= dwa_h($stand[$s]) ?> &rarr; <?= dwa_h($anzeige[$s]) ?></li>
<?php endforeach; ?>
</ul>
<h3>Auswirkung</h3>
<ul>
<?php foreach ($auswirkung as $text): ?>
<li><?= dwa_h($text) ?></li>
<?php endforeach; ?>
</ul>
<form method="post" action="designwerte.php">
<input type="hidden" name="csrf_token" value="<?= dwa_h($token) ?>">
<?php foreach ($schluessel as $s): ?>
<input type="hidden" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h($anzeige[$s]) ?>">
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
<?php endforeach; ?>
<button type="submit" name="aktion" value="speichern">Speichern</button>
</form>
<p><a href="designwerte.php">Abbrechen (nichts wird gespeichert)</a></p>

<?php else: ?>
<form method="post" action="designwerte.php">
<input type="hidden" name="csrf_token" value="<?= dwa_h($token) ?>">
<fieldset>
<legend>Farben</legend>
<?php foreach (DWA_FARBEN as $s): ?>
<p>
<label for="wert_<?= dwa_h($s) ?>"><?= dwa_h(DWA_BEZEICHNUNG[$s]) ?></label><br>
<input type="color" id="wert_<?= dwa_h($s) ?>" name="wert_<?= dwa_h($s) ?>" value="<?= dwa_h($anzeige[$s]) ?>">
<input type="hidden" name="gesehen_<?= dwa_h($s) ?>" value="<?= dwa_h($stand[$s]) ?>">
</p>
<?php endforeach; ?>
<?= dwa_kontrast_html($anzeige) ?>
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
<p class="hinweis">Eine Pr&uuml;fung zeigt vor dem Speichern die Auswirkung. Gespeichert wird erst nach der Best&auml;tigung.</p>
<button type="submit" name="aktion" value="pruefen">Pr&uuml;fen</button>
</form>
<?php endif; ?>
<?php if (!$lesefehler && $stufe !== 'gespeichert' && $anzeige !== null): ?>
<section aria-labelledby="dw-vorschau">
<h2 id="dw-vorschau">Vorschau</h2>
<p class="hinweis">Die Vorschau zeigt die eingegebenen Werte. Es wird nichts gespeichert.</p>
<?php try { echo vc_designvorschau_html($anzeige); } catch (InvalidArgumentException $ausnahme) { ?>
<p role="status">Die Vorschau ist erst verf&uuml;gbar, wenn alle Eingaben g&uuml;ltig sind.</p>
<?php } ?>
</section>
<?php endif; ?>
</body>
</html>
