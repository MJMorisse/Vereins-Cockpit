<?php
declare(strict_types=1);

/*
 * Adminseite Personen (M2-03a, Austrittsdatum M2-03.3). Nur nach Anmeldung, mit CSRF-Pruefung.
 * Kein SQL hier: Lesen und Schreiben ausschliesslich ueber web/kern/personen.php (Konzept 5.1, 5.2).
 * Stand-Pruefung (Konzept 5.5): der Stand beim Oeffnen wird je Feld als verstecktes Feld mitgeschickt.
 * Funktioniert ohne JavaScript; Fehler und Leerzustaende stehen im HTML.
 * Umlaute in PHP-Texten als \u{...} in doppelten Anfuehrungszeichen; im HTML-Teil als Entitaeten.
 * M2-03b: Die Mannschaften der Person werden nur angezeigt (Verweis auf web/kern/mannschaften.php), nicht kopiert.
 * M2-03.3: Austrittsdatum ist bei Status ausgetreten Pflicht; sonst bleibt ein eingetragenes Datum erhalten (Entscheidung 25.12.2026).
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/personen.php';
require_once __DIR__ . '/../kern/mannschaften.php';

function personen_h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function personen_werte_aus_post(array $post): array
{
    $werte = [];
    foreach (KERN_PERSONEN_FELDER as $feld) {
        $wert = $post[$feld] ?? '';
        $werte[$feld] = is_string($wert) ? $wert : '';
    }
    return $werte;
}

function personen_stand_aus_post(array $post): array
{
    $stand = [];
    foreach (KERN_PERSONEN_FELDER as $feld) {
        $wert = $post['stand_' . $feld] ?? '';
        $stand[$feld] = is_string($wert) ? $wert : '';
    }
    return $stand;
}

function personen_stand_aus_zeile(array $zeile): array
{
    $stand = [];
    foreach (KERN_PERSONEN_FELDER as $feld) {
        $stand[$feld] = (string) ($zeile[$feld] ?? '');
    }
    return $stand;
}

function personen_feld(string $name, string $bezeichnung, string $wert, string $typ, int $max, bool $pflicht, string $autocomplete): string
{
    $req = $pflicht ? ' required' : '';
    $zusatz = $pflicht ? ' <span class="pflicht">(Pflicht)</span>' : '';
    return '<p><label for="' . $name . '">' . personen_h($bezeichnung) . $zusatz . '</label><br>'
        . '<input id="' . $name . '" name="' . $name . '" type="' . $typ . '" maxlength="' . $max . '"'
        . ' value="' . personen_h($wert) . '" autocomplete="' . $autocomplete . '"' . $req . '></p>';
}

/* Statuszeile in der Liste. Bei ausgetreten steht das Austrittsdatum dabei (TT.MM.JJJJ). */
function personen_status_anzeige(array $zeile): string
{
    $status = (string) $zeile['mitgliedsstatus'];
    $text = ucfirst($status);
    if (kern_personen_ist_ausgetreten($status)) {
        $datum = kern_personen_datum_anzeige(isset($zeile['austrittsdatum']) ? (string) $zeile['austrittsdatum'] : null);
        if ($datum !== '') {
            $text .= ', Austrittsdatum ' . $datum;
        }
    }
    return personen_h($text);
}

