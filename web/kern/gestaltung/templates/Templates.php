<?php
declare(strict_types=1);

require_once __DIR__ . '/../DesignWerte.php';

/**
 * Templates fuer die Gestaltung (M4-10, Konzept Abschnitt 6; Entscheidungen E-30, E-33, E-34).
 *
 * Rueckfall ist die heutige Darstellung (DesignWerte::STANDARD), wenn kein design gesetzt ist.
 * Ein Template ist ein Satz Startwerte. Gespeichert werden nur Abweichungen (Overrides):
 * Werte, die vom Startwert des Templates abweichen.
 *
 * Reine Funktionen: keine Datenbank, keine Ausgabe.
 * Offen: Layout-Bausteine fuer Sport und Schlicht, Radien je Template.
 */
final class Templates
{
    /** Waehlbare Templates (E-30), Reihenfolge wie in E-30. */
    public const AUSWAHL = ['sport', 'vereinsseite', 'schlicht'];

    /**
     * Startwerte je Template. Alle Schluessel aus DesignWerte::STANDARD.
     *
     * Sport (Entscheidung des Projektinhabers, 27.12.2026, Punkt 3): Knopf = Hauptfarbe mit weissem Text,
     * Link = Hauptfarbe auf Hintergrund, Akzent fuer Rahmen und Hinweise. Die Werte bestehen in der
     * Standardansicht die Kontrastpruefung (WCAG 2.1 AA, 4,5:1) ohne Warnung.
     *
     * Vereinsseite (M4-10, 2a): Startwerte wie Sport (Arial, Farben wie Sport). Layout im Template-Markup (templates/vereinsseite.php).
     *
     * Schlicht (E-30): Standardwerte mit Serif-Ueberschriften.
     */
    private const STARTWERTE = [
        'sport' => [
            'farbe_primaer' => '#1576d6',
            'farbe_sekundaer' => '#4d5a66',
            'farbe_akzent' => '#ffb000',
            'farbe_text' => '#000000',
            'farbe_hintergrund' => '#ffffff',
            'schrift_ueberschrift' => 'arial',
            'schrift_fliesstext' => 'arial',
            'logo_position' => 'links',
            'abstand' => 'normal',
        ],
        'vereinsseite' => [
            'farbe_primaer' => '#1576d6',
            'farbe_sekundaer' => '#4d5a66',
            'farbe_akzent' => '#ffb000',
            'farbe_text' => '#000000',
            'farbe_hintergrund' => '#ffffff',
            'schrift_ueberschrift' => 'arial',
            'schrift_fliesstext' => 'arial',
            'logo_position' => 'links',
            'abstand' => 'normal',
        ],
        'schlicht' => [
            'farbe_primaer' => '#1f4e79',
            'farbe_sekundaer' => '#6b7785',
            'farbe_akzent' => '#e0a100',
            'farbe_text' => '#1a1a1a',
            'farbe_hintergrund' => '#ffffff',
            'schrift_ueberschrift' => 'serif',
            'schrift_fliesstext' => 'arial',
            'logo_position' => 'links',
            'abstand' => 'normal',
        ],
    ];

    /**
     * Startwerte eines Templates. Ohne Template (null) gilt die heutige Darstellung.
     *
     * @return array<string, string>
     * @throws InvalidArgumentException bei unbekanntem Template
     */
    public static function startwerte(?string $design): array
    {
        if ($design === null) {
            return DesignWerte::STANDARD;
        }
        if (!in_array($design, self::AUSWAHL, true)) {
            throw new InvalidArgumentException('Unbekanntes Template.');
        }

        return self::STARTWERTE[$design];
    }

    /**
     * Abweichungen vom Startwert des Templates (Overrides). Werte, die dem Startwert entsprechen,
     * bleiben weg. Der Vergleich ist case-insensitiv (Hex-Werte werden kleingeschrieben verglichen und
     * kleingeschrieben gespeichert). Die Eingabe muss vorher mit DesignWerte::pruefe() geprueft sein.
     *
     * @param array<string, string> $werte
     * @return array<string, string>
     * @throws InvalidArgumentException bei unbekanntem Schluessel
     */
    public static function overrides(?string $design, array $werte): array
    {
        $basis = self::startwerte($design);
        $ergebnis = [];
        foreach ($werte as $schluessel => $wert) {
            if (!array_key_exists($schluessel, $basis)) {
                throw new InvalidArgumentException('Unbekannter Schlüssel.');
            }
            $klein = strtolower($wert);
            if ($klein !== strtolower($basis[$schluessel])) {
                $ergebnis[$schluessel] = $klein;
            }
        }

        return $ergebnis;
    }

    /**
     * Vollstaendige Werte: Startwert des Templates, ueberschrieben durch die Overrides.
     *
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    public static function vollstaendig(?string $design, array $overrides): array
    {
        return array_merge(self::startwerte($design), $overrides);
    }
}
