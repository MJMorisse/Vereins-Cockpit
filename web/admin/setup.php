<?php
declare(strict_types=1);

// Setup-Assistent im Adminbereich (M4-03, Asana 1221371282003870).
// Vier Schritte: Name und Kontakt, Logo, Farben, Startseite (Inhalte und Reihenfolge in setup_lib.php).
// Nur nach Anmeldung, mit Recht 'admin' fuer setup.php (web/kern/rechte.php).
// CSRF-Pruefung bei jedem POST. Jeder Schritt speichert einzeln ueber die Kern-Schnittstelle:
//   Name und Kontakt: stammdaten_post_verarbeiten() -> kern_vereinsdaten_speichern()
//   Logo:             kern_logo_hochladen() (web/kern/logo.php)
//   Farben:           dw_speichern() mit DW_VEREIN_ID (web/kern/gestaltung/designwerte_schnittstelle.php)
// Startseite: nur Anzeige, kein Schreiben.
// Lesefehler: Bei Schreibversuchen wird nichts geschrieben und nichts ueberschrieben (wie stammdaten.php).
// Funktioniert ohne JavaScript.

require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/lesefehler_lib.php';
require_once __DIR__ . '/setup_lib.php';
require_once __DIR__ . '/../kern/rechte.php';
require_once __DIR__ . '/../kern/logo.php';
require_once __DIR__ . '/../kern/gestaltung/designwerte_schnittstelle.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
kern_recht_seite_pruefen('setup.php', vc_admin_rolle_aktuell());
$token = vc_admin_csrf_token();

$schritt = setup_schritt(is_string($_GET['schritt'] ?? null) ? $_GET['schritt'] : null);
$istPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$csrfOk = true;
if ($istPost) {
    $gesendet = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    $csrfOk = vc_admin_csrf_pruefen($gesendet, $token);
}

$meldungen = [];
$inhalt = '';

