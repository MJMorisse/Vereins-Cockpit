<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Adminbereich</title>
</head>
<body>
<p>Angemeldet als <?= htmlspecialchars($benutzer, ENT_QUOTES, 'UTF-8') ?></p>
<p><a href="stammdaten.php">Stammdaten pflegen</a> (Name, Kontakt-E-Mail, Kontakt-Telefon)</p>
<p><a href="logo.php">Vereinslogo hochladen</a> (PNG, JPG oder WebP, h&ouml;chstens 2 MB)</p>
<p><a href="inhalte.php">Inhalte pflegen</a> (Impressum, Datenschutz, Kontakt-Einleitung)</p>
<p><a href="aktuelles.php">Aktuelles pflegen</a> (anlegen, ändern, löschen, veröffentlichen)</p>
<p><a href="personen.php">Personen pflegen</a> (Name, Kontakt, Mitgliedsstatus)</p>
<p><a href="mannschaften.php">Mannschaften pflegen</a> (anlegen, umbenennen, deaktivieren, Personen zuordnen)</p>
<p><a href="benutzer.php">Benutzer verwalten</a> (Adminkonten anlegen, Passwort setzen, aktivieren, deaktivieren)</p>
<form method="post" action="logout.php">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Abmelden</button>
</form>
</body>
</html>
