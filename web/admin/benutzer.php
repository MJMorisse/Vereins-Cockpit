<?php
declare(strict_types=1);

// Benutzerverwaltung im Adminbereich (M2-02). Schreibt ausschliesslich ueber web/kern/benutzer.php (kein SQL in web/admin/).
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/benutzer.php';

// Zugang: ohne Anmeldung keine Seite und keine Liste. Dieser Block steht vor jeder Ausgabe.
$benutzer = vc_admin_angemeldet();
if (!kern_benutzer_zugang_erlaubt($benutzer)) {
    vc_admin_weiterleiten('login.php');
}
$angemeldet = (string) $benutzer;

$erfolge = [];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = vc_admin_csrf_pruefen(
        vc_admin_post_text('csrf_token', 200),
        isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null
    );
    if (!$csrfOk) {
        $fehler[] = VC_ADMIN_MELDUNG_CSRF;
    } else {
        $aktion = vc_admin_post_text('aktion', 32) ?? '';
        $id = (int) (vc_admin_post_text('id', 20) ?? '0');
        $name = trim(vc_admin_post_text('benutzername', 256) ?? '');
        $passwort = vc_admin_post_text('passwort', VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES) ?? '';
        $wiederholung = vc_admin_post_text('passwort_wiederholung', VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES) ?? '';

        $ergebnis = match ($aktion) {
            'anlegen' => kern_benutzer_anlegen($name, $passwort, $wiederholung, $angemeldet),
            'passwort' => kern_benutzer_passwort_setzen($id, $passwort, $wiederholung, $angemeldet),
            'deaktivieren' => kern_benutzer_aktiv_setzen($id, false, $angemeldet),
            'aktivieren' => kern_benutzer_aktiv_setzen($id, true, $angemeldet),
            default => ['ok' => false, 'fehler' => ['Diese Aktion ist nicht bekannt.'], 'meldung' => ''],
        };
        if ($ergebnis['ok']) {
            $erfolge[] = $ergebnis['meldung'];
        } else {
            $fehler = array_merge($fehler, $ergebnis['fehler']);
        }
    }
}

