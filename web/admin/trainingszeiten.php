<?php
declare(strict_types=1);

/*
 * Adminseite Trainingszeiten (M2-03c). Nur nach Anmeldung, mit CSRF-Pruefung.
 * Kein SQL hier: Lesen und Schreiben ausschliesslich ueber web/kern/trainingszeiten.php (Konzept 5.1, 5.2).
 * Funktioniert ohne JavaScript; Fehler, Warnungen und Leerzustaende stehen im HTML.
 * Loeschen nur nach ausdruecklicher Bestaetigung (Kaestchen).
 */
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/trainingszeiten.php';

function tz_h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function tz_post_text(string $schluessel): string
{
    return is_string($_POST[$schluessel] ?? null) ? $_POST[$schluessel] : '';
}

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$leer = ['wochentag' => '', 'beginn' => '', 'ende' => '', 'ort' => '', 'mannschaft_id' => ''];
$meldungen = [];
$hinweis = null;
$warnungen = null;
$warnungGeprueft = false;
$ansicht = 'liste';
$id = 0;
$form = $leer;
$zeit = null;
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($methode === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $aktion = tz_post_text('aktion');
    $postId = ctype_digit(tz_post_text('id')) ? (int) tz_post_text('id') : 0;
    $form = [
        'wochentag' => tz_post_text('wochentag'),
        'beginn' => tz_post_text('beginn'),
        'ende' => tz_post_text('ende'),
        'ort' => tz_post_text('ort'),
        'mannschaft_id' => tz_post_text('mannschaft_id'),
    ];
    $id = $postId;
    $bestaetigt = tz_post_text('bestaetigt') === '1';

    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
        $ansicht = $postId > 0 ? 'detail' : 'neu';
    } elseif ($aktion === 'anlegen') {
        $ergebnis = kern_trainingszeiten_anlegen($form);
        if ($ergebnis['ok']) {
            $hinweis = 'Die Trainingszeit wurde angelegt.';
            $warnungen = $ergebnis['warnungen'];
            $warnungGeprueft = true;
            $form = $leer;
            $ansicht = 'liste';
        } else {
            $meldungen = $ergebnis['fehler'];
            $ansicht = 'neu';
        }
    } elseif ($postId > 0 && $aktion === 'aendern') {
        $ergebnis = kern_trainingszeiten_aendern($postId, $form);
        if ($ergebnis['ok']) {
            $hinweis = 'Die Trainingszeit wurde ge\u{00e4}ndert.';
            $warnungen = $ergebnis['warnungen'];
            $warnungGeprueft = true;
            $form = $leer;
            $ansicht = 'liste';
        } else {
            $meldungen = $ergebnis['fehler'];
            $ansicht = 'detail';
        }
    } elseif ($postId > 0 && $aktion === 'loeschen') {
        if (!$bestaetigt) {
            $meldungen[] = 'Bitte best\u{00e4}tigen Sie das endg\u{00fc}ltige L\u{00f6}schen mit dem Kästchen.';
            $ansicht = 'detail';
        } else {
            $ergebnis = kern_trainingszeiten_loeschen($postId);
            if ($ergebnis['ok']) {
                $hinweis = 'Die Trainingszeit wurde gel\u{00f6}scht.';
                $form = $leer;
                $ansicht = 'liste';
            } else {
                $meldungen = $ergebnis['fehler'];
                $ansicht = 'detail';
            }
        }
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

$liste = [];
$lesefehler = false;
$mannschaften = kern_mannschaften_liste();
if ($mannschaften === null) {
    $mannschaften = [];
}
$mannschaftNamen = [];
foreach ($mannschaften as $m) {
    $mannschaftNamen[(int) $m['id']] = (string) $m['name'];
}

if ($ansicht === 'liste') {
    $geladen = kern_trainingszeiten_liste();
    if ($geladen === null) {
        $lesefehler = true;
    } else {
        $liste = $geladen;
    }
}

if ($ansicht === 'detail') {
    $lesen = kern_trainingszeiten_lesen($id);
    if (!$lesen['ok']) {
        $meldungen[] = KERN_TZ_MELDUNG_LESEN;
        $ansicht = 'nichtda';
    } elseif ($lesen['zeit'] === null) {
        $meldungen[] = KERN_TZ_MELDUNG_NICHT_GEFUNDEN_ANZEIGE;
        $ansicht = 'nichtda';
    } else {
        $zeit = $lesen['zeit'];
        if ($methode !== 'POST') {
            $form = [
                'wochentag' => (string) $zeit['wochentag'],
                'beginn' => (string) $zeit['beginn'],
                'ende' => (string) $zeit['ende'],
                'ort' => (string) $zeit['ort'],
                'mannschaft_id' => $zeit['mannschaft_id'] === null ? '' : (string) $zeit['mannschaft_id'],
            ];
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
<title>Trainingszeiten</title>
<style>
body { font-family: sans-serif; margin: 1rem; line-height: 1.5; max-width: 40rem; }
input, select, button { font-size: 1rem; min-height: 44px; box-sizing: border-box; }
input, select { width: 100%; max-width: 30rem; padding: .4rem; }
button { padding: .5rem 1.2rem; margin-top: .5rem; }
:focus-visible { outline: 3px solid #1a5fb4; }
.fehler { border: 2px solid #b00020; padding: .5rem 1rem; color: #b00020; }
.warnung { border: 2px solid #8a5a00; padding: .5rem 1rem; }
.hinweis, .klein { font-size: .9em; color: #444; }
ul.liste { padding-left: 1.2rem; }
ul.liste li { margin-bottom: .8rem; }
fieldset { border: 1px solid #999; padding: 1rem; margin-bottom: 1rem; }
</style>
</head>
<body>
<p><a href="index.php">Zur&uuml;ck zum Adminbereich</a></p>
<h1>Trainingszeiten</h1>
<?php if ($hinweis !== null): ?>
<p role="status"><?= tz_h($hinweis) ?></p>
<?php endif; ?>
<?php if ($warnungGeprueft && $warnungen === null): ?>
<p role="status" class="warnung">Die &Uuml;berschneidungspr&uuml;fung ist gerade nicht m&ouml;glich. Die Trainingszeit ist gespeichert.</p>
<?php elseif ($warnungGeprueft && $warnungen !== []): ?>
<div role="status" class="warnung">
<p><strong>Warnung: &Uuml;berschneidung am selben Ort.</strong> Die Zeit ist gespeichert. Folgende Trainingszeiten &uuml;berschneiden sich:</p>
<ul>
<?php foreach ($warnungen as $w): ?>
<li><?= tz_h(KERN_TZ_WOCHENTAGE[(int) $w['wochentag']] . ', ' . $w['beginn'] . ' &ndash; ' . $w['ende'] . ', ' . $w['ort']) ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>
<?php if ($meldungen !== []): ?>
<div role="alert" class="fehler"><ul>
<?php foreach ($meldungen as $meldung): ?>
<li><?= tz_h($meldung) ?></li>
<?php endforeach; ?>
</ul></div>
<?php endif; ?>

<?php if ($ansicht === 'liste'): ?>
<p><a href="trainingszeiten.php?aktion=neu">Trainingszeit anlegen</a></p>
<?php if ($lesefehler): ?>
<p class="fehler" role="alert">Die Trainingszeiten k&ouml;nnen gerade nicht geladen werden. Bitte sp&auml;ter erneut versuchen.</p>
<?php elseif ($liste === []): ?>
<p>Noch keine Trainingszeiten erfasst. &Uuml;ber &bdquo;Trainingszeit anlegen&ldquo; legen Sie die erste an.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($liste as $z): ?>
<li>
<a href="trainingszeiten.php?id=<?= (int) $z['id'] ?>"><?= tz_h(KERN_TZ_WOCHENTAGE[(int) $z['wochentag']] . ', ' . $z['beginn'] . ' bis ' . $z['ende'] . ' Uhr') ?></a>
&ndash; <?= tz_h($z['ort']) ?><?= $z['mannschaft_id'] !== null && isset($mannschaftNamen[$z['mannschaft_id']]) ? ' (' . tz_h($mannschaftNamen[$z['mannschaft_id']]) . ')' : '' ?>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<?php elseif ($ansicht === 'neu' || $ansicht === 'detail'): ?>
<p><a href="trainingszeiten.php">Zur Liste</a></p>
<h2><?= $ansicht === 'neu' ? 'Trainingszeit anlegen' : 'Trainingszeit bearbeiten' ?></h2>
<form method="post" action="trainingszeiten.php">
<fieldset>
<legend>Zeit und Ort</legend>
<input type="hidden" name="csrf_token" value="<?= tz_h($token) ?>">
<input type="hidden" name="aktion" value="<?= $ansicht === 'neu' ? 'anlegen' : 'aendern' ?>">
<?php if ($ansicht === 'detail'): ?>
<input type="hidden" name="id" value="<?= (int) $id ?>">
<?php endif; ?>
<p><label for="wochentag">Wochentag <span class="hinweis">(Pflicht)</span></label><br>
<select id="wochentag" name="wochentag" required>
<option value="">Bitte w&auml;hlen</option>
<?php foreach (KERN_TZ_WOCHENTAGE as $nr => $name): ?>
<option value="<?= (int) $nr ?>"<?= $form['wochentag'] === (string) $nr ? ' selected' : '' ?>><?= tz_h($name) ?></option>
<?php endforeach; ?>
</select></p>
<p><label for="beginn">Beginn <span class="hinweis">(Pflicht)</span></label><br>
<input id="beginn" name="beginn" type="time" value="<?= tz_h($form['beginn']) ?>" required></p>
<p><label for="ende">Ende <span class="hinweis">(Pflicht, nach dem Beginn)</span></label><br>
<input id="ende" name="ende" type="time" value="<?= tz_h($form['ende']) ?>" required></p>
<p><label for="ort">Ort <span class="hinweis">(Pflicht, h&ouml;chstens 100 Zeichen)</span></label><br>
<input id="ort" name="ort" type="text" maxlength="100" value="<?= tz_h($form['ort']) ?>" autocomplete="off" required></p>
<p><label for="mannschaft_id">Mannschaft <span class="hinweis">(optional, z. B. bei Hallenzeiten leer lassen)</span></label><br>
<select id="mannschaft_id" name="mannschaft_id">
<option value="">Keine Mannschaft</option>
<?php foreach ($mannschaften as $m): ?>
<?php if ((bool) $m['aktiv'] || (string) $m['id'] === $form['mannschaft_id']): ?>
<option value="<?= (int) $m['id'] ?>"<?= (string) $m['id'] === $form['mannschaft_id'] ? ' selected' : '' ?>><?= tz_h((string) $m['name']) ?><?= (bool) $m['aktiv'] ? '' : ' (deaktiviert)' ?></option>
<?php endif; ?>
<?php endforeach; ?>
</select></p>
<button type="submit"><?= $ansicht === 'neu' ? 'Trainingszeit anlegen' : 'Speichern' ?></button>
</fieldset>
</form>

<?php if ($ansicht === 'detail'): ?>
<form method="post" action="trainingszeiten.php">
<fieldset>
<legend>L&ouml;schen</legend>
<input type="hidden" name="csrf_token" value="<?= tz_h($token) ?>">
<input type="hidden" name="aktion" value="loeschen">
<input type="hidden" name="id" value="<?= (int) $id ?>">
<p class="hinweis">Das L&ouml;schen ist endg&uuml;ltig. Die Trainingszeit verschwindet dann aus allen Ansichten.</p>
<p><label><input type="checkbox" name="bestaetigt" value="1"> Ich m&ouml;chte diese Trainingszeit endg&uuml;ltig l&ouml;schen.</label></p>
<button type="submit">Trainingszeit l&ouml;schen</button>
</fieldset>
</form>
<?php endif; ?>

<?php else: ?>
<p><a href="trainingszeiten.php">Zur Liste</a></p>
<?php endif; ?>
</body>
</html>
