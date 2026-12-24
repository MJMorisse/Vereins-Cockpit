<?php
declare(strict_types=1);

// Tests fuer die Rollen im Adminbereich (M2-06, Koordinator-Entscheidung 24.12.2026).
// Ausfuehrung: php tests/rollen_test.php
// Keine Datenbank, keine Sitzung. Prueft die reinen Regeln sowie Migration 0015 und die Rechte-Datei als Text.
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

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
