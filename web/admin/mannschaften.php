<?php
declare(strict_types=1);

/*
 * Adminseite Mannschaften (M2-03b). Nur nach Anmeldung, mit CSRF-Pruefung.
 * Kein SQL hier: Lesen und Schreiben ausschliesslich ueber web/kern/mannschaften.php (Konzept 5.1, 5.2).
 * Personen werden ueber ihre Kennung ausgewaehlt, nie kopiert (Konzept Abschnitt 2 Punkt 4).
 * Funktioniert ohne JavaScript; Fehler und Leerzustaende stehen im HTML.
 * Umlaute in PHP-Texten als \u{...} in doppelten Anfuehrungszeichen; im HTML-Teil als Entitaeten.
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/mannschaften.php';

function mannschaften_h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/* Weiterleitung nach erfolgreicher Aktion (PRG-Muster wie auf der Personenseite). */
function mannschaften_weiter(int $id, string $kennzeichen): void
{
    header('Location: mannschaften.php?id=' . $id . '&gespeichert=' . $kennzeichen);
    exit;
}

function mannschaften_status_text(bool $aktiv): string
{
    return $aktiv ? 'aktiv' : 'deaktiviert';
}

$hinweise = [
    'angelegt' => 'Die Mannschaft wurde angelegt.',
    'umbenannt' => "Der Name wurde ge\u{00e4}ndert.",
    'aktiviert' => 'Die Mannschaft ist jetzt aktiv.',
    'deaktiviert' => 'Die Mannschaft ist jetzt deaktiviert. Zuordnungen bleiben erhalten.',
    'zugeordnet' => 'Die Person wurde zugeordnet.',
    'entfernt' => 'Die Person wurde von der Mannschaft entfernt.',
];

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$meldungen = [];
$ansicht = 'liste';
$id = 0;
$formName = '';
$umbenennWert = null;

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $aktion = is_string($_POST['aktion'] ?? null) ? $_POST['aktion'] : '';
    $postId = is_string($_POST['id'] ?? null) && ctype_digit($_POST['id']) ? (int) $_POST['id'] : 0;
    $postName = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
    $postPerson = is_string($_POST['person_id'] ?? null) && ctype_digit($_POST['person_id']) ? (int) $_POST['person_id'] : 0;
    $postAktiv = is_string($_POST['aktiv'] ?? null) ? $_POST['aktiv'] : '';
    $id = $postId;
    $formName = $postName;

    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
        $ansicht = $postId > 0 ? 'detail' : 'neu';
    } elseif ($aktion === 'anlegen') {
        $ergebnis = kern_mannschaften_anlegen($postName, $benutzer);
        if ($ergebnis['ok']) {
            mannschaften_weiter((int) $ergebnis['id'], 'angelegt');
        }
        $meldungen = $ergebnis['fehler'];
        $ansicht = 'neu';
    } elseif ($postId > 0 && $aktion === 'umbenennen') {
        $ergebnis = kern_mannschaften_umbenennen($postId, $postName, $benutzer);
        if ($ergebnis['ok']) {
            mannschaften_weiter($postId, 'umbenannt');
        }
        $meldungen = $ergebnis['fehler'];
        $umbenennWert = $postName;
        $ansicht = 'detail';
    } elseif ($postId > 0 && $aktion === 'aktiv') {
        $neuAktiv = $postAktiv === '1';
        $ergebnis = kern_mannschaften_aktiv_setzen($postId, $neuAktiv, $benutzer);
        if ($ergebnis['ok']) {
            mannschaften_weiter($postId, $neuAktiv ? 'aktiviert' : 'deaktiviert');
        }
        $meldungen = $ergebnis['fehler'];
        $ansicht = 'detail';
    } elseif ($postId > 0 && $aktion === 'zuordnen') {
        $ergebnis = kern_mannschaften_zuordnen($postId, $postPerson, $benutzer);
        if ($ergebnis['ok']) {
            mannschaften_weiter($postId, 'zugeordnet');
        }
        $meldungen = $ergebnis['fehler'];
        $ansicht = 'detail';
    } elseif ($postId > 0 && $aktion === 'entfernen') {
        $ergebnis = kern_mannschaften_entfernen($postId, $postPerson, $benutzer);
        if ($ergebnis['ok']) {
            mannschaften_weiter($postId, 'entfernt');
        }
        $meldungen = $ergebnis['fehler'];
        $ansicht = 'detail';
    } else {
        $meldungen[] = 'Diese Aktion ist nicht bekannt.';
        $ansicht = $postId > 0 ? 'detail' : 'liste';
    }
} else {
    $getAktion = is_string($_GET['aktion'] ?? null) ? $_GET['aktion'] : '';
    $getId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    if ($getAktion === 'neu') {
        $ansicht = 'neu';
    } elseif ($getId !== '' && ctype_digit($getId) && (int) $getId > 0) {
        $id = (int) $getId;
        $ansicht = 'detail';
    }
}

