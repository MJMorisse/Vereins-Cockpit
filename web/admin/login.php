<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';

vc_admin_sitzung_starten();
if (vc_admin_angemeldet() !== null) {
    vc_admin_weiterleiten('index.php');
}

$meldung = '';
$benutzerEingabe = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfOk = vc_admin_csrf_pruefen(
        vc_admin_post_text('csrf_token', 200),
        isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null
    );
    $benutzerRoh = vc_admin_post_text('benutzername', 256);
    $passwort = vc_admin_post_text('passwort', VC_ADMIN_PASSWORT_EINGABE_MAX_BYTES);
    $benutzerEingabe = $benutzerRoh !== null ? trim($benutzerRoh) : '';

    if (!$csrfOk) {
        $meldung = VC_ADMIN_MELDUNG_CSRF;
    } else {
        $name = kern_admin_benutzername_normalisieren($benutzerEingabe);
        // Nur ein gueltiger Name wird als Schluessel in der Versuchstabelle gespeichert.
        $gueltigerName = $name !== ''
            && strlen($name) <= VC_ADMIN_BENUTZERNAME_MAX_BYTES
            && kern_admin_benutzername_pruefen($name) === [];

        if (!$gueltigerName) {
            $meldung = VC_ADMIN_MELDUNG_FALSCH;
        } else {
            $jetzt = time();
            $konfig = vc_admin_db_konfig();
            if ($konfig === null) {
                $meldung = VC_ADMIN_MELDUNG_NICHT_VERFUEGBAR;
            } else {
                $dbFehler = false;
                try {
                    $pdo = vc_admin_db_verbinden($konfig);
                    if (vc_admin_sperre_pruefen($pdo, $name, $jetzt)) {
                        // Abweisung ohne Eintrag: Versuche waehrend der Sperre aendern die Sperre nicht.
                        $meldung = VC_ADMIN_MELDUNG_GESPERRT;
                    } else {
                        $stmt = $pdo->prepare(
                            'SELECT id, benutzername, passwort_hash, aktiv, rolle FROM kern_admin_benutzer WHERE benutzername = ? LIMIT 1'
                        );
                        $stmt->execute([$name]);
                        $zeile = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

                        $erlaubt = vc_admin_anmeldung_erlaubt($zeile, $passwort ?? '');
                        // Versuch wird vor der Entscheidung eingetragen, auch bei unbekanntem Namen.
                        vc_admin_versuch_eintragen($pdo, $name, $erlaubt, $jetzt);

                        if ($erlaubt) {
                            if (!vc_admin_anmeldung_rolle_ok($zeile)) {
                                // M2-06 (Koordinator-Entscheidung 24.12.2026): gueltiges Passwort, Rolle ungueltig. 403 ohne Inhalt, keine Sitzung.
                                http_response_code(403);
                                exit;
                            }
                            session_regenerate_id(true);
                            $_SESSION['admin_benutzername'] = $name;
                            unset($_SESSION['csrf_token']);
                            vc_admin_weiterleiten('index.php');
                        }
                        $meldung = VC_ADMIN_MELDUNG_FALSCH;
                    }
                } catch (PDOException $e) {
                    $dbFehler = true;
                    // Protokoll nur im PHP-Fehlerprotokoll: Code und bereinigte Meldung, ohne Zugangsdaten und Benutzername.
                    error_log(vc_admin_protokoll_db(
                        (string) $e->getCode(),
                        $e->getMessage(),
                        [$name, $benutzerEingabe, $konfig['user'], $konfig['pass'], $passwort ?? '']
                    ));
                }

                if ($dbFehler) {
                    $meldung = VC_ADMIN_MELDUNG_NICHT_VERFUEGBAR;
                }
            }
        }
    }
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
<title>Anmeldung - Adminbereich</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 2rem 1rem; background: #ffffff; color: #1a1a1a; }
main { max-width: 360px; margin: 0 auto; }
h1 { font-size: 1.5rem; color: #1f4e79; }
label { display: block; margin-top: 1rem; font-weight: bold; }
input[type=text], input[type=password] { width: 100%; padding: 0.5rem; font-size: 1rem; box-sizing: border-box; border: 1px solid #6b6b6b; }
button { margin-top: 1.25rem; padding: 0.6rem 1.2rem; font-size: 1rem; background: #1f4e79; color: #ffffff; border: 0; cursor: pointer; }
.fehler { margin-top: 1rem; padding: 0.75rem; border: 2px solid #8a1c1c; background: #fbeaea; color: #1a1a1a; }
</style>
</head>
<body>
<main>
<h1>Anmeldung</h1>
<?php if ($meldung !== ''): ?>
<p class="fehler" role="alert"><?= htmlspecialchars($meldung, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<form method="post" action="login.php" autocomplete="on">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <label for="benutzername">Benutzername</label>
  <input type="text" id="benutzername" name="benutzername" maxlength="256" required autocomplete="username" value="<?= htmlspecialchars($benutzerEingabe, ENT_QUOTES, 'UTF-8') ?>">
  <label for="passwort">Passwort</label>
  <input type="password" id="passwort" name="passwort" maxlength="1024" required autocomplete="current-password">
  <button type="submit">Anmelden</button>
</form>
</main>
</body>
</html>