if ($schritt === 'name') {
    // null = Lesefehler (Datenbank nicht erreichbar).
    $vd = kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER);
    if ($vd === null) {
        $meldungen[] = SETUP_MELDUNG_LESEN;
    }
    $daten = setup_name_daten($vd);

    if ($istPost && $vd === null) {
        // Lesefehler: nichts schreiben, nichts ueberschreiben. Eingaben bleiben im Formular.
        $meldungen[] = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
        $daten = ['werte' => stammdaten_werte_aus_post($_POST), 'stand' => array_fill_keys(STAMMDATEN_FELDER, null)];
    } elseif ($istPost && !$csrfOk) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif ($istPost) {
        $ergebnis = stammdaten_post_verarbeiten($_POST, $benutzer, 'kern_vereinsdaten_speichern');
        $meldungen = array_merge($meldungen, $ergebnis['meldungen']);
        $daten = ['werte' => $ergebnis['werte'] ?? stammdaten_werte_aus_post($_POST), 'stand' => $ergebnis['stand']];
        if ($ergebnis['gespeichert'] !== null || $ergebnis['stand'] === null) {
            // Nach Erfolg oder ohne Stand: aktuellen Stand neu lesen, damit das Formular den gespeicherten Stand zeigt.
            $neu = kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER);
            if ($neu !== null) {
                $daten = setup_name_daten($neu);
            }
        }
    }
    $inhalt = setup_name_formular_html($daten['werte'], $daten['stand'], $token, $meldungen);
} elseif ($schritt === 'logo') {
    // null = Lesefehler (Datenbank nicht erreichbar).
    $vd = kern_vereinsdaten_lesen_status(['logo_pfad']);
    if ($vd === null) {
        $meldungen[] = SETUP_MELDUNG_LESEN;
    }
    $stand = (string) ($vd['logo_pfad'] ?? '');

    if ($istPost && $vd === null) {
        $meldungen[] = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
    } elseif ($istPost && !$csrfOk) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif ($istPost && !is_string($_POST['stand_logo_pfad'] ?? null)) {
        // Ohne Stand wird nicht geschrieben (Konzept 5, Punkt 5).
        $meldungen[] = SETUP_MELDUNG_LOGO_STAND_FEHLT;
    } elseif ($istPost) {
        // Stand, den der Benutzer beim Oeffnen gesehen hat (leer, wenn noch kein Logo existiert).
        $stand = $_POST['stand_logo_pfad'];
        $datei = $_FILES['logo'] ?? [];
        $ergebnis = kern_logo_hochladen(is_array($datei) ? $datei : [], $benutzer, ['logo_pfad' => $stand]);
        if ($ergebnis['ok'] === true) {
            $meldungen[] = SETUP_MELDUNG_LOGO_GESPEICHERT;
            // Neuer Stand ins Formular, damit ein zweiter Upload auf derselben Seite nicht als Konflikt endet.
            $stand = (string) ($ergebnis['pfad'] ?? '');
        } else {
            $meldungen = array_merge($meldungen, $ergebnis['fehler']);
        }
    }
    $inhalt = setup_logo_html($token, $stand, $meldungen);
} elseif ($schritt === 'farben') {
    // null = Lesefehler (Datenbank nicht erreichbar). Ohne Stand gibt es kein Formular.
    $dw = dw_lesen();
    $formular = $dw !== null;
    $alsText = static fn(array $a): array => array_map(static fn($w): string => (string) $w, $a);
    $werte = $alsText($dw ?? []);
    $stand = $werte;
    $vorschau = null;
    if (!$formular) {
        $meldungen[] = SETUP_MELDUNG_DESIGN_LESEN;
    }

    if ($istPost && !$formular) {
        // Lesefehler: nichts schreiben, nichts ueberschreiben.
        $meldungen[] = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
    } elseif ($istPost && !$csrfOk) {
        $meldungen[] = VC_ADMIN_MELDUNG_CSRF;
    } elseif ($istPost) {
        $gesehen = setup_farben_stand_aus_post($_POST);
        if ($gesehen === null) {
            $meldungen[] = SETUP_MELDUNG_FARBEN_STAND_FEHLT;
        } else {
            // Vorlage (design, E-38): Eingabe und Stand bekommen den gespeicherten Wert, damit Speichern design nicht aendert.
            // Ohne Lesewert (null) fehlt design; DesignSpeicher behaelt dann den gespeicherten Wert.
            $vorlage = dw_lesen_vorlage();
            if ($vorlage !== null) {
                $gesehen[DesignWerte::DESIGN_SCHLUESSEL] = $vorlage;
            }
            $eingabe = setup_farben_eingabe($_POST, $gesehen, $vorlage);
            $werte = $eingabe;
            $stand = $gesehen;
            $aktion = is_string($_POST['aktion'] ?? null) ? $_POST['aktion'] : '';

            if ($aktion === 'speichern') {
                $ergebnis = dw_speichern($eingabe, $gesehen, $benutzer);
                foreach ($ergebnis['warnungen'] as $text) {
                    $meldungen[] = SETUP_MELDUNG_KONTRAST . $text;
                }
                if ($ergebnis['ok'] === true) {
                    $meldungen[] = SETUP_MELDUNG_FARBEN_GESPEICHERT;
                    $neu = dw_lesen();
                    if ($neu !== null) {
                        $werte = $stand = $alsText($neu);
                    } else {
                        $formular = false;
                        $meldungen[] = SETUP_MELDUNG_DESIGN_LESEN;
                    }
                } else {
                    $meldungen = array_merge($meldungen, $ergebnis['fehler']);
                    if ($ergebnis['konflikt'] === true) {
                        // Eingabe bleibt im Formular, der Stand wird auf den aktuellen Wert gesetzt.
                        $meldungen[] = STAMMDATEN_HINWEIS_KONFLIKT;
                        $neu = dw_lesen();
                        if ($neu !== null) {
                            $stand = $alsText($neu);
                        } else {
                            $formular = false;
                            $meldungen[] = SETUP_MELDUNG_DESIGN_LESEN;
                        }
                    }
                }
            } else {
                // Vorschau: nur Pruefung und Anzeige, kein Speichern. Wirksamer Wert wie auf der Live-Seite (E-31):
                // Markierungen (override oder abgeleitet) und Rohwerte (fuer die Uebernahmen E-37, E-38) nur lesend aus der Datenbank.
                $lesen = null;
                try {
                    $lesen = (new DesignSpeicher(dw_verbindung()))->ladeMarkierungen(DW_VEREIN_ID);
                } catch (Throwable $e) {
                    error_log('VC Admin Setup Vorschau: Lesefehler (Details nicht protokolliert).');
                }
                if ($lesen === null) {
                    $meldungen[] = SETUP_MELDUNG_VORSCHAU_LESEN;
                } else {
                    $pruefung = setup_farben_pruefen($eingabe, dw_lesen_vorlage() ?? '', $lesen['markierungen'], $lesen['roh']);
                    if ($pruefung['fehler'] !== []) {
                        $meldungen = array_merge($meldungen, $pruefung['fehler']);
                    } else {
                        foreach ($pruefung['warnungen'] as $text) {
                            $meldungen[] = SETUP_MELDUNG_KONTRAST . $text;
                        }
                        $vdName = kern_vereinsdaten_lesen_status(['name']);
                        $vorschau = setup_vorschau_html($pruefung['werte'], $vdName['name'] ?? null);
                    }
                }
            }
        }
    }
    $inhalt = $formular
        ? setup_farben_html($werte, $stand, $token, $meldungen, $vorschau)
        : setup_meldungen_html($meldungen);
} elseif ($schritt === 'startseite') {
    // Nur Anzeige: Link und Vorschau mit dem gespeicherten Stand. Kein Formular, kein Schreiben.
    $dw = dw_lesen();
    $vdName = kern_vereinsdaten_lesen_status(['name']);
    if ($dw === null) {
        $meldungen[] = SETUP_MELDUNG_DESIGN_LESEN;
    }
    if ($vdName === null) {
        $meldungen[] = SETUP_MELDUNG_LESEN;
    }
    $inhalt = setup_startseite_html($dw, $vdName['name'] ?? null, $meldungen);
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Einrichtung</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<p><a href="index.php">Zurück zum Adminbereich</a></p>
<h1>Einrichtung des Vereins</h1>
<?= setup_navigation_html($schritt) ?>
<?= $inhalt ?>
</body>
</html>
