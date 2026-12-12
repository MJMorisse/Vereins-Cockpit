<?php
declare(strict_types=1);

/**
 * Designwerte pro Verein (Konzept, Abschnitt 6).
 *
 * Es werden nur feste Schlüssel mit validierten Werten akzeptiert.
 * Freiform-HTML oder -CSS durch Vereine ist nicht vorgesehen (Konzept, Abschnitt 6.3).
 *
 * Offen (siehe Pull Request): Farbkontrast-Prüfung, Logo-Datei (Medienbibliothek).
 */
final class DesignWerte
{
    /** Erlaubte Schlüssel mit Standardwert. */
    public const STANDARD = [
        'farbe_primaer' => '#1f4e79',
        'farbe_sekundaer' => '#6b7785',
        'farbe_akzent' => '#e0a100',
        'farbe_text' => '#1a1a1a',
        'farbe_hintergrund' => '#ffffff',
        'schrift_ueberschrift' => 'systemsans',
        'schrift_fliesstext' => 'systemsans',
        'logo_position' => 'links',
        'abstand' => 'normal',
    ];

    /** Schriftauswahl: Schlüssel => CSS-Schriftstapel. Keine Webfonts, keine externen Quellen. */
    public const SCHRIFTEN = [
        'systemsans' => 'system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
        'serif' => 'Georgia, "Times New Roman", serif',
        'arial' => 'Arial, Helvetica, sans-serif',
    ];

    /** Logo-Ausrichtung im Kopfbereich: Schlüssel => CSS-Wert. */
    public const LOGO_POSITIONEN = [
        'links' => 'flex-start',
        'mitte' => 'center',
        'rechts' => 'flex-end',
    ];

    /** Abstandsstufen: Schlüssel => CSS-Wert. */
    public const ABSTAENDE = [
        'kompakt' => '0.5rem',
        'normal' => '1rem',
        'grosszuegig' => '1.5rem',
    ];

    private const FARBSCHLUESSEL = [
        'farbe_primaer',
        'farbe_sekundaer',
        'farbe_akzent',
        'farbe_text',
        'farbe_hintergrund',
    ];

    /**
     * Prüft Eingaben. Unbekannte Schlüssel, Nicht-Text-Werte und Werte außerhalb der
     * Whitelists werden abgelehnt. Gibt die bereinigten Werte und die Fehler je Schlüssel zurück.
     *
     * @param array<array-key, mixed> $eingabe
     * @return array{werte: array<string, string>, fehler: array<string, string>}
     */
    public static function pruefe(array $eingabe): array
    {
        $werte = [];
        $fehler = [];

        foreach ($eingabe as $schluessel => $wert) {
            $name = (string) $schluessel;

            if (!array_key_exists($name, self::STANDARD)) {
                $fehler[$name] = 'Unbekannter Schlüssel.';
                continue;
            }
            if (!is_string($wert)) {
                $fehler[$name] = 'Wert muss Text sein.';
                continue;
            }

            if (in_array($name, self::FARBSCHLUESSEL, true)) {
                if (preg_match('/^#[0-9a-fA-F]{6}$/', $wert) === 1) {
                    $werte[$name] = strtolower($wert);
                } else {
                    $fehler[$name] = 'Farbe muss im Format #RRGGBB angegeben werden.';
                }
                continue;
            }

            $zulaessig = match ($name) {
                'schrift_ueberschrift', 'schrift_fliesstext' => array_key_exists($wert, self::SCHRIFTEN),
                'logo_position' => array_key_exists($wert, self::LOGO_POSITIONEN),
                'abstand' => array_key_exists($wert, self::ABSTAENDE),
                default => false,
            };

            if ($zulaessig) {
                $werte[$name] = $wert;
            } else {
                $fehler[$name] = 'Wert ist nicht zulässig.';
            }
        }

        return ['werte' => $werte, 'fehler' => $fehler];
    }

    /**
     * Ergänzt fehlende Schlüssel um die Standardwerte.
     *
     * @param array<string, string> $werte bereits validierte Werte
     * @return array<string, string>
     */
    public static function vervollstaendigen(array $werte): array
    {
        return array_merge(self::STANDARD, $werte);
    }
}
