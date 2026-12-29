<?php
declare(strict_types=1);

// Stammdaten im Adminbereich (Name, Kontakt-E-Mail, Kontakt-Telefon).
// Nur nach Anmeldung, mit CSRF-Pruefung (bestehende Mechanik aus anmeldung_lib.php).
// Stand-Pruefung (Konzept 5, Punkt 5): Der Stand beim Oeffnen wird je Feld als verstecktes Feld mitgeschickt.
// Ablauf nach dem Absenden in stammdaten_post_verarbeiten(); Schreiben nur ueber die Kern-Schnittstelle.
// Auswirkungsanzeige (Konzept 5, Punkt 3) steht dauerhaft vor dem Speichern; geaenderte Felder sind markiert.
// Funktioniert ohne JavaScript.
// Lesefehler (Konzept Abschnitt 9, 18.12.2026): Das Formular bleibt sichtbar. Beim Speichern wird nichts
// geschrieben und nichts ueberschrieben; die Meldung ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH wird gezeigt.
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/stammdaten_lib.php';
require_once __DIR__ . '/lesefehler_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

// null = Lesefehler (Datenbank nicht erreichbar). [] oder Werte = Lesen hat funktioniert.
$vd = kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER);
$lesefehler = $vd === null;

$meldungen = [];
// null = Formular zeigt den aktuellen Stand aus der Datenbank (GET, Erfolg, fehlender Stand).
$werte = null;
$stand = null;
$gespeichert = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $lesefehler) {
    // Lesefehler: nichts schreiben, nichts ueberschreiben. Eingaben bleiben im Formular.
    $meldungen[] = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
    $werte = stammdaten_werte_aus_post($_POST);
    $stand = array_fill_keys(STAMMDATEN_FELDER, null);
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } else {
        $zustand = stammdaten_post_verarbeiten($_POST, $benutzer, 'kern_vereinsdaten_speichern');
        $meldungen = $zustand['meldungen'];
        $werte = $zustand['werte'];
        $stand = $zustand['stand'];
        $gespeichert = $zustand['gespeichert'];
    }
}

if ($lesefehler) {
    // Formular ohne Datenbankwerte. Speichern ist durch den Lesefehler oben gesperrt.
    $werte = $werte ?? array_fill_keys(STAMMDATEN_FELDER, '');
    $stand = $stand ?? array_fill_keys(STAMMDATEN_FELDER, null);
} elseif ($werte === null || $stand === null) {
    $dbStand = stammdaten_stand_aus_werten($vd);
    if ($stand === null) {
        $stand = $dbStand;
    }
    if ($werte === null) {
        $werte = array_map(static fn($w): string => $w ?? '', $dbStand);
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
<title>Stammdaten</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a> | <a href="logo.php">Vereinslogo hochladen</a></p>
<h1>Stammdaten des Vereins</h1>
<?php if (!$lesefehler): ?>
<p>Name, Kontakt-E-Mail und Kontakt-Telefon. Leere Felder werden als leer gespeichert.</p>
<?php endif; ?>
<?= stammdaten_formular_html($werte, $stand, $token, $meldungen, $gespeichert) ?>
</body>
</html>
