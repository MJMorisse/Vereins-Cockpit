<?php
declare(strict_types=1);

require_once __DIR__ . '/DesignWerte.php';

/**
 * Erzeugt CSS-Variablen aus Designwerten (Konzept, Abschnitt 6.1).
 *
 * Die Ausgabe enthält nur Werte aus festen Whitelists oder validierte Hex-Farben.
 * Sie wird bewusst nicht HTML-escaped: Die Ausgabe steht innerhalb von <style>,
 * wo Entities nicht dekodiert werden. Sicherheit kommt aus der Validierung.
 */
final class CssVariablen
{
    /**
     * @param array<string, mixed> $werte
     * @throws InvalidArgumentException bei ungültigen Werten
     */
    public static function ausgeben(array $werte): string
    {
        $ergebnis = DesignWerte::pruefe($werte);
        if ($ergebnis['fehler'] !== []) {
            throw new InvalidArgumentException(
                'Ungültige Designwerte: ' . implode(', ', array_keys($ergebnis['fehler']))
            );
        }

        $zeilen = [];
        foreach (self::zuordnung(DesignWerte::vervollstaendigen($ergebnis['werte'])) as $variable => $wert) {
            $zeilen[] = '  ' . $variable . ': ' . $wert . ';';
        }

        return ":root {\n" . implode("\n", $zeilen) . "\n}";
    }

    /**
     * @param array<string, string> $werte vollständige, validierte Werte
     * @return array<string, string> CSS-Variable => CSS-Wert
     */
    private static function zuordnung(array $werte): array
    {
        return [
            '--vc-farbe-primaer' => $werte['farbe_primaer'],
            '--vc-farbe-sekundaer' => $werte['farbe_sekundaer'],
            '--vc-farbe-akzent' => $werte['farbe_akzent'],
            '--vc-farbe-text' => $werte['farbe_text'],
            '--vc-farbe-hintergrund' => $werte['farbe_hintergrund'],
            '--vc-schrift-ueberschrift' => self::schriftStapel($werte['schrift_ueberschrift']),
            '--vc-schrift-fliesstext' => self::schriftStapel($werte['schrift_fliesstext']),
            '--vc-logo-ausrichtung' => DesignWerte::LOGO_POSITIONEN[$werte['logo_position']],
            '--vc-abstand' => DesignWerte::ABSTAENDE[$werte['abstand']],
        ];
    }

    /**
     * Schriftstapel zu einem Schlüssel. Der Altwert 'systemsans' fällt auf den Standard
     * zurück und wird nicht als eigener Stapel ausgegeben (E-22, 25.12.2026).
     */
    private static function schriftStapel(string $schluessel): string
    {
        if ($schluessel === 'systemsans') {
            $schluessel = DesignWerte::STANDARD['schrift_fliesstext'];
        }

        return DesignWerte::SCHRIFTEN[$schluessel];
    }
}
