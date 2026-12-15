<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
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
<p><a href="logout.php">Abmelden</a></p>
</body>
</html>