function personen_formular(string $aktion, ?int $id, array $werte, ?array $stand, string $token): string
{
    $html = '<form method="post" action="personen.php">';
    $html .= '<input type="hidden" name="csrf_token" value="' . personen_h($token) . '">';
    $html .= '<input type="hidden" name="aktion" value="' . personen_h($aktion) . '">';
    if ($id !== null) {
        $html .= '<input type="hidden" name="id" value="' . $id . '">';
    }
    if ($stand !== null) {
        foreach (KERN_PERSONEN_FELDER as $feld) {
            $html .= '<input type="hidden" name="stand_' . $feld . '" value="' . personen_h((string) ($stand[$feld] ?? '')) . '">';
        }
    }

    $html .= '<fieldset><legend>Angaben zur Person</legend>';
    $html .= personen_feld('vorname', 'Vorname', $werte['vorname'], 'text', 100, true, 'off');
    $html .= personen_feld('nachname', 'Nachname', $werte['nachname'], 'text', 100, true, 'off');
    $html .= personen_feld('email', 'E-Mail', $werte['email'], 'email', 254, false, 'off');
    $html .= personen_feld('telefon', 'Telefon', $werte['telefon'], 'tel', 30, false, 'off');

    $html .= '<p><label for="mitgliedsstatus">Mitgliedsstatus <span class="pflicht">(Pflicht)</span></label><br>';
    $html .= '<select id="mitgliedsstatus" name="mitgliedsstatus" required>';
    $html .= '<option value="">' . "Bitte w\u{00e4}hlen" . '</option>';
    foreach (KERN_PERSONEN_STATUS as $status) {
        $auswahl = $werte['mitgliedsstatus'] === $status ? ' selected' : '';
        $html .= '<option value="' . personen_h($status) . '"' . $auswahl . '>' . personen_h(ucfirst($status)) . '</option>';
    }
    $html .= '</select></p>';

    $html .= '<p><label for="austrittsdatum">Austrittsdatum</label><br>';
    $html .= '<input id="austrittsdatum" name="austrittsdatum" type="date" value="' . personen_h((string) ($werte['austrittsdatum'] ?? '')) . '" autocomplete="off"></p>';
    $html .= '<p class="hinweis">' . "Pflicht, wenn der Mitgliedsstatus \u{201e}ausgetreten\u{201c} ist. Bei jedem anderen Status bleibt ein eingetragenes Datum erhalten." . '</p>';

    $html .= '<p class="hinweis">Mindestens E-Mail oder Telefon ist anzugeben.</p>';
    $html .= '</fieldset>';

    $text = $aktion === 'anlegen' ? 'Person anlegen' : "\u{00c4}nderungen speichern";
    $html .= '<button type="submit">' . personen_h($text) . '</button>';
    $html .= '</form>';
    return $html;
}

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$meldungen = [];
$hinweis = null;
$ansicht = 'liste';
$formAktion = 'anlegen';
$id = null;
$werte = null;
$stand = null;
$liste = [];
$lesefehler = false;

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $aktion = is_string($_POST['aktion'] ?? null) ? $_POST['aktion'] : '';
    $postId = is_string($_POST['id'] ?? null) && ctype_digit($_POST['id']) ? (int) $_POST['id'] : 0;

    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
        $werte = personen_werte_aus_post($_POST);
        $stand = personen_stand_aus_post($_POST);
        $formAktion = $aktion === 'speichern' ? 'speichern' : 'anlegen';
        $id = $postId > 0 ? $postId : null;
        $ansicht = $formAktion === 'speichern' ? 'bearbeiten' : 'neu';
    } elseif ($aktion === 'anlegen') {
        $werte = personen_werte_aus_post($_POST);
        $ergebnis = kern_personen_anlegen($werte, $benutzer);
        if ($ergebnis['ok']) {
            header('Location: personen.php?id=' . $ergebnis['id'] . '&gespeichert=1');
            exit;
        }
        $meldungen = $ergebnis['fehler'];
        $ansicht = 'neu';
        $formAktion = 'anlegen';
    } elseif ($aktion === 'speichern' && $postId > 0) {
        $werte = personen_werte_aus_post($_POST);
        $stand = personen_stand_aus_post($_POST);
        $id = $postId;
        $ergebnis = kern_personen_speichern($postId, $werte, $benutzer, $stand);
        if ($ergebnis['ok']) {
            $kennzeichen = $ergebnis['geaendert'] === [] ? 'keine' : '1';
            header('Location: personen.php?id=' . $postId . '&gespeichert=' . $kennzeichen);
            exit;
        }
        $meldungen = $ergebnis['fehler'];
        if ($ergebnis['konflikt']) {
            // Eingaben bleiben sichtbar; der Stand wird auf den aktuellen Datenbankwert gesetzt.
            $aktuell = kern_personen_lesen($postId);
            if ($aktuell['ok'] && $aktuell['person'] !== null) {
                $stand = personen_stand_aus_zeile($aktuell['person']);
            }
        }
        $ansicht = 'bearbeiten';
        $formAktion = 'speichern';
    } else {
        $meldungen[] = 'Diese Aktion ist nicht bekannt.';
    }
} else {
    $getAktion = is_string($_GET['aktion'] ?? null) ? $_GET['aktion'] : '';
    $getId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    if ($getAktion === 'neu') {
        $ansicht = 'neu';
        $formAktion = 'anlegen';
        $werte = personen_stand_aus_zeile([]);
    } elseif ($getId !== '' && ctype_digit($getId) && (int) $getId > 0) {
        $id = (int) $getId;
        $lesen = kern_personen_lesen($id);
        if (!$lesen['ok']) {
            $meldungen[] = "Die Person kann gerade nicht geladen werden. Bitte sp\u{00e4}ter erneut versuchen.";
        } elseif ($lesen['person'] === null) {
            $meldungen[] = 'Die Person wurde nicht gefunden.';
        } else {
            $ansicht = 'bearbeiten';
            $formAktion = 'speichern';
            $werte = personen_stand_aus_zeile($lesen['person']);
            $stand = $werte;
            $gespeichert = is_string($_GET['gespeichert'] ?? null) ? $_GET['gespeichert'] : '';
            if ($gespeichert === '1') {
                $hinweis = 'Die Person wurde gespeichert.';
            } elseif ($gespeichert === 'keine') {
                $hinweis = "Es gab keine \u{00c4}nderung, daher wurde nichts gespeichert.";
            }
        }
    }
}

