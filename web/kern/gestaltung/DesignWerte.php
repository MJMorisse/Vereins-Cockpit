<?php
declare(strict_types=1);

/**
 * Designwerte pro Verein (Konzept, Abschnitt 6).
 *
 * Es werden nur feste Schlüssel mit validierten Werten akzeptiert.
 * Freiform-HTML oder -CSS durch Vereine ist nicht vorgesehen (Konzept, Abschnitt 6.3).
 *
 * Farbkontrast: Zu geringer Kontrast ist kein Fehler. Der Wert wird gespeichert,
 * die Prüfung liefert zusätzlich Warnungen (Schlüssel 'warnungen' in pruefe()).
 *
 * Offen: Logo-Datei (Medienbibliothek).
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

    /** Mindestkontrast für Fliesstext nach WCAG 2.1 AA (Konzept, Abschnitt 6.1). */
    public const KONTRAST_SCHWELLE = 4.5;

    /** Zu prüfende Textfarben-Paare: [Textfarbe, Hintergrundfarbe]. */
    private const KONTRAST_PAARE = [
        ['farbe_text', 'farbe_hintergrund'],
        ['farbe_text', 'farbe_primaer'],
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
     * Zusätzlich liefert 'warnungen' je Farbpaar (Schlüssel "text/hintergrund"), wenn der
     * Kontrast unter KONTRAST_SCHWELLE liegt. Warnungen sind keine Fehler: Der Wert bleibt gültig.
     * Die Kontrastprüfung läuft auf den um Standardwerte ergänzten Farben.
     *
     * @param array<array-key, mixed> $eingabe
     * @return array{werte: array<string, string>, fehler: array<string, string>, warnungen: array<string, string>}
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

        return [
            'werte' => $werte,
            'fehler' => $fehler,
            'warnungen' => self::kontrastWarnungen(self::vervollstaendigen($werte)),
        ];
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

    /**
     * Relative Leuchtdichte einer Farbe nach WCAG 2.1 (0.0 = Schwarz, 1.0 = Weiß).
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
     * Kontrastverhältnis nach WCAG 2.1, Wert zwischen 1.0 und 21.0. Reihenfolge der Farben egal.
     *
     * @param string $vordergrund Farbe im Format #RRGGBB
     * @param string $hintergrund Farbe im Format #RRGGBB
     */
    public static function kontrastverhaeltnis(string $vordergrund, string $hintergrund): float
    {
        $l1 = self::relativeLuminanz($vordergrund);
        $l2 = self::relativeLuminanz($hintergrund);

        $hell = max($l1, $l2);
        $dunkel = min($l1, $l2);

        return ($hell + 0.05) / ($dunkel + 0.05);
    }

    /**
     * @param array<string, string> $werte vollständige Werte
     * @return array<string, string> Warnung je Paar, nur bei Unterschreitung der Schwelle
     */
    private static function kontrastWarnungen(array $werte): array
    {
        $warnungen = [];

        foreach (self::KONTRAST_PAARE as [$text, $hintergrund]) {
            $verhaeltnis = self::kontrastverhaeltnis($werte[$text], $werte[$hintergrund]);
            if ($verhaeltnis < self::KONTRAST_SCHWELLE) {
                $warnungen[$text . '/' . $hintergrund] = sprintf(
                    'Kontrast %s:1 liegt unter %s:1 (WCAG AA, Fliesstext).',
                    number_format($verhaeltnis, 2, ',', ''),
                    number_format(self::KONTRAST_SCHWELLE, 1, ',', '')
                );
            }
        }

        return $warnungen;
    }
}
