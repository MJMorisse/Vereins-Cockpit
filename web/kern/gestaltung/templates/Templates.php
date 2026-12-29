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
 * Dispatch (M4-10, Teil 2c/2d): Kopf, Fuss, Vorschauinhalt und CSS eines Templates kommen aus den Template-Dateien.
 * Die Dateien werden erst bei Bedarf geladen (DesignSpeicher laedt diese Datei; das Menue darf nicht vorzeitig
 * eingebunden werden).
 *
 * Reine Funktionen: keine Datenbank, keine Ausgabe.
 */
final class Templates
{
    /** Waehlbare Templates (E-30), Reihenfolge wie in E-30. */
    public const AUSWAHL = ['sport', 'vereinsseite', 'schlicht'];

    /** Dateien mit Markup und CSS je Template. Nur Templates mit Eintrag sind renderbar. */
    private const DATEIEN = [
        'sport' => 'sport.php',
        'vereinsseite' => 'vereinsseite.php',
        'schlicht' => 'schlicht.php',
    ];

    /**
     * Startwerte je Template. Alle Schluessel aus DesignWerte::STANDARD.
     *
     * Sport (Entscheidung des Projektinhabers, 27.12.2026, Punkt 3): Knopf = Hauptfarbe mit weissem Text,
     * Link = Hauptfarbe auf Hintergrund, Akzent fuer Leisten, Hinweise und Akzentflaechen. Rahmen und Trennlinien nutzen die Sekundaerfarbe. Die Werte bestehen in der
     * Standardansicht die Kontrastpruefung (WCAG 2.1 AA, 4,5:1) ohne Warnung.
     * Text ist #000000 (E-38): auf der Hauptfarbe #1576d6 erreicht er 4,59:1, #1a1a1a nur 3,81:1.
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

        return self::STARTWERTE[$design] + array_fill_keys(DesignWerte::VEREINSFARBEN, '');
    }

    /**
     * Basiswerte fuer Overrides und Vollstaendigkeit (E-37): Startwert des Templates, dazu die Seitenfarben aus den
     * Vereinsfarben. Vereinsfarbe 1 ist Primaer, 2 Sekundaer, 3 der Standard der Akzentfarbe (E-36). Fehlt 2 oder 3,
     * uebernimmt die fehlende Rolle die Vereinsfarbe 1. Ist 1 leer, gilt der Startwert ohne Ableitung.
     *
     * @param array<string, string> $werte
     * @return array<string, string>
     */
    public static function basis(?string $design, array $werte): array
    {
        $basis = self::startwerte($design);
        $v1 = strtolower((string) ($werte['vereinsfarbe_1'] ?? ''));
        if ($v1 === '') {
            return $basis;
        }
        $v2 = strtolower((string) ($werte['vereinsfarbe_2'] ?? ''));
        $v3 = strtolower((string) ($werte['vereinsfarbe_3'] ?? ''));

        $basis['farbe_primaer'] = $v1;
        $basis['farbe_sekundaer'] = $v2 !== '' ? $v2 : $v1;
        $basis['farbe_akzent'] = $v3 !== '' ? $v3 : $v1;

        return $basis;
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
        $basis = self::basis($design, $werte);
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
     * E-39: Ist Vereinsfarbe 1 gesetzt, gilt sie fuer die Primaerfarbe. Ein gespeicherter Primaer-Override
     * wird dann ignoriert, bleibt aber in den Overrides erhalten (overrides() liefert ihn weiter). Ist
     * Vereinsfarbe 1 nicht gesetzt, gilt der Override, sonst der Startwert.
     *
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    public static function vollstaendig(?string $design, array $overrides): array
    {
        $werte = array_merge(self::basis($design, $overrides), $overrides);
        $v1 = strtolower((string) ($overrides['vereinsfarbe_1'] ?? ''));
        if ($v1 !== '') {
            $werte['farbe_primaer'] = $v1;
        }

        return $werte;
    }

    /** True, wenn fuer das Template Markup und CSS vorhanden sind (sonst heutige Darstellung). */
    public static function renderbar(string $design): bool
    {
        return in_array($design, self::AUSWAHL, true) && isset(self::DATEIEN[$design]);
    }

    /**
     * CSS-Regeln des Templates (ohne die Variablen, die kommen aus CssVariablen::ausgeben()).
     *
     * @throws InvalidArgumentException bei nicht renderbarem Template
     */
    public static function cssRegeln(string $design): string
    {
        self::laden($design);

        return match ($design) {
            'sport' => vc_template_sport_css(),
            'vereinsseite' => vc_template_vereinsseite_css(),
            'schlicht' => vc_template_schlicht_css(),
        };
    }

    /**
     * Kopfbereich des Templates: Logo, Name und Menue aus VC_MENUE.
     *
     * @param array{name: string, logo: bool, email: string, telefon: string} $verein
     * @throws InvalidArgumentException bei nicht renderbarem Template
     */
    public static function kopfHtml(string $design, array $verein, string $aktiv): string
    {
        self::laden($design);

        return match ($design) {
            'sport' => vc_template_sport_kopf_html($verein, $aktiv),
            'vereinsseite' => vc_template_vereinsseite_kopf_html($verein, $aktiv),
            'schlicht' => vc_template_schlicht_kopf_html($verein, $aktiv),
        };
    }

    /**
     * Fussbereich des Templates. $mitLogin nur in der Vorschau; oeffentliche Seiten ohne Login-Platzhalter.
     *
     * @param array{name: string, logo: bool, email: string, telefon: string} $verein
     * @throws InvalidArgumentException bei nicht renderbarem Template
     */
    public static function fussHtml(string $design, array $verein, bool $mitLogin): string
    {
        self::laden($design);

        return match ($design) {
            'sport' => vc_template_sport_fuss_html($verein, $mitLogin),
            'vereinsseite' => vc_template_vereinsseite_fuss_html($verein, $mitLogin),
            'schlicht' => vc_template_schlicht_fuss_html($verein, $mitLogin),
        };
    }

    /**
     * Platzhalterinhalt der Vorschau (nur Vorschau; oeffentliche Seiten zeigen den Seiteninhalt).
     *
     * @throws InvalidArgumentException bei nicht renderbarem Template
     */
    public static function inhaltVorschauHtml(string $design, string $verein): string
    {
        self::laden($design);

        return match ($design) {
            'sport' => vc_template_sport_inhalt_html($verein),
            'vereinsseite' => vc_template_vereinsseite_inhalt_html($verein),
            'schlicht' => vc_template_schlicht_inhalt_html($verein),
        };
    }

    /**
     * Vollstaendiges Markup der Vorschau: Kopf, Platzhalterinhalt, Fuss mit Login-Platzhalter.
     * Dieselben Funktionen wie fuer die Live-Seite, damit Vorschau und Live gleich aufgebaut sind (M4-10, Teil 2d).
     *
     * @throws InvalidArgumentException bei nicht renderbarem Template
     */
    public static function vorschauHtml(string $design, string $verein): string
    {
        $angaben = ['name' => $verein, 'logo' => false, 'email' => '', 'telefon' => ''];

        return self::kopfHtml($design, $angaben, 'start') . "\n"
            . self::inhaltVorschauHtml($design, $verein) . "\n"
            . self::fussHtml($design, $angaben, true);
    }

    /** Laedt die Template-Datei. Unbekannte oder nicht renderbare Templates werfen eine Ausnahme. */
    private static function laden(string $design): void
    {
        if (!self::renderbar($design)) {
            throw new InvalidArgumentException('Unbekanntes Template.');
        }
        require_once __DIR__ . '/' . self::DATEIEN[$design];
    }
}