$hinweis = null;
if ($methode !== 'POST' && $ansicht === 'detail') {
    $gesp = is_string($_GET['gespeichert'] ?? null) ? $_GET['gespeichert'] : '';
    $hinweis = $hinweise[$gesp] ?? null;
}

$mannschaft = null;
$personen = [];
$personenFehler = false;
$optionen = [];
$optionenFehler = false;
$liste = [];
$lesefehler = false;

if ($ansicht === 'detail') {
    $lesen = kern_mannschaften_lesen($id);
    if (!$lesen['ok']) {
        $meldungen[] = 'Die Mannschaft kann gerade nicht geladen werden. Bitte sp\u{00e4}ter erneut versuchen.';
        $ansicht = 'nichtda';
    } elseif ($lesen['mannschaft'] === null) {
        $meldungen[] = 'Die Mannschaft wurde nicht gefunden.';
        $ansicht = 'nichtda';
    } else {
        $mannschaft = $lesen['mannschaft'];
        if ($umbenennWert === null) {
            $umbenennWert = (string) $mannschaft['name'];
        }
        $personenListe = kern_mannschaften_personen($id);
        if ($personenListe === null) {
            $personenFehler = true;
        } else {
            $personen = $personenListe;
        }
        $zugeordnet = array_map(static fn (array $p): int => (int) $p['id'], $personen);
        $alle = kern_personen_liste();
        if ($alle === null) {
            $optionenFehler = true;
        } else {
            foreach ($alle as $p) {
                if ((string) $p['mitgliedsstatus'] !== 'ausgetreten' && !in_array((int) $p['id'], $zugeordnet, true)) {
                    $optionen[] = $p;
                }
            }
        }
    }
}

