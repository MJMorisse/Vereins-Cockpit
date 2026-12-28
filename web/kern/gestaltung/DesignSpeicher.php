<?php
declare(strict_types=1);

require_once __DIR__ . '/DesignWerte.php';
require_once __DIR__ . '/templates/Templates.php';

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
        'vereinsfarbe_' => 'Vereinsfarben',
        'farbe_' => 'Farben',
        'schrift_' => 'Schriften',
        'logo_position' => 'Logo-Ausrichtung',
        'abstand' => 'Abstände',
        'design' => 'Vorlage',
    ];

    /** Schluessel mit Overrides gegen den Startwert des Templates. Primaer und Sekundaer sind abgeleitet (E-37), nie Override. Akzent: siehe speichere() und vollstaendig(). */
    private const OVERRIDE_SCHLUESSEL = ['farbe_text', 'farbe_hintergrund', 'schrift_ueberschrift', 'schrift_fliesstext', 'logo_position', 'abstand'];

    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<string> */
    public static function schluessel(): array
    {
        return [...DesignWerte::VEREINSFARBEN, 'farbe_akzent', 'farbe_text', 'farbe_hintergrund', 'schrift_ueberschrift', 'schrift_fliesstext', 'logo_position', 'abstand'];
    }

    /**
     * Liefert die vollstaendigen, validierten Werte eines Vereins. Fehlende Schluessel = Startwerte der Vorlage (E-38).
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
     * Vorlage des Vereins: '' = keine Vorlage. Ungueltige gespeicherte Werte gelten als keine Vorlage.
     */
    public function ladeVorlage(int $vereinId): string
    {
        $this->pruefeVereinId($vereinId);

        $stmt = $this->pdo->prepare('SELECT wert FROM vc_design_werte WHERE verein_id = :verein AND schluessel = :schluessel');
        $stmt->execute(['verein' => $vereinId, 'schluessel' => DesignWerte::DESIGN_SCHLUESSEL]);
        $wert = $stmt->fetchColumn();

        return self::designAus([DesignWerte::DESIGN_SCHLUESSEL => is_string($wert) ? $wert : '']);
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
     * Feld design (optional): fehlt es in der Eingabe, gilt der gesehene Stand. Gespeichert werden nur Abweichungen
     * vom Startwert der Vorlage (Overrides). Templatewechsel (E-34): Es wird nur der Schluessel design geschrieben,
     * dazu die vom Benutzer geaenderten Felder. Bestehende Overrides bleiben unveraendert und werden nicht neu
     * berechnet. Ohne Templatewechsel werden die Overrides zum Zielzustand abgeglichen; nicht mehr benoetigte
     * Overrides werden mit einem leeren Wert markiert, weil vc_admin kein DELETE hat.
     *
     * Leere Vereinsfarben sind nicht gesetzt (E-38): Sie werden als leerer Wert gespeichert, nie als Farbwert.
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
        // Unbekannte Felder abweisen (Primaer, Sekundaer und Akzent werden nicht eingegeben, sondern abgeleitet).
        foreach (array_keys($eingabe) as $schluessel) {
            if ($schluessel !== DesignWerte::DESIGN_SCHLUESSEL && !in_array((string) $schluessel, self::schluessel(), true)) {
                return self::ergebnis(false, false, [], [self::EINGABE_MELDUNG]);
            }
        }

        $designEingabe = array_key_exists(DesignWerte::DESIGN_SCHLUESSEL, $eingabe)
            ? $eingabe[DesignWerte::DESIGN_SCHLUESSEL]
            : ($gesehen[DesignWerte::DESIGN_SCHLUESSEL] ?? '');
        $designGesehen = $gesehen[DesignWerte::DESIGN_SCHLUESSEL] ?? '';

        // Das Feld design ist kein Stil-Schluessel: vor der Pruefung der Stilwerte herausnehmen.
        unset($eingabe[DesignWerte::DESIGN_SCHLUESSEL], $gesehen[DesignWerte::DESIGN_SCHLUESSEL]);

        $designFuerPruefung = is_string($designEingabe) && DesignWerte::pruefeDesign($designEingabe) === null ? $designEingabe : '';
        $pruefung = DesignWerte::pruefe($eingabe, $designFuerPruefung);
        // Schriften nur gegen DesignWerte::SCHRIFTEN (E-22). Altwerte wie systemsans werden hier abgelehnt.
        foreach (self::schriftFehler($pruefung['werte']) as $schluessel) {
            $pruefung['fehler'][$schluessel] = 'Wert ist nicht zulässig.';
        }
        if (!is_string($designEingabe) || DesignWerte::pruefeDesign($designEingabe) !== null) {
            $pruefung['fehler'][DesignWerte::DESIGN_SCHLUESSEL] = 'Wert ist nicht zulässig.';
        }
        if ($pruefung['fehler'] !== []) {
            return self::ergebnis(false, false, [], self::fehlertexte($pruefung['fehler']));
        }
        $gesehenPruefung = DesignWerte::pruefe($gesehen);
        if (
            $gesehenPruefung['fehler'] !== []
            || self::schriftFehler($gesehenPruefung['werte']) !== []
            || !is_string($designGesehen)
            || DesignWerte::pruefeDesign($designGesehen) !== null
        ) {
            return self::ergebnis(false, false, [], [self::STAND_MELDUNG]);
        }

        // Startwerte der jeweils gueltigen Vorlage (E-38): neu = gewaehlte Vorlage, gesehen = Vorlage beim Oeffnen.
        $neu = DesignWerte::vervollstaendigen($pruefung['werte'], $designFuerPruefung);
        $gesehenVoll = DesignWerte::vervollstaendigen($gesehenPruefung['werte'], $designGesehen);
        $warnungen = $pruefung['warnungen'];
        $designNeu = $designEingabe;
        // Gespeicherter Rohwert des Akzents (leer = abgeleiteter Standard). Nur Overrides werden geschrieben.
        $akzentNeuRoh = (string) ($pruefung['werte']['farbe_akzent'] ?? '');

        $vomBenutzer = array_column(self::aenderungen($gesehenVoll, $neu), 'schluessel');
        if ($designNeu !== $designGesehen) {
            $vomBenutzer[] = DesignWerte::DESIGN_SCHLUESSEL;
        }
        if ($vomBenutzer === []) {
            return self::ergebnis(true, false, [], [], $warnungen);
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = ? FOR UPDATE');
            $stmt->execute([$vereinId]);
            $zeilen = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            $db = self::vollstaendig($zeilen);                // angezeigte Stilwerte, fuer den Stand-Schutz
            $dbRoh = self::rohZeilen($zeilen);                // Rohwerte der Zeilen (inkl. design), fuer Protokoll und Marker
            $dbDesign = self::designAus($dbRoh);              // gueltige Vorlage aus der Datenbank

            $dbMitDesign = $db + [DesignWerte::DESIGN_SCHLUESSEL => $dbDesign];
            $gesehenMitDesign = $gesehenVoll + [DesignWerte::DESIGN_SCHLUESSEL => $designGesehen];
            if (self::konflikte($dbMitDesign, $gesehenMitDesign, $vomBenutzer) !== []) {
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

            // Vereinsfarben: je geaendertem Feld eine Protokollzeile, dann Schreiben. Leer bleibt leer (nicht gesetzt, E-38).
            foreach (DesignWerte::VEREINSFARBEN as $schluessel) {
                $rohWert = $dbRoh[$schluessel] ?? '';
                if ($db[$schluessel] !== $neu[$schluessel]) {
                    $protokoll->execute([$vereinId, $schluessel, $rohWert, $neu[$schluessel], $benutzer]);
                    $geaendert[] = $schluessel;
                }
                if ($rohWert !== $neu[$schluessel]) {
                    $upsert->execute([$vereinId, $schluessel, $neu[$schluessel]]);
                }
            }

            // Primaer und Sekundaer kommen aus den Vereinsfarben (E-37). Gespeicherte Einzelwerte werden ersetzt,
            // nicht als Override behalten: je gespeichertem Wert eine Protokollzeile und ein leerer Wert (vc_admin hat kein DELETE).
            foreach (DesignWerte::ABGELEITET as $schluessel) {
                $rohWert = $dbRoh[$schluessel] ?? '';
                if ($rohWert !== '') {
                    $protokoll->execute([$vereinId, $schluessel, $rohWert, '', $benutzer]);
                    $upsert->execute([$vereinId, $schluessel, '']);
                    $geaendert[] = $schluessel;
                }
            }

            // Akzent (Override mit abgeleitetem Standard): nur schreiben, wenn der Benutzer das Feld geaendert hat.
            // Gespeicherte Akzentwerte bleiben sonst unveraendert (nicht loeschen). Leer = abgeleiteter Standard.
            $rohAkzent = (string) ($dbRoh['farbe_akzent'] ?? '');
            if (in_array('farbe_akzent', $vomBenutzer, true) && $akzentNeuRoh !== $rohAkzent) {
                $protokoll->execute([$vereinId, 'farbe_akzent', $rohAkzent !== '' ? $rohAkzent : $db['farbe_akzent'], $akzentNeuRoh, $benutzer]);
                $upsert->execute([$vereinId, 'farbe_akzent', $akzentNeuRoh]);
                $geaendert[] = 'farbe_akzent';
            }

            // Templatewechsel (E-34): design wird geschrieben, Overrides nur fuer die vom Benutzer geaenderten Felder.
            // Ohne Templatewechsel werden alle Overrides zum Zielzustand abgeglichen.
            $zielFelder = $designNeu !== $dbDesign
                ? array_values(array_intersect(self::OVERRIDE_SCHLUESSEL, $vomBenutzer))
                : self::OVERRIDE_SCHLUESSEL;

            if ($designNeu !== $dbDesign) {
                $upsert->execute([$vereinId, DesignWerte::DESIGN_SCHLUESSEL, $designNeu]);
                $protokoll->execute([$vereinId, DesignWerte::DESIGN_SCHLUESSEL, $dbDesign, $designNeu, $benutzer]);
                $geaendert[] = DesignWerte::DESIGN_SCHLUESSEL;
            }

            $overrides = Templates::overrides(
                $designNeu === '' ? null : $designNeu,
                array_intersect_key($neu, array_flip($zielFelder))
            );
            foreach ($zielFelder as $schluessel) {
                $rohWert = $dbRoh[$schluessel] ?? null;
                if ($db[$schluessel] !== $neu[$schluessel]) {
                    // Altwert: gespeicherter Rohwert, sonst der angezeigte Wert (Konzept 5.4).
                    $alt = ($rohWert !== null && $rohWert !== '') ? $rohWert : $db[$schluessel];
                    $protokoll->execute([$vereinId, $schluessel, $alt, $neu[$schluessel], $benutzer]);
                    $geaendert[] = $schluessel;
                }
                if (isset($overrides[$schluessel])) {
                    if ($rohWert !== $overrides[$schluessel]) {
                        $upsert->execute([$vereinId, $schluessel, $overrides[$schluessel]]);
                    }
                } elseif ($rohWert !== null && $rohWert !== '') {
                    // Kein Override mehr: leerer Wert markiert die Zeile (vc_admin hat kein DELETE).
                    $upsert->execute([$vereinId, $schluessel, '']);
                }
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
     * Gespeicherte Stilwerte: Startwert der Vorlage, ueberschrieben durch die Overrides. Leere und ungueltige
     * Zeilen zaehlen nicht als Override. Fehlende Vorlage = DesignWerte::STANDARD. Vereinsfarben und Akzent
     * werden nach E-37 und E-38 abgeleitet (Startwerte der gespeicherten Vorlage).
     *
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    private static function vollstaendig(array $zeilen): array
    {
        $gespeichert = self::altwerteAbbilden(self::rohZeilen($zeilen));
        $design = self::designAus($gespeichert);
        $overrides = DesignWerte::pruefe(array_intersect_key($gespeichert, array_flip(self::OVERRIDE_SCHLUESSEL)))['werte'];
        $vereinsfarben = DesignWerte::pruefe(array_intersect_key($gespeichert, array_flip(DesignWerte::VEREINSFARBEN)))['werte'];

        $werte = Templates::vollstaendig($design === '' ? null : $design, $overrides);

        // Akzent: gespeicherter Override, leer = abgeleiteter Standard (vervollstaendigen). Gilt vor den Templatewerten.
        $akzent = DesignWerte::pruefe(['farbe_akzent' => (string) ($gespeichert['farbe_akzent'] ?? '')])['werte'];

        // Primaer und Sekundaer werden aus den Vereinsfarben abgeleitet (E-37); ohne Vereinsfarbe 1 gelten die Startwerte
        // der Vorlage (E-38). Die Vorlage bestimmt die Startwerte, deshalb wird sie mitgegeben.
        return DesignWerte::vervollstaendigen(
            array_merge($werte, $vereinsfarben, ['farbe_akzent' => $akzent['farbe_akzent'] ?? '']),
            $design
        );
    }

    /**
     * Rohwerte aller Zeilen (ohne Abbildung), inkl. Schluessel design.
     *
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    private static function rohZeilen(array $zeilen): array
    {
        $roh = [];
        foreach ($zeilen as $zeile) {
            $roh[(string) $zeile['schluessel']] = (string) $zeile['wert'];
        }
        return $roh;
    }

    /**
     * Gueltige Vorlage aus den Rohwerten. Unbekannt oder leer = '' (keine Vorlage).
     *
     * @param array<string, string> $roh
     */
    private static function designAus(array $roh): string
    {
        $design = $roh[DesignWerte::DESIGN_SCHLUESSEL] ?? '';
        return DesignWerte::pruefeDesign($design) === null ? $design : '';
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
