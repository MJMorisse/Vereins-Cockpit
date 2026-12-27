<?php
declare(strict_types=1);

/*
 * Bestaetigung vor dem Speichern der Designwerte (M4-10, Korrektur 2, Punkt 3).
 * Ohne Datenbank und ohne HTTP-Zugriff, damit testbar (tests/designwerte_bestaetigung_test.php).
 * Die Adminseite web/admin/designwerte.php ruft die Funktionen auf; der Schreibvorgang wird uebergeben.
 */
require_once __DIR__ . '/DesignWerte.php';

const DW_BESTAETIGUNG_MELDUNG = "Bitte zuerst pr\u{fc}fen und die \u{c4}nderung best\u{e4}tigen. Es wurde nichts gespeichert.";

/**
 * Oeffentliche Seiten, die eine Designaenderung betrifft (Anzeige vor dem Speichern).
 *
 * @return list<string>
 */
function dw_betroffene_seiten(): array
{
    return DesignWerte::OEFFENTLICHE_SEITEN;
}

/**
 * Speichert nur nach Bestaetigung (bestaetigt = true) und nur mit zulaessiger Vorlage.
 * Ohne Bestaetigung oder bei ungueltiger Vorlage wird $schreiben nicht aufgerufen.
 *
 * @param array<string, string> $eingabe Eingabewerte inklusive Feld design
 * @param array<string, string> $gesehen Werte beim Oeffnen des Formulars
 * @param callable(array<string, string>, array<string, string>, string): array<string, mixed> $schreiben
 * @return array<string, mixed>
 */
function dw_bestaetigt_speichern(array $eingabe, array $gesehen, string $benutzer, bool $bestaetigt, callable $schreiben): array
{
    if (!$bestaetigt) {
        return ['ok' => false, 'konflikt' => false, 'fehler' => [DW_BESTAETIGUNG_MELDUNG], 'geaendert' => []];
    }
    $design = $eingabe[DesignWerte::DESIGN_SCHLUESSEL] ?? null;
    if (!is_string($design) || DesignWerte::pruefeDesign($design) !== null) {
        return ['ok' => false, 'konflikt' => false, 'fehler' => ['Vorlage: Wert ist nicht zulässig.'], 'geaendert' => []];
    }
    return $schreiben($eingabe, $gesehen, $benutzer);
}
