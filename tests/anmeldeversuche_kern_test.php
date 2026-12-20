<?php
declare(strict_types=1);

// Tests fuer die Kern-Schnittstelle Anmeldeversuche (web/kern/anmeldeversuche.php).
// Ausfuehrung: php tests/anmeldeversuche_kern_test.php
// Keine Datenbank: der Speicher ist eine Attrappe (In-Memory). Zeiten sind injiziert, Zeitzone fest auf UTC.

date_default_timezone_set('UTC');

require_once __DIR__ . '/../web/kern/anmeldeversuche.php';

/** Attrappe des Speichers: haelt die Zeilen im Speicher und zaehlt die Aufrufe. */
final class KernTestSpeicher implements KernAnmeldeversucheSpeicher
{
    /** @var list<array<string,mixed>> aelteste zuerst */
    public array $zeilen = [];
    public int $leseaufrufe = 0;
    public int $schreibaufrufe = 0;
    /** @var list<int> Anzahl angefragter Zeilen je Leseaufruf */
    public array $angefragt = [];

    public function letzte(string $benutzername, int $anzahl): array
    {
        $this->leseaufrufe++;
        $this->angefragt[] = $anzahl;
        $treffer = array_values(array_filter(
            $this->zeilen,
            static fn (array $z): bool => $z['benutzername'] === $benutzername
        ));
        return array_slice(array_reverse($treffer), 0, $anzahl);
    }

    public function eintragen(string $benutzername, bool $erfolgreich, int $jetzt): void
    {
        $this->schreibaufrufe++;
        $this->zeilen[] = [
            'benutzername' => $benutzername,
            'erfolgreich' => $erfolgreich ? 1 : 0,
            'zeitpunkt' => date('Y-m-d H:i:s', $jetzt),
        ];
    }
}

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

const KT_NAME = 'alice.test';
$start = 1_000_000;

// 1. Fehlversuch zaehlen: eintragen schreibt genau eine Zeile mit erfolgreich = 0
$s = new KernTestSpeicher();
kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start);
pruefe('Fehlversuch wird eingetragen', $s->schreibaufrufe === 1 && count($s->zeilen) === 1);
pruefe('Fehlversuch hat erfolgreich = 0', ($s->zeilen[0]['erfolgreich'] ?? null) === 0);

// 2. Sperre ausloesen: fuenf Fehlversuche in 4 Minuten sperren, vier sperren nicht
$s = new KernTestSpeicher();
for ($i = 0; $i < 4; $i++) {
    kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + $i * 60);
}
pruefe('vier Fehlversuche sperren nicht', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 240) === false);
kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + 240);
pruefe('fuenf Fehlversuche in 15 Minuten sperren', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 240) === true);
pruefe('Abfrage fordert genau 5 Zeilen an', $s->angefragt !== [] && end($s->angefragt) === 5);

// 3. Sperre dauert genau 15 Minuten ab dem fuenften Fehlversuch
$ausloeser = $start + 240;
pruefe('Sperre 1 Sekunde vor Ende aktiv', kern_anmeldeversuche_pruefen($s, KT_NAME, $ausloeser + 899) === true);
pruefe('Sperre genau nach 900 Sekunden beendet', kern_anmeldeversuche_pruefen($s, KT_NAME, $ausloeser + 900) === false);

// 4. Versuch waehrend der Sperre zaehlt nicht: Pruefen schreibt nichts, Sperre bleibt unveraendert
$s = new KernTestSpeicher();
for ($i = 0; $i < 5; $i++) {
    kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + $i * 60);
}
$zeilenVorher = count($s->zeilen);
$schreibVorher = $s->schreibaufrufe;
pruefe('waehrend der Sperre gesperrt', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 300) === true);
pruefe('Pruefen waehrend der Sperre schreibt nicht', $s->schreibaufrufe === $schreibVorher && count($s->zeilen) === $zeilenVorher);
pruefe('wiederholtes Pruefen verlaengert die Sperre nicht', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 4 * 60 + 900) === false);

// 5. Erfolg setzt den Zaehler zurueck
$s = new KernTestSpeicher();
for ($i = 0; $i < 4; $i++) {
    kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + $i * 60);
}
kern_anmeldeversuche_eintragen($s, KT_NAME, true, $start + 240);
pruefe('Erfolg nach vier Fehlversuchen: nicht gesperrt', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 250) === false);
for ($i = 0; $i < 4; $i++) {
    kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + 300 + $i * 60);
}
pruefe('vier Fehlversuche nach Erfolg: nicht gesperrt', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 540) === false);
kern_anmeldeversuche_eintragen($s, KT_NAME, false, $start + 540);
pruefe('fuenf Fehlversuche nach Erfolg: gesperrt', kern_anmeldeversuche_pruefen($s, KT_NAME, $start + 540) === true);

// 6. Sperre pro Benutzername: anderer Name bleibt frei
pruefe('anderer Benutzername ist nicht gesperrt', kern_anmeldeversuche_pruefen($s, 'bob.test', $start + 540) === false);

// 7. Unlesbarer Zeitstempel: PDOException, keine Sperre, keine Meldung mit Inhalt
$s = new KernTestSpeicher();
$s->zeilen = [['benutzername' => KT_NAME, 'erfolgreich' => 0, 'zeitpunkt' => 'kaputt-xyz']];
$fehler = null;
try {
    $ergebnis = kern_anmeldeversuche_pruefen($s, KT_NAME, $start);
} catch (PDOException $e) {
    $fehler = $e->getMessage();
    $ergebnis = null;
}
pruefe('unlesbarer Zeitstempel wirft PDOException', $fehler !== null);
pruefe('unlesbarer Zeitstempel ergibt keine Sperre', $ergebnis === null);
pruefe('Fehlermeldung enthaelt nicht den Zeitstempel', $fehler !== null && !str_contains($fehler, 'kaputt-xyz'));
pruefe('Fehlerfall schreibt nichts', $s->schreibaufrufe === 0);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
