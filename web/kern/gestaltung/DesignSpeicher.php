<?php
declare(strict_types=1);

require_once __DIR__ . '/DesignWerte.php';

/**
 * Speicherweg der Designwerte pro Verein (Konzept Abschnitt 4, Zeile Designwerte; Abschnitt 5, Punkte 3, 4 und 5;
 * Abschnitt 9, Eintrag vom 25.12.2026, M3-02).
 * Tabellen: vc_design_werte und kern_design_werte_protokoll (db/migrations/0016_design_werte.sql).
 * Einzige Stelle mit SQL auf diese Tabellen. Die Adminseite spricht ueber web/kern/gestaltung/designwerte_schnittstelle.php.
 *
 * Stand-Schutz (Konzept 5.5): Geschrieben wird nur, wenn sich mindestens ein Feld gegenueber den gesehenen Werten
 * geaendert hat. Jedes geaenderte Feld wird gegen den Datenbankwert geprueft. Weicht eines ab, wird nichts geschrieben.
 * Protokoll: je geaendertem Feld eine Zeile, in derselben Transaktion wie die Aenderung.
 * Kontrastwarnungen werden zurueckgegeben, in M3-02 aber nicht angezeigt (Kontrastwarnung ist M3-04).
 */
final class DesignSpeicher
{
    public const KONFLIKT_MELDUNG = 'Der Zustand wurde inzwischen geändert, bitte Seite neu laden.';
    public const SPEICHER_MELDUNG = 'Die Designwerte konnten nicht gespeichert werden.';
    public const STAND_MELDUNG = 'Der gesehene Stand ist ungültig oder unvollständig. Bitte Seite neu laden.';
    public const EINGABE_MELDUNG = 'Die Eingabe ist unvollständig. Bitte alle Felder ausfüllen.';
    public const BENUTZER_MELDUNG = 'Benutzer fehlt oder ist zu lang. Die Designwerte wurden nicht gespeichert.';

