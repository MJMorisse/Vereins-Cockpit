<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/protokoll_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
// Nur lesen: kein Formular, kein POST, kein CSRF-Feld. Daten nur ueber web/admin/protokoll_lib.php (Kern-Funktionen).
$protokoll = vc_protokoll_daten();
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Protokoll - Adminbereich</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 1rem; background: #ffffff; color: #1a1a1a; line-height: 1.4; }
main { max-width: 720px; margin: 0 auto; }
h1 { font-size: 1.4rem; color: #1f4e79; margin: 0.5rem 0; }
table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: 0.5rem 0.4rem; border-bottom: 1px solid #c8c8c8; vertical-align: top; overflow-wrap: anywhere; }
th { color: #1f4e79; }
.hinweis { border: 2px solid #8a1c1c; background: #fbeaea; padding: 0.6rem; }
a:focus { outline: 3px solid #1f4e79; outline-offset: 2px; }
small { color: #4a4a4a; }
</style>
</head>
<body>
<main>
<h1>Protokoll</h1>
<p><a href="index.php">Zur Übersicht</a></p>
<p>Angemeldet als <?= htmlspecialchars($benutzer, ENT_QUOTES, 'UTF-8') ?></p>
<p><small>Änderungen an Personen und Trainingszeiten, neueste zuerst, höchstens 50 Einträge. Alte und neue Werte werden hier nicht angezeigt.</small></p>

<?php if (!$protokoll['ok']): ?>
<p class="hinweis" role="alert"><?= htmlspecialchars(VC_PROTOKOLL_MELDUNG_LESEN, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($protokoll['eintraege'] === []): ?>
<p>Noch keine Änderungen protokolliert.</p>
<?php else: ?>
<table>
<thead>
<tr><th scope="col">Bereich</th><th scope="col">Feld</th><th scope="col">Zeitpunkt</th><th scope="col">Benutzer</th></tr>
</thead>
<tbody>
<?php foreach ($protokoll['eintraege'] as $z): ?>
<tr>
  <td><?= htmlspecialchars($z['bereich'], ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($z['feld'], ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($z['zeitpunkt'], ENT_QUOTES, 'UTF-8') ?></td>
  <td><?= htmlspecialchars($z['benutzer'], ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</main>
</body>
</html>