if ($ansicht === 'liste') {
    $liste = kern_personen_liste();
    if ($liste === null) {
        $lesefehler = true;
        $liste = [];
    }
}

$mannschaftenDerPerson = [];
$mannschaftenFehler = false;
if ($ansicht === 'bearbeiten' && $id !== null) {
    $zugeordnet = kern_mannschaften_von_person($id);
    if ($zugeordnet === null) {
        $mannschaftenFehler = true;
    } else {
        $mannschaftenDerPerson = $zugeordnet;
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
<title>Personen</title>
<style>
body { font-family: sans-serif; margin: 1rem; line-height: 1.5; max-width: 40rem; }
input, select, button { font-size: 1rem; min-height: 44px; box-sizing: border-box; }
input, select { width: 100%; max-width: 30rem; padding: .4rem; }
button { padding: .5rem 1.2rem; margin-top: .5rem; }
:focus-visible { outline: 3px solid #1a5fb4; }
.fehler { border: 2px solid #b00020; padding: .5rem 1rem; color: #b00020; }
.hinweis, .klein { font-size: .9em; color: #444; }
.pflicht { font-size: .9em; }
ul.liste { padding-left: 1.2rem; }
ul.liste li { margin-bottom: .8rem; }
fieldset { border: 1px solid #999; padding: 1rem; }
</style>
</head>
<body>
<p><a href="index.php">Zur&uuml;ck zum Adminbereich</a></p>
<h1>Personen</h1>
<?php if ($hinweis !== null): ?>
<p role="status"><?= personen_h($hinweis) ?></p>
<?php endif; ?>
<?php if ($meldungen !== []): ?>
<div role="alert" class="fehler"><ul>
<?php foreach ($meldungen as $meldung): ?>
<li><?= personen_h($meldung) ?></li>
<?php endforeach; ?>
</ul></div>
<?php endif; ?>
<?php if ($ansicht === 'liste'): ?>
<p><a href="personen.php?aktion=neu">Person anlegen</a></p>
<?php if ($lesefehler): ?>
<p class="fehler" role="alert">Die Personen k&ouml;nnen gerade nicht geladen werden. Bitte sp&auml;ter erneut versuchen.</p>
<?php elseif ($liste === []): ?>
<p>Noch keine Personen erfasst. &Uuml;ber &bdquo;Person anlegen&ldquo; legen Sie die erste an.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($liste as $zeile): ?>
<li>
<a href="personen.php?id=<?= personen_h((string) $zeile['id']) ?>"><?= personen_h($zeile['nachname'] . ', ' . $zeile['vorname']) ?></a>
&ndash; <?= personen_status_anzeige($zeile) ?><br>
<span class="klein"><?= personen_h(($zeile['email'] ?? '') !== '' ? (string) $zeile['email'] : 'keine E-Mail') ?> / <?= personen_h(($zeile['telefon'] ?? '') !== '' ? (string) $zeile['telefon'] : 'kein Telefon') ?></span>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php else: ?>
<p><a href="personen.php">Zur Liste</a></p>
<h2><?= $ansicht === 'neu' ? 'Person anlegen' : 'Person bearbeiten' ?></h2>
<?= personen_formular($formAktion, $id, $werte ?? personen_stand_aus_zeile([]), $formAktion === 'speichern' ? ($stand ?? $werte) : null, $token) ?>
<?php if ($ansicht === 'bearbeiten' && $id !== null): ?>
<h2>Mannschaften</h2>
<?php if ($mannschaftenFehler): ?>
<p class="fehler" role="alert">Die Mannschaften dieser Person k&ouml;nnen gerade nicht geladen werden.</p>
<?php elseif ($mannschaftenDerPerson === []): ?>
<p>Diese Person ist keiner Mannschaft zugeordnet.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($mannschaftenDerPerson as $m): ?>
<li><?= personen_h((string) $m['name']) ?><?= ((bool) $m['aktiv']) ? '' : ' <span class="klein">(deaktiviert)</span>' ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<p><a href="mannschaften.php">Mannschaften pflegen</a> (Zuordnung und Entfernung dort)</p>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