    /** Zuordnung Schluessel-Muster => Bereich fuer die Auswirkungsanzeige. */
    private const AUSWIRKUNG_BEREICHE = [
        'farbe_' => 'Farben',
        'schrift_' => 'Schriften',
        'logo_position' => 'Logo-Ausrichtung',
        'abstand' => 'Abstände',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<string> */
    public static function schluessel(): array
    {
        return array_keys(DesignWerte::STANDARD);
    }

    /**
     * Liefert die vollstaendigen, validierten Werte eines Vereins. Fehlende Schluessel = Standardwerte.
     * @return array<string, string>
     */
    public function lade(int $vereinId): array
    {
        $this->pruefeVereinId($vereinId);

        $stmt = $this->pdo->prepare('SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = :verein');
        $stmt->execute(['verein' => $vereinId]);

        return self::vollstaendig($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Reine Logik: geaenderte Felder mit altem und neuem Wert.
     * @param array<string, string> $alt
     * @param array<string, string> $neu
     * @return list<array{schluessel: string, alter_wert: string, neuer_wert: string}>
     */
    public static function aenderungen(array $alt, array $neu): array
    {
        $liste = [];
        foreach (self::schluessel() as $schluessel) {
            $a = (string) ($alt[$schluessel] ?? '');
            $n = (string) ($neu[$schluessel] ?? '');
            if ($a !== $n) {
                $liste[] = ['schluessel' => $schluessel, 'alter_wert' => $a, 'neuer_wert' => $n];
            }
        }
        return $liste;
    }

    /**
     * Reine Logik (Konzept 5.5): Schluessel aus $geaendert, deren Datenbankwert vom gesehenen Wert abweicht.
     * Felder, die der Benutzer nicht geaendert hat, werden nicht geprueft.
     * @param array<string, string> $db
     * @param array<string, string> $gesehen
     * @param list<string> $geaendert
     * @return list<string>
     */
    public static function konflikte(array $db, array $gesehen, array $geaendert): array
    {
        $ergebnis = [];
        foreach ($geaendert as $schluessel) {
            if ((string) ($db[$schluessel] ?? '') !== (string) ($gesehen[$schluessel] ?? '')) {
                $ergebnis[] = $schluessel;
            }
        }
        return $ergebnis;
    }

    /**
     * Auswirkungsanzeige (Konzept 5, Punkt 3): ein Text je betroffenem Bereich. Nennt Bereiche, keine Werte.
     * @param list<string> $geaendert
     * @return list<string>
     */
    public static function auswirkungen(array $geaendert): array
    {
        $bereiche = [];
        foreach ($geaendert as $schluessel) {
            foreach (self::AUSWIRKUNG_BEREICHE as $muster => $bereich) {
                $passt = str_ends_with($muster, '_')
                    ? str_starts_with($schluessel, $muster)
                    : $schluessel === $muster;
                if ($passt && !in_array($bereich, $bereiche, true)) {
                    $bereiche[] = $bereich;
                }
            }
        }

        $texte = [];
        foreach ($bereiche as $bereich) {
            $texte[] = $bereich . ': Die Änderung wirkt sich auf die Darstellung dieses Bereichs aus.';
        }
        return $texte;
    }

    /**
     * Speichert die Eingabe mit Stand-Schutz und Protokoll.
     *
     * @param array<string, mixed> $eingabe Formularwerte (alle Felder)
     * @param array<string, mixed> $gesehen Werte beim Oeffnen der Seite (alle Felder)
     * @return array{ok: bool, konflikt: bool, geaendert: list<string>, fehler: list<string>, warnungen: array<string, string>}
     */
    public function speichere(int $vereinId, array $eingabe, array $gesehen, string $benutzer): array
    {
        if ($vereinId < 1) {
            return self::ergebnis(false, false, [], ['Ungültige Verein-ID.']);
        }
        $benutzer = trim($benutzer);
        if ($benutzer === '' || mb_strlen($benutzer, 'UTF-8') > 128) {
            return self::ergebnis(false, false, [], [self::BENUTZER_MELDUNG]);
        }
        foreach (self::schluessel() as $schluessel) {
            if (!array_key_exists($schluessel, $eingabe)) {
                return self::ergebnis(false, false, [], [self::EINGABE_MELDUNG]);
            }
            if (!array_key_exists($schluessel, $gesehen)) {
                return self::ergebnis(false, false, [], [self::STAND_MELDUNG]);
            }
        }

        $pruefung = DesignWerte::pruefe($eingabe);
        // Schriften nur gegen DesignWerte::SCHRIFTEN (E-22). Altwerte wie systemsans werden hier abgelehnt.
        foreach (self::schriftFehler($pruefung['werte']) as $schluessel) {
            $pruefung['fehler'][$schluessel] = 'Wert ist nicht zulässig.';
        }
        if ($pruefung['fehler'] !== []) {
            return self::ergebnis(false, false, [], self::fehlertexte($pruefung['fehler']));
        }
        $gesehenPruefung = DesignWerte::pruefe($gesehen);
        if ($gesehenPruefung['fehler'] !== [] || self::schriftFehler($gesehenPruefung['werte']) !== []) {
            return self::ergebnis(false, false, [], [self::STAND_MELDUNG]);
        }

        $neu = DesignWerte::vervollstaendigen($pruefung['werte']);
        $gesehenVoll = DesignWerte::vervollstaendigen($gesehenPruefung['werte']);
        $warnungen = $pruefung['warnungen'];

        $vomBenutzer = array_column(self::aenderungen($gesehenVoll, $neu), 'schluessel');
        if ($vomBenutzer === []) {
            return self::ergebnis(true, false, [], [], $warnungen);
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = ? FOR UPDATE');
            $stmt->execute([$vereinId]);
            $zeilen = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            $db = self::vollstaendig($zeilen);   // angezeigte Werte (Altwerte abgebildet), fuer den Stand-Schutz
            $dbRoh = self::rohWerte($zeilen);    // Rohwerte, fuer das Protokoll (Konzept 5.4)

            if (self::konflikte($db, $gesehenVoll, $vomBenutzer) !== []) {
                $this->pdo->rollBack();
                return self::ergebnis(false, true, [], [self::KONFLIKT_MELDUNG]);
            }

            $upsert = $this->pdo->prepare(
                'INSERT INTO vc_design_werte (verein_id, schluessel, wert) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE wert = VALUES(wert)'
            );
            $protokoll = $this->pdo->prepare(
                'INSERT INTO kern_design_werte_protokoll (verein_id, schluessel, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
            );

            $geaendert = [];
            foreach ($vomBenutzer as $schluessel) {
                $alt = $db[$schluessel];
                $wert = $neu[$schluessel];
                if ($alt === $wert) {
                    continue;
                }
                $upsert->execute([$vereinId, $schluessel, $wert]);
                $protokoll->execute([$vereinId, $schluessel, $dbRoh[$schluessel], $wert, $benutzer]);
                $geaendert[] = $schluessel;
            }

            $this->pdo->commit();
            return self::ergebnis(true, false, $geaendert, [], $warnungen);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('VC Kern Designwerte Speichern: Schreibfehler (Details nicht protokolliert).');
            return self::ergebnis(false, false, [], [self::SPEICHER_MELDUNG]);
        }
    }

    /**
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    private static function vollstaendig(array $zeilen): array
    {
        $gespeichert = [];
        foreach ($zeilen as $zeile) {
            $gespeichert[(string) $zeile['schluessel']] = (string) $zeile['wert'];
        }
        $gespeichert = self::altwerteAbbilden($gespeichert);
        return DesignWerte::vervollstaendigen(DesignWerte::pruefe($gespeichert)['werte']);
    }

    /**
     * Rohe Datenbankwerte ohne Abbildung (Konzept 5.4). Nur fuer das Protokoll, damit dort der gespeicherte Wert steht
     * (z. B. systemsans). Fehlende Schluessel = Standardwerte.
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    private static function rohWerte(array $zeilen): array
    {
        $roh = [];
        foreach ($zeilen as $zeile) {
            $roh[(string) $zeile['schluessel']] = (string) $zeile['wert'];
        }
        return array_merge(DesignWerte::STANDARD, array_intersect_key($roh, DesignWerte::STANDARD));
    }

    /**
     * Schluessel der Schriftfelder, deren Wert nicht in DesignWerte::SCHRIFTEN steht (E-22, Korrektur PR #130).
     * @param array<string, string> $werte
     * @return list<string>
     */
    private static function schriftFehler(array $werte): array
    {
        $fehler = [];
        foreach (['schrift_ueberschrift', 'schrift_fliesstext'] as $schluessel) {
            if (isset($werte[$schluessel]) && !array_key_exists($werte[$schluessel], DesignWerte::SCHRIFTEN)) {
                $fehler[] = $schluessel;
            }
        }
        return $fehler;
    }

    /**
     * Altwert systemsans auf arial abbilden (E-22, Korrektur PR #130). Der Datenbankwert wird damit so behandelt
     * wie der angezeigte Wert, sonst meldet der Stand-Vergleich einen falschen Konflikt.
     * @param array<string, string> $werte
     * @return array<string, string>
     */
    private static function altwerteAbbilden(array $werte): array
    {
        foreach (['schrift_ueberschrift', 'schrift_fliesstext'] as $schluessel) {
            if (($werte[$schluessel] ?? null) === 'systemsans') {
                $werte[$schluessel] = 'arial';
            }
        }
        return $werte;
    }

    /**
     * @param list<string> $geaendert
     * @param list<string> $fehler
     * @param array<string, string> $warnungen
     * @return array{ok: bool, konflikt: bool, geaendert: list<string>, fehler: list<string>, warnungen: array<string, string>}
     */
    private static function ergebnis(bool $ok, bool $konflikt, array $geaendert, array $fehler, array $warnungen = []): array
    {
        return [
            'ok' => $ok,
            'konflikt' => $konflikt,
            'geaendert' => $geaendert,
            'fehler' => $fehler,
            'warnungen' => $warnungen,
        ];
    }

    /**
     * @param array<string, string> $fehler Schluessel => Meldung
     * @return list<string>
     */
    private static function fehlertexte(array $fehler): array
    {
        $texte = [];
        foreach ($fehler as $schluessel => $meldung) {
            $texte[] = $schluessel . ': ' . $meldung;
        }
        return $texte;
    }

    private function pruefeVereinId(int $vereinId): void
    {
        if ($vereinId < 1) {
            throw new InvalidArgumentException('Ungültige Verein-ID.');
        }
    }
}
