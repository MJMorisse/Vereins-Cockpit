<?php
declare(strict_types=1);

// Stammdaten im Adminbereich (Name, Kontakt-E-Mail, Kontakt-Telefon).
// Nur nach Anmeldung, mit CSRF-Pruefung (bestehende Mechanik aus anmeldung_lib.php).
// Stand-Pruefung (Konzept 5, Punkt 5): Der Stand beim Oeffnen wird je Feld als verstecktes Feld mitgeschickt.
// Schreiben nur ueber kern_vereinsdaten_speichern(). Auswirkungsanzeige (Konzept 5, Punkt 3) steht vor dem Speichern im Formular.
// Funktioniert ohne JavaScript.
require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/stammdaten_lib.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
$token = vc_admin_csrf_token();

$meldungen = [];
$erfolg = false;
// null = Formular zeigt den aktuellen Stand aus der Datenbank (GET, Konflikt, fehlender Stand, CSRF-Fehler, Erfolg).
$werte = null;
$stand = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!vc_admin_csrf_pruefen($gesendet, $token)) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } else {
        $stand = stammdaten_stand_aus_post($_POST);
        if ($stand === null) {
            // Ohne vollstaendigen Stand wird nichts geschrieben (Konzept 5, Punkt 5).
            $meldungen[] = STAMMDATEN_MELDUNG_STAND_FEHLT;
            $stand = null;
        } else {
            $werte = stammdaten_werte_aus_post($_POST);
            $fehler = stammdaten_pruefen($werte);
            if ($fehler !== []) {
                // Eingaben bleiben im Formular, nichts wird geschrieben.
                $meldungen = $fehler;
            } else {
                $ergebnis = kern_vereinsdaten_speichern($werte, $benutzer, $stand);
                if ($ergebnis['ok'] === true) {
                    $erfolg = true;
                    $meldungen = ['Die Vereinsdaten wurden gespeichert.'];
                    $werte = null;
                    $stand = null;
                } else {
                    $meldungen = $ergebnis['fehler'];
                    if (($ergebnis['konflikt'] ?? false) === true) {
                        // Konflikt: nichts geschrieben. Formular zeigt den aktuellen Stand, damit die Aenderung neu geprueft werden kann.
                        $werte = null;
                        $stand = null;
                    }
                }
            }
        }
    }
}

if ($werte === null || $stand === null) {
    $vd = kern_vereinsdaten_lesen(STAMMDATEN_FELDER);
    $stand = stammdaten_stand_aus_werten($vd);
    $werte = array_map(static fn($w): string => $w ?? '', $stand);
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
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a> | <a href="logo.php">Vereinslogo hochladen</a></p>
<h1>Stammdaten des Vereins</h1>
<p>Name, Kontakt-E-Mail und Kontakt-Telefon. Leere Felder werden als leer gespeichert.</p>
<?= stammdaten_formular_html($werte, $stand, $token, $meldungen, $erfolg ? $werte : null) ?>
</body>
</html>
