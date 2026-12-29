<?php
declare(strict_types=1);

// Adminbereich: Aktuelles anlegen, aendern, loeschen, veroeffentlichen. Nur nach Anmeldung, mit CSRF-Pruefung.
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/aktuelles_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$meldungen = [];
$ansicht = 'liste';
$id = null;
$werte = ['titel' => '', 'anreisser' => '', 'text' => '', 'datum' => date('Y-m-d'), 'veroeffentlicht' => 0];
$eintraege = [];

$gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !vc_admin_csrf_pruefen($gesendet, $token)) {
    $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $aktion = $_POST['aktion'] ?? '';
    $postId = is_string($_POST['id'] ?? null) && ctype_digit($_POST['id']) ? (int) $_POST['id'] : null;
    if ($aktion === 'loeschen' && $postId !== null) {
        $r = kern_aktuelles_loeschen($postId);
        $meldungen[] = $r['ok'] ? 'Eintrag gelöscht.' : 'Nicht gelöscht: ' . implode(' ', $r['fehler']);
    } elseif ($aktion === 'speichern') {
        $id = $postId;
        $werte = aktuelles_werte_aus_post($_POST);
        $r = kern_aktuelles_speichern($id, $werte);
        if ($r['ok']) {
            $meldungen[] = 'Eintrag gespeichert.';
            $werte = null;
        } else {
            $meldungen[] = 'Nicht gespeichert: ' . implode(' ', $r['fehler']);
            $ansicht = 'formular';
        }
    } else {
        $meldungen[] = 'Unbekannte Aktion.';
    }
}

try {
    if ($ansicht === 'formular' || (isset($_GET['neu']) && $_SERVER['REQUEST_METHOD'] !== 'POST')) {
        $ansicht = 'formular';
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
        $z = kern_aktuelles_einzel_alle((int) $_GET['id']);
        if ($z === null) {
            $meldungen[] = 'Eintrag nicht gefunden.';
        } else {
            $ansicht = 'formular';
            $id = (int) $z['id'];
            $werte = ['titel' => (string) $z['titel'], 'anreisser' => (string) $z['anreisser'], 'text' => (string) $z['text'], 'datum' => (string) $z['datum'], 'veroeffentlicht' => (int) $z['veroeffentlicht']];
        }
    }
    if ($ansicht === 'liste') {
        $eintraege = kern_aktuelles_liste_alle();
    }
} catch (Throwable $e) {
    error_log('VC Admin Aktuelles: ' . $e->getMessage());
    $meldungen[] = 'Die Aktuelles-Einträge sind derzeit nicht verfügbar.';
    $eintraege = [];
}

if ($ansicht === 'formular' && $werte === null) {
    $werte = ['titel' => '', 'anreisser' => '', 'text' => '', 'datum' => date('Y-m-d'), 'veroeffentlicht' => 0];
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Aktuelles pflegen</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Aktuelles pflegen</h1>
<?php foreach ($meldungen as $m): ?>
<p role="status"><?= htmlspecialchars((string) $m, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>
<?php if ($ansicht === 'liste'): ?>
<p><a href="aktuelles.php?neu=1">Neuer Eintrag</a></p>
<?= aktuelles_liste_html($eintraege, $token) ?>
<?php else: ?>
<p><a href="aktuelles.php">Zur Liste</a></p>
<h2><?= $id === null ? 'Neuer Eintrag' : 'Eintrag bearbeiten' ?></h2>
<?= aktuelles_formular_html($werte ?? [], $id, $token, []) ?>
<?php endif; ?>
</body>
</html>
