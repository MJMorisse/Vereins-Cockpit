<?php
declare(strict_types=1);

// Logo-Upload im Adminbereich. Nur nach Anmeldung, mit CSRF-Pruefung (bestehende Mechanik aus anmeldung_lib.php).
// Stand-Pruefung (Konzept 5, Punkt 5): Der Stand des Logos beim Oeffnen wird als verstecktes Feld mitgeschickt.
// Fehlt das Feld, wird nichts gespeichert. Nach erfolgreichem Speichern wird der neue Stand ins Formular uebernommen.
// Auswirkungsanzeige (Konzept 5, Punkt 3): Vor dem Hochladen steht im Formular, wo das Logo erscheint.
// Lesefehler (Konzept Abschnitt 9, 18.12.2026): Das Formular bleibt sichtbar. Beim Hochladen wird nichts
// gespeichert und nichts ueberschrieben; die Meldung ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH wird gezeigt.
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/lesefehler_lib.php';
require_once __DIR__ . '/../kern/logo.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

// null = Lesefehler (Datenbank nicht erreichbar).
$vd = kern_vereinsdaten_lesen_status(['logo_pfad']);
$lesefehler = $vd === null;

$meldungen = [];
$erfolg = false;
$standLogo = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $lesefehler) {
    // Lesefehler: nichts hochladen, nichts ueberschreiben.
    $meldungen[] = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif (!is_string($_POST['stand_logo_pfad'] ?? null)) {
        // Ohne Stand wird nicht geschrieben (Konzept 5, Punkt 5).
        $meldungen[] = 'Der Stand des Logos fehlt. Bitte laden Sie die Seite neu.';
    } else {
        // Stand, den der Benutzer beim Oeffnen gesehen hat (auch ein leerer Stand, wenn noch kein Logo existiert).
        $standLogo = $_POST['stand_logo_pfad'];
        $erwartet = ['logo_pfad' => $standLogo];
        $datei = $_FILES['logo'] ?? [];
        $ergebnis = kern_logo_hochladen(is_array($datei) ? $datei : [], $benutzer, $erwartet);
        $erfolg = $ergebnis['ok'] === true;
        $meldungen = $erfolg ? ['Das Logo wurde gespeichert.'] : $ergebnis['fehler'];
        if ($erfolg) {
            // Neuer Stand ins Formular, damit ein zweiter Upload auf derselben Seite nicht als Konflikt endet.
            $standLogo = (string) ($ergebnis['pfad'] ?? '');
        }
    }
}

if (!$lesefehler && $standLogo === null) {
    // GET (oder POST ohne gueltige Anmeldung-Pruefung): aktueller Stand aus der Kern-Schnittstelle.
    $standLogo = (string) ($vd['logo_pfad'] ?? '');
}

$auswirkungen = kern_vereinsdaten_auswirkungen(['logo_pfad']);

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Logo hochladen</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Vereinslogo hochladen</h1>
<?php foreach ($meldungen as $m): ?>
<p><?= htmlspecialchars((string) $m, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>
<p>Erlaubt sind PNG, JPG und WebP, höchstens 2 MB.</p>
<section>
  <h2>Auswirkung</h2>
  <p>Ein neues Logo ersetzt das bisherige. Es erscheint an folgender Stelle:</p>
  <ul>
<?php foreach ($auswirkungen as $stelle): ?>
    <li><?= htmlspecialchars($stelle, ENT_QUOTES, 'UTF-8') ?></li>
<?php endforeach; ?>
  </ul>
</section>
<form method="post" action="logo.php" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <input type="hidden" name="stand_logo_pfad" value="<?= htmlspecialchars((string) $standLogo, ENT_QUOTES, 'UTF-8') ?>">
  <label>Logo-Datei <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label>
  <button type="submit">Hochladen</button>
</form>
</body>
</html>