if ($ansicht === 'liste') {
    $liste = kern_mannschaften_liste();
    if ($liste === null) {
        $lesefehler = true;
        $liste = [];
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
<title>Mannschaften</title>
<style>
body { font-family: sans-serif; margin: 1rem; line-height: 1.5; max-width: 40rem; }
input, select, button { font-size: 1rem; min-height: 44px; box-sizing: border-box; }
input, select { width: 100%; max-width: 30rem; padding: .4rem; }
button { padding: .5rem 1.2rem; margin-top: .5rem; }
:focus-visible { outline: 3px solid #1a5fb4; }
.fehler { border: 2px solid #b00020; padding: .5rem 1rem; color: #b00020; }
.hinweis, .klein { font-size: .9em; color: #444; }
ul.liste { padding-left: 1.2rem; }
ul.liste li { margin-bottom: .8rem; }
fieldset { border: 1px solid #999; padding: 1rem; margin-bottom: 1rem; }
</style>
</head>
<body>
<p><a href="index.php">Zur&uuml;ck zum Adminbereich</a></p>
<h1>Mannschaften</h1>
<?php if ($hinweis !== null): ?>
<p role="status"><?= mannschaften_h($hinweis) ?></p>
<?php endif; ?>
<?php if ($meldungen !== []): ?>
<div role="alert" class="fehler"><ul>
<?php foreach ($meldungen as $meldung): ?>
<li><?= mannschaften_h($meldung) ?></li>
<?php endforeach; ?>
</ul></div>
<?php endif; ?>

<?php if ($ansicht === 'liste'): ?>
<p><a href="mannschaften.php?aktion=neu">Mannschaft anlegen</a></p>
<?php if ($lesefehler): ?>
<p class="fehler" role="alert">Die Mannschaften k&ouml;nnen gerade nicht geladen werden. Bitte sp&auml;ter erneut versuchen.</p>
<?php elseif ($liste === []): ?>
<p>Noch keine Mannschaften erfasst. &Uuml;ber &bdquo;Mannschaft anlegen&ldquo; legen Sie die erste an.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($liste as $zeile): ?>
<li>
<a href="mannschaften.php?id=<?= (int) $zeile['id'] ?>"><?= mannschaften_h((string) $zeile['name']) ?></a>
&ndash; <?= mannschaften_h(mannschaften_status_text((bool) $zeile['aktiv'])) ?>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<?php elseif ($ansicht === 'neu'): ?>
<p><a href="mannschaften.php">Zur Liste</a></p>
<h2>Mannschaft anlegen</h2>
<form method="post" action="mannschaften.php">
<input type="hidden" name="csrf_token" value="<?= mannschaften_h($token) ?>">
<input type="hidden" name="aktion" value="anlegen">
<p><label for="name">Name <span class="hinweis">(Pflicht, h&ouml;chstens 100 Zeichen)</span></label><br>
<input id="name" name="name" type="text" maxlength="100" value="<?= mannschaften_h($formName) ?>" autocomplete="off" required></p>
<button type="submit">Mannschaft anlegen</button>
</form>

<?php elseif ($ansicht === 'detail'): ?>
<p><a href="mannschaften.php">Zur Liste</a></p>
<h2><?= mannschaften_h((string) $mannschaft['name']) ?></h2>
<p>Status: <?= mannschaften_h(mannschaften_status_text((bool) $mannschaft['aktiv'])) ?></p>

<form method="post" action="mannschaften.php">
<fieldset>
<legend>Name &auml;ndern</legend>
<input type="hidden" name="csrf_token" value="<?= mannschaften_h($token) ?>">
<input type="hidden" name="aktion" value="umbenennen">
<input type="hidden" name="id" value="<?= (int) $id ?>">
<p><label for="name">Name <span class="hinweis">(Pflicht, h&ouml;chstens 100 Zeichen)</span></label><br>
<input id="name" name="name" type="text" maxlength="100" value="<?= mannschaften_h((string) $umbenennWert) ?>" autocomplete="off" required></p>
<button type="submit">Name speichern</button>
</fieldset>
</form>

<form method="post" action="mannschaften.php">
<fieldset>
<legend>Status</legend>
<input type="hidden" name="csrf_token" value="<?= mannschaften_h($token) ?>">
<input type="hidden" name="aktion" value="aktiv">
<input type="hidden" name="id" value="<?= (int) $id ?>">
<input type="hidden" name="aktiv" value="<?= (bool) $mannschaft['aktiv'] ? '0' : '1' ?>">
<p class="hinweis">Eine deaktivierte Mannschaft bleibt gespeichert; ihre Zuordnungen bleiben erhalten.</p>
<button type="submit"><?= (bool) $mannschaft['aktiv'] ? 'Mannschaft deaktivieren' : 'Mannschaft aktivieren' ?></button>
</fieldset>
</form>

<h3>Personen in dieser Mannschaft</h3>
<?php if ($personenFehler): ?>
<p class="fehler" role="alert">Die Personen dieser Mannschaft k&ouml;nnen gerade nicht geladen werden.</p>
<?php elseif ($personen === []): ?>
<p>Dieser Mannschaft ist noch keine Person zugeordnet.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($personen as $p): ?>
<li>
<?= mannschaften_h($p['nachname'] . ', ' . $p['vorname']) ?>
<span class="klein">(<?= mannschaften_h(ucfirst((string) $p['mitgliedsstatus'])) ?>)</span>
<form method="post" action="mannschaften.php" style="display:inline">
<input type="hidden" name="csrf_token" value="<?= mannschaften_h($token) ?>">
<input type="hidden" name="aktion" value="entfernen">
<input type="hidden" name="id" value="<?= (int) $id ?>">
<input type="hidden" name="person_id" value="<?= (int) $p['id'] ?>">
<button type="submit" aria-label="<?= mannschaften_h($p['nachname'] . ', ' . $p['vorname']) ?> aus der Mannschaft entfernen">Entfernen</button>
</form>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<h3>Person zuordnen</h3>
<?php if ($optionenFehler): ?>
<p class="fehler" role="alert">Die Personen k&ouml;nnen gerade nicht geladen werden. Bitte sp&auml;ter erneut versuchen.</p>
<?php elseif ($optionen === []): ?>
<p>Keine weitere Person zum Zuordnen vorhanden. Neue Personen legen Sie auf der Seite <a href="personen.php">Personen</a> an. Ausgetretene Personen werden nicht angeboten.</p>
<?php else: ?>
<form method="post" action="mannschaften.php">
<input type="hidden" name="csrf_token" value="<?= mannschaften_h($token) ?>">
<input type="hidden" name="aktion" value="zuordnen">
<input type="hidden" name="id" value="<?= (int) $id ?>">
<p><label for="person_id">Person <span class="hinweis">(Pflicht)</span></label><br>
<select id="person_id" name="person_id" required>
<option value=""><?= "Bitte w\u{00e4}hlen" ?></option>
<?php foreach ($optionen as $o): ?>
<option value="<?= (int) $o['id'] ?>"><?= mannschaften_h($o['nachname'] . ', ' . $o['vorname']) ?></option>
<?php endforeach; ?>
</select></p>
<button type="submit">Person zuordnen</button>
</form>
<?php endif; ?>

<?php else: ?>
<p><a href="mannschaften.php">Zur Liste</a></p>
<?php endif; ?>
</body>
</html>
