<?php
declare(strict_types=1);

require_once __DIR__ . '/kontrast.php';
require_once __DIR__ . '/templates/Templates.php';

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
    /** Erlaubte Schlüssel mit Standardwert (Code-Standard, gilt ohne Vorlage). */
    public const STANDARD = [
        'farbe_primaer' => '#1f4e79',
        'farbe_sekundaer' => '#6b7785',
        'farbe_akzent' => '#e0a100',
        'farbe_text' => '#1a1a1a',
        'farbe_hintergrund' => '#ffffff',
        // Schriften: 'arial' entspricht dem Stapel in web/basis/style.css (E-22, 25.12.2026).
        'schrift_ueberschrift' => 'arial',
        'schrift_fliesstext' => 'arial',
        'logo_position' => 'links',
        'abstand' => 'normal',
    ];

    /** Schriftauswahl: Schlüssel => CSS-Schriftstapel. Keine Webfonts, keine externen Quellen. */
    public const SCHRIFTEN = [
        'serif' => 'Georgia, "Times New Roman", serif',
        'arial' => 'Arial, Helvetica, sans-serif',
    ];

    /**
     * Altwerte fuer Schriften (E-22, 25.12.2026). Nur fuer die Gueltigkeit in pruefe(), nicht fuer Auswahl und Listen.
     * Gespeicherte Altwerte bleiben gueltig; CssVariablen gibt sie als Standard aus.
     */
    private const ALTWERTE_SCHRIFTEN = ['systemsans'];

    /** Schlüssel für die Vorlage (Template). Gespeichert wird er in vc_design_werte wie die anderen Schlüssel. */
    public const DESIGN_SCHLUESSEL = 'design';

    /** Whitelist der Vorlagen (E-30). Leerer Wert = keine Vorlage, heutige Darstellung. */
    public const DESIGNE = ['sport', 'vereinsseite', 'schlicht'];

    /**
     * Prüft den Wert des Feldes design. Gibt null zurück, wenn der Wert zulässig ist, sonst die Fehlermeldung.
     */
    public static function pruefeDesign(string $wert): ?string
    {
        if ($wert === '' || in_array($wert, self::DESIGNE, true)) {
            return null;
        }
        return 'Wert ist nicht zulässig.';
    }

    /** Oeffentliche Seiten, die eine Designaenderung betrifft (Texte wie VC_MENUE in web/basis/vorlage.php). */
    public const OEFFENTLICHE_SEITEN = ['Startseite', 'Aktuelles', 'Kontakt', 'Impressum', 'Datenschutz'];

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
    public const KONTRAST_SCHWELLE = Kontrast::MINDEST_TEXT;

    /**
     * Zu pruefende Farbpaare je Vorlage (M4-10, Korrektur 1; Entscheidung des Projektinhabers vom 27.12.2026, Punkt 1).
     * Eine Warnung gilt nur fuer Paare, die das Template tatsaechlich ausgibt. Warnschluessel => [Vordergrund, Hintergrund].
     * '' = keine Vorlage (heutige Darstellung). Quelle der Paare: CSS-Regeln in templates/sport.php, vereinsseite.php, schlicht.php.
     * Akzentfarbe kommt in keinem Template als Text- oder Knopffarbe vor und ist deshalb nicht enthalten.
     */
    private const PAARE_JE_DESIGN = [
        '' => [
            'farbe_text/farbe_hintergrund' => ['farbe_text', 'farbe_hintergrund'],
            'farbe_text/farbe_primaer' => ['farbe_text', 'farbe_primaer'],
            'knopf/farbe_primaer' => ['farbe_hintergrund', 'farbe_primaer'],
            'farbe_primaer/farbe_hintergrund' => ['farbe_primaer', 'farbe_hintergrund'],
        ],
        // Sport: Fliesstext, Kopf und Knopf (Hintergrund auf Hauptfarbe), Ueberschriften, Fussbereich (Hintergrund auf Textfarbe).
        'sport' => [
            'farbe_text/farbe_hintergrund' => ['farbe_text', 'farbe_hintergrund'],
            'knopf/farbe_primaer' => ['farbe_hintergrund', 'farbe_primaer'],
            'farbe_primaer/farbe_hintergrund' => ['farbe_primaer', 'farbe_hintergrund'],
            'farbe_hintergrund/farbe_text' => ['farbe_hintergrund', 'farbe_text'],
        ],
        // Vereinsseite: Fliesstext, Knopf und Kacheln/Zahlenband (Hintergrund auf Hauptfarbe), Ueberschriften und Name, Sponsorenfeld (Nebenfarbe).
        'vereinsseite' => [
            'farbe_text/farbe_hintergrund' => ['farbe_text', 'farbe_hintergrund'],
            'knopf/farbe_primaer' => ['farbe_hintergrund', 'farbe_primaer'],
            'farbe_primaer/farbe_hintergrund' => ['farbe_primaer', 'farbe_hintergrund'],
            'farbe_sekundaer/farbe_hintergrund' => ['farbe_sekundaer', 'farbe_hintergrund'],
        ],
        // Schlicht: Fliesstext, Ueberschriften und Link im Menue (Hauptfarbe auf Hintergrund), Fussbereich (Nebenfarbe).
        'schlicht' => [
            'farbe_text/farbe_hintergrund' => ['farbe_text', 'farbe_hintergrund'],
            'farbe_primaer/farbe_hintergrund' => ['farbe_primaer', 'farbe_hintergrund'],
            'farbe_sekundaer/farbe_hintergrund' => ['farbe_sekundaer', 'farbe_hintergrund'],
        ],
    ];

    /** Vereinsfarben (E-15, E-37): bis zu drei Felder. Leer = nicht gesetzt. Eingegeben werden nur diese drei Felder. */
    public const VEREINSFARBEN = ['vereinsfarbe_1', 'vereinsfarbe_2', 'vereinsfarbe_3'];

    /**
     * Aus den Vereinsfarben abgeleitet (E-37). Nicht eingegeben, nicht gespeichert, nie als Override.
     * Akzent ist kein Teil davon: farbe_akzent ist ein Override mit abgeleitetem Standard (siehe vervollstaendigen()).
     */
    public const ABGELEITET = ['farbe_primaer', 'farbe_sekundaer'];

    private const FARBSCHLUESSEL = [
        'farbe_primaer',
        'farbe_sekundaer',
        'farbe_akzent',
        'farbe_text',
        'farbe_hintergrund',
        'vereinsfarbe_1',
        'vereinsfarbe_2',
        'vereinsfarbe_3',
    ];

    /**
     * Prüft Eingaben. Unbekannte Schlüssel, Nicht-Text-Werte und Werte außerhalb der
     * Whitelists werden abgelehnt. Gibt die bereinigten Werte und die Fehler je Schlüssel zurück.
     *
     * Zusätzlich liefert 'warnungen' je Farbpaar (Schlüssel "text/hintergrund"), wenn der
     * Kontrast unter KONTRAST_SCHWELLE liegt. Warnungen sind keine Fehler: Der Wert bleibt gültig.
     * Die Kontrastprüfung läuft auf den um Startwerte der Vorlage ergänzten Farben (E-38).
     *
     * @param array<array-key, mixed> $eingabe
     * @param string $design Vorlage ('' = keine Vorlage): bestimmt die geprueften Farbpaare und die Startwerte.
     * @return array{werte: array<string, string>, fehler: array<string, string>, warnungen: array<string, string>}
     */
    public static function pruefe(array $eingabe, string $design = ''): array
    {
        $werte = [];
        $fehler = [];

        foreach ($eingabe as $schluessel => $wert) {
            $name = (string) $schluessel;

            if (!array_key_exists($name, self::STANDARD) && !in_array($name, self::VEREINSFARBEN, true)) {
                $fehler[$name] = 'Unbekannter Schlüssel.';
                continue;
            }
            if (!is_string($wert)) {
                $fehler[$name] = 'Wert muss Text sein.';
                continue;
            }

            // Leer = nicht gesetzt (E-38). Bei Vereinsfarben und beim Akzent heisst leer: abgeleiteter Standard.
            // Ein leerer Wert wird als leer gespeichert, nie als #000000 oder ein anderer Farbwert.
            if (($name === 'farbe_akzent' || in_array($name, self::VEREINSFARBEN, true)) && $wert === '') {
                $werte[$name] = '';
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
                'schrift_ueberschrift', 'schrift_fliesstext' => array_key_exists($wert, self::SCHRIFTEN) || in_array($wert, self::ALTWERTE_SCHRIFTEN, true),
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

        // Vereinsfarbe 2 oder 3 ohne Vereinsfarbe 1 ist ungültig: Die Ableitung (E-37) braucht Vereinsfarbe 1.
        if (
            !isset($fehler['vereinsfarbe_1'])
            && ($werte['vereinsfarbe_1'] ?? '') === ''
            && (($werte['vereinsfarbe_2'] ?? '') !== '' || ($werte['vereinsfarbe_3'] ?? '') !== '')
        ) {
            $fehler['vereinsfarbe_1'] = 'Vereinsfarbe 1 muss gesetzt sein, wenn Vereinsfarbe 2 oder 3 gesetzt ist.';
        }

        return [
            'werte' => $werte,
            'fehler' => $fehler,
            'warnungen' => self::kontrastWarnungen(self::vervollstaendigen($werte, $design), self::kontrastPaare($design)),
        ];
    }

    /**
     * Startwerte einer Vorlage (E-38). Gewählte Vorlage mit eigenen Startwerten: ihre vollständigen Startwerte.
     * Keine Vorlage oder unbekannte Vorlage: Code-Standard DesignWerte::STANDARD (heutige Darstellung).
     *
     * @return array<string, string>
     */
    public static function startwerteFuer(string $design): array
    {
        return in_array($design, Templates::AUSWAHL, true) ? Templates::startwerte($design) : self::STANDARD;
    }

    /**
     * Ergänzt fehlende Schlüssel um die Startwerte der Vorlage und leitet Primär und Sekundär aus den Vereinsfarben ab (E-37).
     * Akzent: gespeicherter Wert (Override) oder, wenn leer, der abgeleitete Standard (Vereinsfarbe 3, sonst 1, sonst Startwert der Vorlage).
     * Liefert alle Designwerte plus die drei Vereinsfarben (leer = nicht gesetzt).
     *
     * @param array<string, string> $werte bereits validierte Werte
     * @param string $design Vorlage ('' = keine Vorlage): bestimmt die Startwerte (E-38)
     * @return array<string, string>
     */
    public static function vervollstaendigen(array $werte, string $design = ''): array
    {
        $basis = self::startwerteFuer($design);
        $voll = array_merge($basis, array_intersect_key($werte, $basis));
        $vereinsfarben = [];
        foreach (self::VEREINSFARBEN as $schluessel) {
            $vereinsfarben[$schluessel] = (string) ($werte[$schluessel] ?? '');
        }
        $abgeleitet = self::ableiten($vereinsfarben, $basis);
        $akzent = strtolower((string) ($werte['farbe_akzent'] ?? ''));

        return array_merge(
            $voll,
            $abgeleitet,
            $vereinsfarben,
            ['farbe_akzent' => $akzent !== '' ? $akzent : $abgeleitet['farbe_akzent']]
        );
    }

    /**
     * Ableitung (E-37): Vereinsfarbe 1 = Primär, Vereinsfarbe 2 = Sekundär, Vereinsfarbe 3 = Akzent.
     * Fehlt 2 oder 3, übernimmt die Rolle die Vereinsfarbe 1. Ist Vereinsfarbe 1 leer, gelten die Startwerte
     * der Vorlage (E-38); ohne Vorlage (null) der Code-Standard DesignWerte::STANDARD.
     *
     * @param array<string, string> $vereinsfarben Schlüssel vereinsfarbe_1 bis vereinsfarbe_3 (validiert)
     * @param array<string, string>|null $basis Startwerte der Vorlage (siehe startwerteFuer()); null = Code-Standard
     * @return array<string, string> farbe_primaer, farbe_sekundaer, farbe_akzent
     */
    public static function ableiten(array $vereinsfarben, ?array $basis = null): array
    {
        $basis ??= self::STANDARD;
        $v1 = strtolower((string) ($vereinsfarben['vereinsfarbe_1'] ?? ''));
        if ($v1 === '') {
            return [
                'farbe_primaer' => $basis['farbe_primaer'],
                'farbe_sekundaer' => $basis['farbe_sekundaer'],
                'farbe_akzent' => $basis['farbe_akzent'],
            ];
        }
        $v2 = strtolower((string) ($vereinsfarben['vereinsfarbe_2'] ?? ''));
        $v3 = strtolower((string) ($vereinsfarben['vereinsfarbe_3'] ?? ''));

        return [
            'farbe_primaer' => $v1,
            'farbe_sekundaer' => $v2 !== '' ? $v2 : $v1,
            'farbe_akzent' => $v3 !== '' ? $v3 : $v1,
        ];
    }

    /**
     * Relative Leuchtdichte einer Farbe nach WCAG 2.1 (0.0 = Schwarz, 1.0 = Weiß).
     *
     * @param string $hex Farbe im Format #RRGGBB
     */
    public static function relativeLuminanz(string $hex): float
    {
        return Kontrast::relativeLuminanz($hex);
    }

    /**
     * Kontrastverhältnis nach WCAG 2.1, Wert zwischen 1.0 und 21.0. Reihenfolge der Farben egal.
     *
     * @param string $vordergrund Farbe im Format #RRGGBB
     * @param string $hintergrund Farbe im Format #RRGGBB
     */
    public static function kontrastverhaeltnis(string $vordergrund, string $hintergrund): float
    {
        return Kontrast::verhaeltnis($vordergrund, $hintergrund);
    }

    /**
     * Farbpaare der Vorlage (M4-10, Korrektur 1). Unbekannte oder leere Vorlage = bisherige Paare ('').
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function kontrastPaare(string $design): array
    {
        return self::PAARE_JE_DESIGN[$design] ?? self::PAARE_JE_DESIGN[''];
    }

    /**
     * @param array<string, string> $werte vollständige Werte
     * @return array<string, string> Warnung je Paar, nur bei Unterschreitung der Schwelle
     */
    private static function kontrastWarnungen(array $werte, array $paare): array
    {
        $warnungen = [];

        foreach ($paare as $name => [$vordergrund, $hintergrund]) {
            $bewertung = Kontrast::bewerte($werte[$vordergrund], $werte[$hintergrund]);
            if (!$bewertung['ausreichend']) {
                $warnungen[$name] = sprintf(
                    'Kontrast %s:1 liegt unter %s:1 (WCAG AA, Fliesstext).',
                    Kontrast::formatiere($bewertung['verhaeltnis']),
                    number_format($bewertung['mindestwert'], 1, ',', '')
                );
            }
        }

        return $warnungen;
    }
}
