<?php
declare(strict_types=1);

require_once __DIR__ . '/anmeldung_lib.php';
require_once __DIR__ . '/dashboard_lib.php';
require_once __DIR__ . '/../kern/module.php';

$benutzer = vc_admin_angemeldet();
if ($benutzer === null) {
    vc_admin_weiterleiten('login.php');
}
// M2-07, M4-02 (E-26): Die ganze Seite ist nur mit Recht modul_schalten (Rolle admin) erreichbar. Ohne Recht: 403 ohne Inhalt,
// fuer GET und POST, vor jeder Verarbeitung (Konzept Abschnitt 9, Eintrag "Rechteverhalten im Adminbereich", M2-07, 24.12.2026).
if (!kern_recht_aktion_erlaubt('modul_schalten', vc_admin_rolle_aktuell())) {
    http_response_code(403);
    exit;
}
$token = vc_admin_csrf_token();
$daten = vc_dashboard_daten();

// Meldungen beider Modulformulare. Vor dem Sperr-Block angelegt, damit Erfolg, Fehler und Stand-Meldung angezeigt werden (M4-02, Korrektur).
$modulMeldungen = [];
// Sperr-Hinweis je Modul (M4-02, E-26): nur CSRF-Pruefung und Aufruf der Kern-Funktion. Kein SQL in dieser Datei.
// vc_admin_post_text liefert null bei fehlendem oder zu langem Feld (Grenze 1024 Bytes); dann wird nichts geschrieben.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && vc_admin_post_text('aktion', 40) === 'modul_sperrhinweis') {
    $csrfOk = vc_admin_csrf_pruefen(
        vc_admin_post_text('csrf_token', 200),
        isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null
    );
    if (!$csrfOk) {
        $modulMeldungen[] = ['ok' => false, 'text' => VC_ADMIN_MELDUNG_CSRF];
    } else {
        $kennung = vc_admin_post_text('modul', 40) ?? '';
        $text = vc_admin_post_text('sperrhinweis', 1024);
        $gesehen = vc_admin_post_text('gesehen_sperrhinweis', 1024);
        if ($text === null || $gesehen === null) {
            $modulMeldungen[] = ['ok' => false, 'text' => 'Der Sperr-Hinweis wurde nicht gespeichert: Die Eingabe fehlt oder ist zu lang (höchstens 255 Zeichen).'];
        } else {
            $ergebnis = vc_modul_sperrhinweis_setzen($kennung, $text, $gesehen, (string) $benutzer);
            $modulMeldungen[] = $ergebnis['ok']
                ? ['ok' => true, 'text' => $ergebnis['meldung']]
                : ['ok' => false, 'text' => implode(' ', $ergebnis['fehler'])];
        }
    }
}
// Freischaltung je Modul: nur CSRF-Pruefung und Aufruf der Kern-Funktion. Kein SQL in dieser Datei.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && vc_admin_post_text('aktion', 40) === 'modul_freischaltung') {
    $csrfOk = vc_admin_csrf_pruefen(
        vc_admin_post_text('csrf_token', 200),
        isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null
    );
    if (!$csrfOk) {
        $modulMeldungen[] = ['ok' => false, 'text' => VC_ADMIN_MELDUNG_CSRF];
    } else {
        $kennung = vc_admin_post_text('modul', 40) ?? '';
        $aktiv = vc_admin_post_text('aktiv', 1) === '1';
        $erwartet = vc_admin_post_text('erwartet', 1) === '1';
        $ergebnis = vc_modul_freischaltung_setzen($kennung, $aktiv, (string) $benutzer, $erwartet);
        $modulMeldungen[] = $ergebnis['ok']
            ? ['ok' => true, 'text' => $ergebnis['meldung']]
            : ['ok' => false, 'text' => implode(' ', $ergebnis['fehler'])];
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
<title>Übersicht - Adminbereich</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 1rem; background: #ffffff; color: #1a1a1a; line-height: 1.4; }
main { max-width: 720px; margin: 0 auto; }
h1 { font-size: 1.4rem; color: #1f4e79; margin: 0.5rem 0; }
h2 { font-size: 1.15rem; color: #1f4e79; margin: 1.5rem 0 0.5rem; }
ul.liste { list-style: none; padding: 0; margin: 0; }
ul.liste li { border-bottom: 1px solid #c8c8c8; padding: 0.6rem 0; overflow-wrap: anywhere; }
.kennzahlen { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }
@media (min-width: 480px) { .kennzahlen { grid-template-columns: repeat(3, 1fr); } }
.kachel { border: 1px solid #6b6b6b; padding: 0.75rem; overflow-wrap: anywhere; }
.kachel strong { display: block; font-size: 1.5rem; }
.platzhalter { border: 1px dashed #6b6b6b; padding: 0.75rem; background: #f4f4f4; margin: 0; }
.erfolg { border: 2px solid #1f4e79; background: #e8f0f8; padding: 0.6rem; }
.hinweis { border: 2px solid #8a1c1c; background: #fbeaea; padding: 0.6rem; }
nav ul { padding-left: 1.2rem; }
a:focus, button:focus { outline: 3px solid #1f4e79; outline-offset: 2px; }
button { padding: 0.6rem 1.2rem; font-size: 1rem; background: #1f4e79; color: #ffffff; border: 0; cursor: pointer; min-height: 44px; }
small { color: #4a4a4a; }
</style>
</head>
<body>
<main>
<h1>Übersicht</h1>
<p>Angemeldet als <?= htmlspecialchars($benutzer, ENT_QUOTES, 'UTF-8') ?></p>

<section aria-labelledby="h-aenderungen">
<h2 id="h-aenderungen">Letzte Änderungen</h2>
<?php if ($daten['lesefehler'] !== []): ?>
<p class="hinweis" role="status">Für diese Bereiche können die Änderungen gerade nicht geladen werden: <?= htmlspecialchars(implode(', ', array_map(static fn (string $k): string => VC_DASHBOARD_BEREICHE_NAMEN[$k] ?? $k, $daten['lesefehler'])), ENT_QUOTES, 'UTF-8') ?>. Bitte später erneut versuchen.</p>
<?php endif; ?>
<?php if ($daten['aenderungen'] === []): ?>
<p>Noch keine Änderungen protokolliert.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($daten['aenderungen'] as $z): ?>
  <li><strong><?= htmlspecialchars($z['bereich'], ENT_QUOTES, 'UTF-8') ?></strong>: <?= htmlspecialchars($z['was'], ENT_QUOTES, 'UTF-8') ?><br>
  <small><?= htmlspecialchars($z['zeitpunkt'], ENT_QUOTES, 'UTF-8') ?>, Benutzer: <?= htmlspecialchars($z['benutzer'], ENT_QUOTES, 'UTF-8') ?></small></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>

<section aria-labelledby="h-bestand">
<h2 id="h-bestand">Bestand</h2>
<div class="kennzahlen">
<?php
$kacheln = [
    'personen' => 'Personen',
    'mannschaften' => 'Mannschaften (aktiv)',
    'trainingszeiten' => 'Trainingszeiten (aktiv)',
];
foreach ($kacheln as $schluessel => $bezeichnung):
    $wert = $daten['anzahl'][$schluessel];
?>
  <div class="kachel">
    <?php if ($wert === null): ?>
    <strong>–</strong><?= htmlspecialchars($bezeichnung, ENT_QUOTES, 'UTF-8') ?><br><small>gerade nicht verfügbar</small>
    <?php else: ?>
    <strong><?= $wert ?></strong><?= htmlspecialchars($bezeichnung, ENT_QUOTES, 'UTF-8') ?><?php if ($wert === 0): ?><br><small>Noch keine Einträge.</small><?php endif; ?>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
</section>

<section aria-labelledby="h-termine">
<h2 id="h-termine">Nächste Termine</h2>
<p class="platzhalter">folgt mit Modul</p>
</section>

<section aria-labelledby="h-aufgaben">
<h2 id="h-aufgaben">Offene Aufgaben</h2>
<p class="platzhalter">folgt mit Modul</p>
</section>

<?php // E-26: Modulliste nur fuer die Rolle admin. Ohne Recht ist die Seite schon oben mit 403 beendet; der Abschnitt bleibt als zweite Sicherung bedingt. ?>
<?php if (kern_recht_aktion_erlaubt('modul_schalten', vc_admin_rolle_aktuell())): ?>
<section aria-labelledby="h-module">
<h2 id="h-module">Module</h2>
<?php foreach ($modulMeldungen as $m): ?>
<p class="<?= $m['ok'] ? 'erfolg' : 'hinweis' ?>" role="<?= $m['ok'] ? 'status' : 'alert' ?>"><?= htmlspecialchars($m['text'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>
<?php
$modulFrei = VC_MODUL_REGISTER === [] ? [] : vc_modul_freischaltungen_lesen();
$modulSperr = VC_MODUL_REGISTER === [] ? [] : vc_modul_sperrhinweise_lesen();
$modulListe = vc_modul_uebersicht(VC_MODUL_REGISTER, $modulFrei ?? [], $modulSperr ?? []);
?>
<?php if ($modulFrei === null): ?>
<p class="hinweis" role="status">Der Freischaltungsstand kann gerade nicht geladen werden. Module werden bis dahin als deaktiviert angezeigt.</p>
<?php endif; ?>
<?php if ($modulSperr === null): ?>
<p class="hinweis" role="status">Die Sperr-Hinweise können gerade nicht geladen werden. Die Eingabefelder sind ausgeblendet.</p>
<?php endif; ?>
<?php if ($modulListe === []): ?>
<p>Noch keine Module registriert.</p>
<?php else: ?>
<ul class="liste">
<?php foreach ($modulListe as $modul):
    $neuAktiv = $modul['aktiv'] ? '0' : '1';
?>
  <li><?= htmlspecialchars($modul['name'], ENT_QUOTES, 'UTF-8') ?>: <?= $modul['aktiv'] ? 'aktiv' : 'deaktiviert' ?>
  <?php if ($modul['sperrhinweis'] !== null): ?><br><small>Sperr-Hinweis: <?= htmlspecialchars($modul['sperrhinweis'], ENT_QUOTES, 'UTF-8') ?></small>
  <?php endif; ?>
  <?php if (kern_recht_aktion_erlaubt('modul_schalten', vc_admin_rolle_aktuell())): ?>
  <form method="post" action="index.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="modul" value="<?= htmlspecialchars($modul['id'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="aktiv" value="<?= $neuAktiv ?>">
    <input type="hidden" name="erwartet" value="<?= $modul['aktiv'] ? '1' : '0' ?>">
    <?php if ($modulSperr !== null): ?>
    <input type="hidden" name="gesehen_sperrhinweis" value="<?= htmlspecialchars($modul['sperrhinweis'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <label for="sperr-<?= htmlspecialchars($modul['id'], ENT_QUOTES, 'UTF-8') ?>"><small>Sperr-Hinweis (optional, höchstens 255 Zeichen; leer = kein Hinweis)</small></label><br>
    <input type="text" id="sperr-<?= htmlspecialchars($modul['id'], ENT_QUOTES, 'UTF-8') ?>" name="sperrhinweis" maxlength="255" value="<?= htmlspecialchars($modul['sperrhinweis'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" name="aktion" value="modul_sperrhinweis">Sperr-Hinweis speichern</button>
    <?php endif; ?>
    <p class="auswirkung" id="auswirkung-<?= htmlspecialchars($modul['id'], ENT_QUOTES, 'UTF-8') ?>"><small><?= htmlspecialchars(vc_modul_auswirkungstext($neuAktiv === '1'), ENT_QUOTES, 'UTF-8') ?></small></p>
    <button type="submit" name="aktion" value="modul_freischaltung" aria-describedby="auswirkung-<?= htmlspecialchars($modul['id'], ENT_QUOTES, 'UTF-8') ?>"><?= $modul['aktiv'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
  </form>
  <?php endif; ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
<?php endif; ?>

<section aria-labelledby="h-bereiche">
<h2 id="h-bereiche">Bereiche</h2>
<nav aria-label="Bereiche">
<ul>
<?php // M2-07: Jeder Menuepunkt nur, wenn die Rolle die Seite sieht (Konzept Abschnitt 5, Punkt 9). ?>
<?php if (kern_recht_seite_erlaubt('stammdaten.php', vc_admin_rolle_aktuell())): ?>
<li><a href="stammdaten.php">Stammdaten pflegen</a> (Name, Kontakt-E-Mail, Kontakt-Telefon)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('logo.php', vc_admin_rolle_aktuell())): ?>
<li><a href="logo.php">Vereinslogo hochladen</a> (PNG, JPG oder WebP, höchstens 2 MB)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('designwerte.php', vc_admin_rolle_aktuell())): ?>
<li><a href="designwerte.php">Designwerte pflegen</a> (Farben, Schriften, Logo-Ausrichtung, Abstand; Auswirkung vor dem Speichern)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('setup.php', vc_admin_rolle_aktuell())): ?>
<li><a href="setup.php">Einrichtung (Setup-Assistent)</a> (Name und Kontakt, Logo, Farben, Startseite ansehen)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('inhalte.php', vc_admin_rolle_aktuell())): ?>
<li><a href="inhalte.php">Inhalte pflegen</a> (Impressum, Datenschutz, Kontakt-Einleitung)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('aktuelles.php', vc_admin_rolle_aktuell())): ?>
<li><a href="aktuelles.php">Aktuelles pflegen</a> (anlegen, ändern, löschen, veröffentlichen)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('personen.php', vc_admin_rolle_aktuell())): ?>
<li><a href="personen.php">Personen pflegen</a> (Name, Kontakt, Mitgliedsstatus)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('mannschaften.php', vc_admin_rolle_aktuell())): ?>
<li><a href="mannschaften.php">Mannschaften pflegen</a> (anlegen, umbenennen, deaktivieren, Personen zuordnen)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('trainingszeiten.php', vc_admin_rolle_aktuell())): ?>
<li><a href="trainingszeiten.php">Trainingszeiten pflegen</a> (anlegen, ändern, archivieren)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('benutzer.php', vc_admin_rolle_aktuell())): ?>
<li><a href="benutzer.php">Benutzer verwalten</a> (Adminkonten anlegen, Passwort setzen, aktivieren, deaktivieren)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('protokoll.php', vc_admin_rolle_aktuell())): ?>
<li><a href="protokoll.php">Letzte Änderungen</a> (Änderungen an Personen und Trainingszeiten, ohne alte und neue Werte)</li>
<?php endif; ?>
<?php if (kern_recht_seite_erlaubt('protokoll.php', vc_admin_rolle_aktuell())): ?>
<li><a href="protokoll.php">Protokoll anzeigen</a> (Änderungen an Personen und Trainingszeiten, ohne alte und neue Werte)</li>
<?php endif; ?>
</ul>
</nav>
</section>

<form method="post" action="logout.php">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <button type="submit">Abmelden</button>
</form>
</main>
</body>
</html>
