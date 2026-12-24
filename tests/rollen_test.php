<?php
declare(strict_types=1);

// Tests fuer die Rollen im Adminbereich (M2-06, Koordinator-Entscheidung 24.12.2026, Korrekturrunde PR #112).
// Ausfuehrung: php tests/rollen_test.php
// Keine Datenbank, keine Sitzung. Prueft die reinen Regeln, die Kern-Schnittstelle (nur Vorhandensein), das Fehlen von SQL
// in web/admin/, Migration 0015 und die Rechte-Datei als Text.
// Testwerte sind Platzhalter.

require_once __DIR__ . '/../web/admin/anmeldung_lib.php';

$fehlgeschlagen = [];
$anzahl = 0;

function pruefe(string $name, bool $bedingung): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = $name;
    }
}

// 1. Startrolle
pruefe('Start: Startrolle ist admin', VC_ADMIN_ROLLE_START === 'admin');
pruefe('Start: bekannt ist nur die Rolle admin', VC_ADMIN_ROLLEN === ['admin']);

// 2. Gueltige und ungueltige Rollen (Rollenwert)
pruefe('Rolle: admin ist gueltig', vc_admin_rolle_gueltig('admin') === true);
pruefe('Rolle: Grossschreibung Admin ist ungueltig', vc_admin_rolle_gueltig('Admin') === false);
pruefe('Rolle: Leerzeichen am Rand ist ungueltig', vc_admin_rolle_gueltig(' admin') === false);
pruefe('Rolle: leerer Text ist ungueltig', vc_admin_rolle_gueltig('') === false);
pruefe('Rolle: null (ohne Rolle) ist ungueltig', vc_admin_rolle_gueltig(null) === false);
pruefe('Rolle: verwaltung ist (noch) ungueltig', vc_admin_rolle_gueltig('verwaltung') === false);
pruefe('Rolle: nur-lesen ist (noch) ungueltig', vc_admin_rolle_gueltig('nur-lesen') === false);
pruefe('Rolle: Zahl ist ungueltig', vc_admin_rolle_gueltig(1) === false);

// 3. Zeile aus kern_admin_benutzer (Anmeldung und Sitzung)
pruefe('Zeile: Rolle admin ist ok', vc_admin_anmeldung_rolle_ok(['rolle' => 'admin']) === true);
pruefe('Zeile: Rolle verwaltung wird abgewiesen', vc_admin_anmeldung_rolle_ok(['rolle' => 'verwaltung']) === false);
pruefe('Zeile: leere Rolle wird abgewiesen', vc_admin_anmeldung_rolle_ok(['rolle' => '']) === false);
pruefe('Zeile: Rolle null wird abgewiesen', vc_admin_anmeldung_rolle_ok(['rolle' => null]) === false);
pruefe('Zeile: ohne Rollenspalte wird abgewiesen', vc_admin_anmeldung_rolle_ok(['aktiv' => 1]) === false);
pruefe('Zeile: keine Zeile (null) wird abgewiesen', vc_admin_anmeldung_rolle_ok(null) === false);

// 4. Migration 0015: bestehende Konten werden Admin, nichts wird entfernt
$migration = file_get_contents(__DIR__ . '/../db/migrations/0015_admin_benutzer_rolle.sql');
pruefe('Migration 0015: Datei lesbar', is_string($migration));
$migration = is_string($migration) ? $migration : '';
pruefe('Migration 0015: fuegt Spalte rolle an kern_admin_benutzer an',
    str_contains($migration, 'ALTER TABLE kern_admin_benutzer ADD COLUMN rolle'));
pruefe('Migration 0015: Standardwert admin fuer bestehende Konten', str_contains($migration, "DEFAULT 'admin'"));
pruefe('Migration 0015: kein DROP', preg_match('/\bDROP\b/i', $migration) === 0);
pruefe('Migration 0015: kein DELETE und kein TRUNCATE', preg_match('/\b(DELETE|TRUNCATE)\b/i', $migration) === 0);

// 5. Rechte-Datei: vorhanden und mit Pruefanweisung fuer den Betreiber
$rechte = file_get_contents(__DIR__ . '/../deploy/rechte/2026-12-24_rollen.sql');
pruefe('Rechte: Datei lesbar', is_string($rechte));
$rechte = is_string($rechte) ? $rechte : '';
pruefe('Rechte: Pruefanweisung SHOW GRANTS enthalten', str_contains($rechte, 'SHOW GRANTS'));
pruefe('Rechte: vc_app-Zeile ist auskommentiert', preg_match('/^\s*GRANT[^\n]*vc_app\./mi', $rechte) === 0);

// 6. Versuchszaehler: gueltiges Passwort mit ungueltiger Rolle ist kein erfolgreicher Versuch (Korrektur PR #112)
pruefe('Versuch: gueltiges Passwort mit Rolle admin zaehlt als Erfolg', vc_admin_versuch_erfolgreich(true, ['rolle' => 'admin']) === true);
pruefe('Versuch: gueltiges Passwort mit Rolle verwaltung zaehlt nicht als Erfolg', vc_admin_versuch_erfolgreich(true, ['rolle' => 'verwaltung']) === false);
pruefe('Versuch: gueltiges Passwort ohne Rollenspalte zaehlt nicht als Erfolg', vc_admin_versuch_erfolgreich(true, ['aktiv' => 1]) === false);
pruefe('Versuch: gueltiges Passwort ohne Zeile zaehlt nicht als Erfolg', vc_admin_versuch_erfolgreich(true, null) === false);
pruefe('Versuch: falsches Passwort zaehlt nicht als Erfolg, auch mit Rolle admin', vc_admin_versuch_erfolgreich(false, ['rolle' => 'admin']) === false);

// 7. Kern-Schnittstelle: Rolle und Anmeldedaten werden im Kern gelesen, nicht in web/admin/
$kernKonto = file_get_contents(__DIR__ . '/../web/kern/konto_aktiv.php');
pruefe('Kern: Datei konto_aktiv.php lesbar', is_string($kernKonto));
$kernKonto = is_string($kernKonto) ? $kernKonto : '';
pruefe('Kern: kern_admin_konto_status() vorhanden', str_contains($kernKonto, 'function kern_admin_konto_status('));
pruefe('Kern: kern_admin_anmeldekonto_lesen() vorhanden', str_contains($kernKonto, 'function kern_admin_anmeldekonto_lesen('));
pruefe('Kern: Rollenabfrage liest die Spalte rolle', str_contains($kernKonto, 'SELECT aktiv, rolle FROM kern_admin_benutzer'));

// 8. Kein SQL in web/admin/ (Konzept Abschnitt 5.2): betrifft die Dateien dieses Pull Requests
foreach (['anmeldung_lib.php', 'login.php'] as $datei) {
    $inhalt = file_get_contents(__DIR__ . '/../web/admin/' . $datei);
    $inhalt = is_string($inhalt) ? $inhalt : '';
    pruefe("Kein SQL in web/admin/$datei: keine SQL-Anweisung", preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|TRUNCATE|DROP)\s+/', $inhalt) === 0);
    pruefe("Kein SQL in web/admin/$datei: kein prepare()", !str_contains($inhalt, 'prepare('));
    pruefe("Kein SQL in web/admin/$datei: kein SQL-Zugriff auf kern_admin_benutzer", preg_match('/^(?=.*\b(SELECT|FROM|UPDATE|INSERT|JOIN)\b)(?=.*\bkern_admin_benutzer\b).*$/m', $inhalt) === 0);
}

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
