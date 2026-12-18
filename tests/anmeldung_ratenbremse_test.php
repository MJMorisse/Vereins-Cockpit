<?php
declare(strict_types=1);

// Tests fuer die Ratenbremse der Anmeldung (web/admin/anmeldung_lib.php, vc_admin_sperre_aus_verlauf).
// Ausfuehrung: php tests/anmeldung_ratenbremse_test.php
// Keine Datenbank, keine echte Wartezeit. Zeitpunkte sind injiziert (Unix-Sekunden ab einem frei gewaehlten Startwert).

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

/** @return array{erfolgreich:bool,zeit:int} */
function rb_fehl(int $zeit): array
{
    return ['erfolgreich' => false, 'zeit' => $zeit];
}

/** @return array{erfolgreich:bool,zeit:int} */
function rb_erfolg(int $zeit): array
{
    return ['erfolgreich' => true, 'zeit' => $zeit];
}

/**
 * @param list<int> $zeiten
 * @return list<array{erfolgreich:bool,zeit:int}>
 */
function rb_fehlversuche(array $zeiten): array
{
    return array_map(static fn (int $z): array => rb_fehl($z), $zeiten);
}

/**
 * Liefert die Fehlermeldung, wenn die Auswertung eine PDOException wirft, sonst null.
 *
 * @param list<array<string,mixed>> $zeilen
 */
function rb_zeitfehler(array $zeilen): ?string
{
    try {
        vc_admin_verlauf_aus_zeilen($zeilen);
        return null;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

$start = 1_000_000; // frei gewaehlter Testzeitpunkt
$fuenf = [$start, $start + 60, $start + 120, $start + 180, $start + 240]; // fuenfter Fehlversuch bei $start + 240
$sperreEnde = $start + 240 + VC_ADMIN_SPERRE_SEKUNDEN;

// 1. Fuenf Fehlversuche im Fenster sperren
pruefe('fuenf Fehlversuche im Fenster sperren', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $start + 300) === true);

// 2. Vier Fehlversuche sperren nicht
pruefe('vier Fehlversuche sperren nicht', vc_admin_sperre_aus_verlauf(rb_fehlversuche(array_slice($fuenf, 0, 4)), $start + 300) === false);
pruefe('keine Fehlversuche sperren nicht', vc_admin_sperre_aus_verlauf([], $start) === false);

// 3. Fuenf Fehlversuche, die sich nicht in 15 Minuten draengen, sperren nicht
$verteilt = [$start, $start + 200, $start + 400, $start + 600, $start + 1000];
pruefe('fuenf Fehlversuche in mehr als 15 Minuten sperren nicht', vc_admin_sperre_aus_verlauf(rb_fehlversuche($verteilt), $start + 1000) === false);

// 4. Erfolg setzt den Zaehler zurueck: Fehlversuche vor dem Erfolg zaehlen danach nicht
$vorErfolg = array_merge(rb_fehlversuche([$start, $start + 60, $start + 120, $start + 180]), [rb_erfolg($start + 200)]);
pruefe('vier Fehlversuche, dann Erfolg: nicht gesperrt',
    vc_admin_sperre_aus_verlauf($vorErfolg, $start + 210) === false);
pruefe('vier Fehlversuche vor Erfolg plus ein Fehlversuch danach: nicht gesperrt',
    vc_admin_sperre_aus_verlauf(array_merge($vorErfolg, [rb_fehl($start + 300)]), $start + 310) === false);
pruefe('vier alte Fehlversuche plus vier neue nach Erfolg: nicht gesperrt',
    vc_admin_sperre_aus_verlauf(array_merge($vorErfolg, rb_fehlversuche([$start + 300, $start + 320, $start + 340, $start + 360])), $start + 370) === false);
$fuenfNachErfolg = array_merge($vorErfolg, rb_fehlversuche([$start + 300, $start + 320, $start + 340, $start + 360, $start + 380]));
pruefe('fuenf Fehlversuche nach Erfolg sperren wieder', vc_admin_sperre_aus_verlauf($fuenfNachErfolg, $start + 390) === true);

// 5. Ein Erfolg hebt eine laufende Sperre nicht auf (Sperrpruefung vor Passwortpruefung)
pruefe('Sperre bleibt bei fuenf Fehlversuchen bis zum Ende bestehen', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $start + 900) === true);

// 6. Das Sperrende haengt am fuenften Fehlversuch und bleibt dort stehen.
// Hinweis: Dass abgewiesene Versuche waehrend der Sperre nicht gespeichert werden, prueft dieser
// Test nicht. Das liegt im Ablauf (web/admin/login.php) und ist nur ueber DB/Testseite pruefbar.
pruefe('Sperre ist bis 1 Sekunde vor dem Sperrende aktiv', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $sperreEnde - 1) === true);
pruefe('Sperre endet genau 900 Sekunden nach dem fuenften Fehlversuch', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $sperreEnde) === false);

// 7. Nach Ablauf von 15 Minuten ab dem fuenften Fehlversuch ist die Sperre beendet
pruefe('Sperre ist 1 Sekunde vor Ablauf noch aktiv', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $sperreEnde - 1) === true);
pruefe('Sperre ist genau nach 15 Minuten beendet', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $sperreEnde) === false);
pruefe('Sperre ist nicht ab dem ersten Fehlversuch gerechnet', vc_admin_sperre_aus_verlauf(rb_fehlversuche($fuenf), $start + 900) === true);
$nachAblauf = array_merge(rb_fehlversuche($fuenf), [rb_fehl($sperreEnde)]);
pruefe('nach Ablauf zaehlt ein neuer Fehlversuch allein nicht', vc_admin_sperre_aus_verlauf($nachAblauf, $sperreEnde) === false);

// 8. Unlesbarer Zeitstempel: Fehlerpfad (PDOException wie bei DB-Fehlern), keine Sperre
$meldungKaputt = rb_zeitfehler([['erfolgreich' => 0, 'zeitpunkt' => 'kaputt-xyz']]);
pruefe('unlesbarer Zeitstempel fuehrt zum Fehlerpfad, nicht zur Sperre', $meldungKaputt !== null);
pruefe('Fehlermeldung enthaelt keinen Zeitstempel-Inhalt', $meldungKaputt !== null && !str_contains($meldungKaputt, 'kaputt-xyz'));
pruefe('leerer Zeitstempel fuehrt zum Fehlerpfad', rb_zeitfehler([['erfolgreich' => 0, 'zeitpunkt' => '']]) !== null);
pruefe('ein unlesbarer Zeitstempel unter gueltigen fuehrt zum Fehlerpfad', rb_zeitfehler([
    ['erfolgreich' => 0, 'zeitpunkt' => '2026-12-15 10:00:00'],
    ['erfolgreich' => 0, 'zeitpunkt' => 'kaputt-xyz'],
]) !== null);
pruefe('gueltige Zeitstempel ergeben keinen Fehler', rb_zeitfehler([['erfolgreich' => 0, 'zeitpunkt' => '2026-12-15 10:00:00']]) === null);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