// Liste nach dem Schreiben, damit der Stand nach jeder Aktion angezeigt wird.
$konten = kern_benutzer_liste();
$token = vc_admin_csrf_token();
header('Cache-Control: no-store');
$e = static fn (string $wert): string => htmlspecialchars($wert, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Benutzer - Adminbereich</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 1rem; background: #ffffff; color: #1a1a1a; }
main { max-width: 40rem; margin: 0 auto; }
h1 { font-size: 1.5rem; color: #1f4e79; }
h2 { font-size: 1.2rem; color: #1f4e79; margin-top: 2rem; }
label { display: block; margin-top: 0.85rem; font-weight: bold; }
input[type=text], input[type=password] { width: 100%; max-width: 100%; padding: 0.5rem; font-size: 1rem; box-sizing: border-box; border: 1px solid #6b6b6b; }
button { margin-top: 1rem; min-height: 44px; padding: 0.6rem 1.2rem; font-size: 1rem; background: #1f4e79; color: #ffffff; border: 0; cursor: pointer; }
button:disabled { background: #6b6b6b; cursor: not-allowed; }
a:focus, button:focus, input:focus { outline: 3px solid #1f4e79; outline-offset: 2px; }
.hilfe { font-size: 0.9rem; color: #4a4a4a; margin: 0.25rem 0 0; }
.fehler { margin-top: 1rem; padding: 0.75rem; border: 2px solid #8a1c1c; background: #fbeaea; color: #1a1a1a; }
.erfolg { margin-top: 1rem; padding: 0.75rem; border: 2px solid #1f4e79; background: #e8f0f8; color: #1a1a1a; }
ul.konten { list-style: none; padding: 0; margin: 0; }
li.konto { border: 1px solid #6b6b6b; padding: 0.75rem; margin: 0 0 1rem 0; overflow-wrap: anywhere; }
.status { font-weight: normal; margin-left: 0.5rem; }
</style>
</head>
<body>
<main>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Benutzer</h1>
<p>Angemeldet als <?= $e($angemeldet) ?></p>

<?php foreach ($fehler as $meldung): ?>
<p class="fehler" role="alert"><?= $e($meldung) ?></p>
<?php endforeach; ?>
<?php foreach ($erfolge as $meldung): ?>
<p class="erfolg" role="status"><?= $e($meldung) ?></p>
<?php endforeach; ?>

<section aria-labelledby="ueberschrift-neu">
<h2 id="ueberschrift-neu">Neues Konto anlegen</h2>
<form method="post" action="benutzer.php" autocomplete="off">
  <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
  <input type="hidden" name="aktion" value="anlegen">
  <label for="neu-name">Benutzername</label>
  <input type="text" id="neu-name" name="benutzername" maxlength="64" required aria-describedby="hilfe-name" spellcheck="false">
  <p id="hilfe-name" class="hilfe">Kleinbuchstaben a bis z, Ziffern, Punkt, Bindestrich, Unterstrich. Höchstens 64 Zeichen.</p>
  <label for="neu-passwort">Passwort</label>
  <input type="password" id="neu-passwort" name="passwort" maxlength="1024" required autocomplete="new-password" aria-describedby="hilfe-passwort">
  <p id="hilfe-passwort" class="hilfe">Mindestens 12 Zeichen, höchstens 72 Bytes. Umlaute und Sonderzeichen brauchen mehr als ein Byte.</p>
  <label for="neu-wiederholung">Passwort wiederholen</label>
  <input type="password" id="neu-wiederholung" name="passwort_wiederholung" maxlength="1024" required autocomplete="new-password">
  <button type="submit">Konto anlegen</button>
</form>
</section>

<section aria-labelledby="ueberschrift-liste">
<h2 id="ueberschrift-liste">Konten</h2>
<?php if ($konten === null): ?>
<p class="fehler" role="alert">Die Konten können derzeit nicht geladen werden.</p>
<?php elseif ($konten === []): ?>
<p>Es gibt noch keine Konten.</p>
<?php else: ?>
<ul class="konten">
<?php foreach ($konten as $konto):
    $id = (int) $konto['id'];
    $selbst = $konto['benutzername'] === $angemeldet;
?>
  <li class="konto">
    <p><strong><?= $e($konto['benutzername']) ?></strong><?= $selbst ? ' (Sie)' : '' ?>
      <span class="status"><?= $konto['aktiv'] ? 'aktiv' : 'deaktiviert' ?></span></p>
    <p class="hilfe">Angelegt am <?= $e($konto['angelegt_am']) ?></p>

    <?php if ($konto['aktiv']): ?>
    <form method="post" action="benutzer.php">
      <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
      <input type="hidden" name="aktion" value="deaktivieren">
      <input type="hidden" name="id" value="<?= $id ?>">
      <?php if ($selbst): ?>
      <button type="submit" disabled aria-describedby="hilfe-konto-<?= $id ?>">Konto deaktivieren</button>
      <p id="hilfe-konto-<?= $id ?>" class="hilfe">Das eigene Konto kann nicht deaktiviert werden.</p>
      <?php else: ?>
      <button type="submit">Konto deaktivieren</button>
      <?php endif; ?>
    </form>
    <?php else: ?>
    <form method="post" action="benutzer.php">
      <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
      <input type="hidden" name="aktion" value="aktivieren">
      <input type="hidden" name="id" value="<?= $id ?>">
      <button type="submit">Konto aktivieren</button>
    </form>
    <?php endif; ?>

    <form method="post" action="benutzer.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
      <input type="hidden" name="aktion" value="passwort">
      <input type="hidden" name="id" value="<?= $id ?>">
      <label for="pw-<?= $id ?>">Neues Passwort für <?= $e($konto['benutzername']) ?></label>
      <input type="password" id="pw-<?= $id ?>" name="passwort" maxlength="1024" required autocomplete="new-password" aria-describedby="hilfe-pw-<?= $id ?>">
      <p id="hilfe-pw-<?= $id ?>" class="hilfe">Mindestens 12 Zeichen, höchstens 72 Bytes.</p>
      <label for="pwb-<?= $id ?>">Passwort wiederholen</label>
      <input type="password" id="pwb-<?= $id ?>" name="passwort_wiederholung" maxlength="1024" required autocomplete="new-password">
      <button type="submit">Passwort setzen</button>
    </form>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>

<p><a href="index.php">Zurück zum Adminbereich</a></p>
</main>
</body>
</html>
