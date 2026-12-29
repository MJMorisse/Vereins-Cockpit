<?php
declare(strict_types=1);

// Adminbereich: Inhalte pflegen (Impressum, Datenschutz, Kontakt-Einleitung). Nur nach Anmeldung, mit CSRF-Pruefung.
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/inhalte_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$seite = $_POST['schluessel'] ?? $_GET['seite'] ?? 'impressum';
$schluessel = is_string($seite) && in_array($seite, KERN_SEITENTEXT_SCHLUESSEL, true) ? $seite : 'impressum';

$gespeichert = null;
$meldungen = [];
$werte = null;
$stand = null;
$lesefehler = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $gespeichert = false;
        $meldungen = [VC_ADMIN_MELDUNG_CSRF];
    } else {
        $ergebnis = inhalte_post_verarbeiten($schluessel, $_POST, $benutzer, 'kern_seitentext_speichern');
        $gespeichert = $ergebnis['gespeichert'];
        $meldungen = $ergebnis['meldungen'];
        $werte = $ergebnis['werte'];
        $stand = $ergebnis['stand'];
    }
}

if ($werte === null || $stand === null) {
    $alle = kern_seitentexte_lesen();
    $lesefehler = $alle === null;
    $aktuell = ($alle ?? [])[$schluessel] ?? ['titel' => '', 'text' => ''];
    $werte = $werte ?? $aktuell;
    $stand = $stand ?? $aktuell;
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Inhalte pflegen</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Inhalte pflegen: <?= htmlspecialchars(INHALTE_BEZEICHNUNG[$schluessel], ENT_QUOTES, 'UTF-8') ?></h1>
<p>Auswahl:
<?php foreach (INHALTE_BEZEICHNUNG as $k => $bez): ?>
  <a href="inhalte.php?seite=<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"<?= $k === $schluessel ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($bez, ENT_QUOTES, 'UTF-8') ?></a>
<?php endforeach; ?>
</p>
<?php if ($lesefehler): ?>
<p role="alert"><strong>Warnung:</strong> Die gespeicherten Inhalte konnten nicht gelesen werden. Die Felder unten zeigen nicht den gespeicherten Stand. Bitte prüfen Sie den Stand, bevor Sie speichern.</p>
<?php endif; ?>
<?php if ($schluessel !== 'kontakt'): ?>
<p><strong>Hinweis:</strong> Der Text ist ein Platzhalter, bis er ersetzt ist. Vor dem Livegang muss ein Anwalt den Text prüfen lassen.</p>
<?php endif; ?>
<?= inhalte_formular_html($schluessel, $werte, $stand, $token, $gespeichert, $meldungen) ?>
</body>
</html>
