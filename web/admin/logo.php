<?php
declare(strict_types=1);

// Logo-Upload im Adminbereich. Nur nach Anmeldung, mit CSRF-Pruefung (bestehende Mechanik aus anmeldung_lib.php).
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/../kern/logo.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();
$meldungen = [];
$erfolg = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } else {
        $datei = $_FILES['logo'] ?? [];
        $ergebnis = kern_logo_hochladen(is_array($datei) ? $datei : [], $benutzer);
        $erfolg = $ergebnis['ok'] === true;
        $meldungen = $erfolg ? ['Das Logo wurde gespeichert.'] : $ergebnis['fehler'];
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
<title>Logo hochladen</title>
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Vereinslogo hochladen</h1>
<p>Erlaubt sind PNG, JPG und WebP, höchstens 2 MB.</p>
<?php foreach ($meldungen as $m): ?>
<p><?= htmlspecialchars((string) $m, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>
<form method="post" action="logo.php" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <label>Logo-Datei <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label>
  <button type="submit">Hochladen</button>
</form>
</body>
</html>
