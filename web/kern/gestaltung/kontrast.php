<?php
declare(strict_types=1);

/**
 * Kontrastpruefung fuer Farbkombinationen (M3-04, Konzept Abschnitt 6.1).
 *
 * Reine Funktionen: keine Datenbank, keine Ausgabe, keine Abhaengigkeiten.
 * Regel (Entscheidung E-17 in docs/ENTSCHEIDUNGEN.md, offen zur Bestaetigung):
 * WCAG 2.1 AA. Text mindestens 4,5:1, grosser Text mindestens 3:1.
 * Eine Unterschreitung ist eine Warnung, kein Fehler.
 */
final class Kontrast
{
    /** Mindestverhaeltnis fuer Text (WCAG 2.1 AA). */
    public const MINDEST_TEXT = 4.5;

    /** Mindestverhaeltnis fuer grossen Text (WCAG 2.1 AA). */
    public const MINDEST_GROSS = 3.0;

    /**
     * Relative Leuchtdichte nach WCAG 2.1 (0.0 = Schwarz, 1.0 = Weiss).
     *
     * @param string $hex Farbe im Format #RRGGBB
     */
    public static function relativeLuminanz(string $hex): float
    {
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $hex) !== 1) {
            throw new InvalidArgumentException('Farbe muss im Format #RRGGBB angegeben werden.');
        }

        $kanaele = [
            hexdec(substr($hex, 1, 2)) / 255,
            hexdec(substr($hex, 3, 2)) / 255,
            hexdec(substr($hex, 5, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.03928
                ? $c / 12.92
                : (($c + 0.055) / 1.055) ** 2.4,
            $kanaele
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /**
     * Kontrastverhaeltnis nach WCAG 2.1, zwischen 1.0 und 21.0. Reihenfolge der Farben egal.
     *
     * @param string $vordergrund Farbe im Format #RRGGBB
     * @param string $hintergrund Farbe im Format #RRGGBB
     */
    public static function verhaeltnis(string $vordergrund, string $hintergrund): float
    {
        $l1 = self::relativeLuminanz($vordergrund);
        $l2 = self::relativeLuminanz($hintergrund);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /**
     * Bewertet ein Farbpaar gegen das Mindestverhaeltnis der Groesse.
     *
     * @param string $groesse 'text' oder 'gross'
     * @return array{verhaeltnis: float, mindestwert: float, ausreichend: bool}
     */
    public static function bewerte(string $vordergrund, string $hintergrund, string $groesse = 'text'): array
    {
        $mindestwert = match ($groesse) {
            'text' => self::MINDEST_TEXT,
            'gross' => self::MINDEST_GROSS,
            default => throw new InvalidArgumentException('Groesse muss "text" oder "gross" sein.'),
        };
        $verhaeltnis = self::verhaeltnis($vordergrund, $hintergrund);

        return [
            'verhaeltnis' => $verhaeltnis,
            'mindestwert' => $mindestwert,
            'ausreichend' => $verhaeltnis >= $mindestwert,
        ];
    }

    /**
     * Anzeige mit Komma, kaufmaennisch auf zwei Stellen gerundet (2,00905 wird "2,01").
     * Der Vergleich mit dem Mindestwert erfolgt am ungerundeten Wert (bewerte()).
     */
    public static function formatiere(float $verhaeltnis): string
    {
        return number_format($verhaeltnis, 2, ',', '');
    }
}
