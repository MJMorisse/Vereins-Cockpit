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
        'farbe_' => 'Farben',
        'schrift_' => 'Schriften',
        'logo_position' => 'Logo-Ausrichtung',
        'abstand' => 'Abstände',
        'design' => 'Vorlage',
        'vereinsfarbe_' => 'Farben',
    ];

    /** Uebernahmen (E-37, E-38): Vereinsfarbe => bisheriger Schluessel. Gleiche Regel fuer beide (uebernahme()). */
    private const UEBERNAHMEN = ['vereinsfarbe_1' => 'farbe_primaer', 'vereinsfarbe_2' => 'farbe_sekundaer'];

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

    /** Markierung je Farbe (E-31, nur Vorschau): gespeicherter Wert oder abgeleitet. */
    public const MARKIERUNG_OVERRIDE = 'override';
    public const MARKIERUNG_ABGELEITET = 'abgeleitet';

    /** Farben, fuer die eine Markierung geliefert wird. */
    private const MARKIERUNG_FARBEN = ['farbe_primaer', 'farbe_sekundaer', 'farbe_akzent', 'farbe_text', 'farbe_hintergrund'];

    /**
     * Nur lesend (E-31): je Farbe 'override' oder 'abgeleitet', so wie die Live-Seite die Werte wertet.
     * Zeile mit gueltigem Wert = override. Leere Zeile oder keine Zeile = abgeleitet (Vorlage bzw. Vereinsfarben).
     * Zusaetzlich die gespeicherten Rohwerte (roh), damit die Vorschau dieselben Uebernahmen (E-37, E-38) anwenden
     * kann wie das Speichern. Schreibt nichts, keine Schemaaenderung.
     *
     * @return array{markierungen: array<string, string>, roh: array<string, string>}
     *         markierungen: Farbschluessel => MARKIERUNG_OVERRIDE oder MARKIERUNG_ABGELEITET
     *         roh: gespeicherte Rohwerte je Schluessel (ohne Abbildung)
     */
    public function ladeMarkierungen(int $vereinId): array
    {
        $this->pruefeVereinId($vereinId);

        $stmt = $this->pdo->prepare('SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = :verein');
        $stmt->execute(['verein' => $vereinId]);
        $zeilen = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['markierungen' => self::markierungen($zeilen), 'roh' => self::rohZeilen($zeilen)];
    }

    /**
     * Reine Logik zu ladeMarkierungen(): Markierung je Farbe aus den Zeilen der Tabelle.
     * Ungueltige gespeicherte Werte zaehlen nicht als Override (wie bei lade()).
     *
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    public static function markierungen(array $zeilen): array
    {
        $roh = self::rohZeilen($zeilen);
        $ergebnis = [];
        foreach (self::MARKIERUNG_FARBEN as $schluessel) {
            $wert = $roh[$schluessel] ?? '';
            $gueltig = $wert !== '' && DesignWerte::pruefe([$schluessel => $wert])['fehler'] === [];
            $ergebnis[$schluessel] = $gueltig ? self::MARKIERUNG_OVERRIDE : self::MARKIERUNG_ABGELEITET;
        }

        return $ergebnis;
    }

    /**
     * Reine Logik E-38: Uebernahme von Primaerfarbe in Vereinsfarbe 1.
     * Nur wenn Vereinsfarbe 1 gespeichert leer ist UND das Formular sie ebenfalls leer laesst. Hat farbe_primaer
     * einen gespeicherten Wert, wird dieser Wert Vereinsfarbe 1. Danach wird farbe_primaer geleert (E-38).
     * Ist Primaer leer oder ungueltig, gibt es nichts zu uebernehmen.
     *
     * @param array<string, string> $dbRoh gespeicherte Rohwerte
     * @param string $neuVereinsfarbe1 Formularwert von Vereinsfarbe 1 ('' = nicht gesetzt)
     * @return string|null zu uebernehmender Wert, sonst null
     */
    public static function uebernahmeVereinsfarbe1(array $dbRoh, string $neuVereinsfarbe1): ?string
    {
        return self::uebernahme($dbRoh, $neuVereinsfarbe1, 'vereinsfarbe_1', 'farbe_primaer');
    }

    /**
     * Reine Logik E-37: Uebernahme von Sekundaerfarbe in Vereinsfarbe 2. Gleiche Regel wie E-38 (uebernahme()).
     * @param array<string, string> $dbRoh gespeicherte Rohwerte
     * @param string $neuVereinsfarbe2 Formularwert von Vereinsfarbe 2 ('' = nicht gesetzt)
     * @return string|null zu uebernehmender Wert, sonst null
     */
    public static function uebernahmeVereinsfarbe2(array $dbRoh, string $neuVereinsfarbe2): ?string
    {
        return self::uebernahme($dbRoh, $neuVereinsfarbe2, 'vereinsfarbe_2', 'farbe_sekundaer');
    }

    /**
     * Gemeinsame reine Regel (E-37, E-38): Vereinsfarbe wird aus der bisherigen Spalte uebernommen, nur wenn die
     * gespeicherte Vereinsfarbe leer ist UND das Formularfeld leer bleibt. Die bisherige Spalte muss einen gueltigen
     * gespeicherten Wert haben. Sonst gibt es nichts zu uebernehmen.
     * @param array<string, string> $dbRoh gespeicherte Rohwerte
     * @return string|null zu uebernehmender Wert (kleingeschrieben), sonst null
     */
    public static function uebernahme(array $dbRoh, string $neuZiel, string $ziel, string $alt): ?string
    {
        if (($dbRoh[$ziel] ?? '') !== '' || $neuZiel !== '') {
            return null;
        }
        $wert = (string) ($dbRoh[$alt] ?? '');
        if ($wert === '' || DesignWerte::pruefe([$alt => $wert])['fehler'] !== []) {
            return null;
        }

        return strtolower($wert);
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
     * Reine Logik E-31: Uebernahmen (E-37, E-38). Vorschau und Speichern rufen diese Funktion mit derselben Bedingung auf:
     * Uebernahmen laufen nur, wenn mindestens ein Stilfeld geaendert ist (das Feld design zaehlt nicht).
     * Ohne geaenderte Stilfelder bleiben alle Werte unveraendert.
     *
     * @param array<string, string> $dbRoh gespeicherte Rohwerte
     * @param array<string, string> $neu validierte, vollstaendige neue Stilwerte
     * @param list<string> $vomBenutzer geaenderte Schluessel (inkl. design, falls geaendert)
     * @return array{neu: array<string, string>, vomBenutzer: list<string>, uebernommen: list<string>, geleert: list<string>}
     */
    public static function uebernahmenAnwenden(array $dbRoh, array $neu, array $vomBenutzer): array
    {
        $ergebnis = ['neu' => $neu, 'vomBenutzer' => $vomBenutzer, 'uebernommen' => [], 'geleert' => []];
        if (array_diff($vomBenutzer, [DesignWerte::DESIGN_SCHLUESSEL]) === []) {
            return $ergebnis;
        }
        foreach (self::UEBERNAHMEN as $uebZiel => $uebAlt) {
            $uebernommen = self::uebernahme($dbRoh, (string) ($ergebnis['neu'][$uebZiel] ?? ''), $uebZiel, $uebAlt);
            if ($uebernommen === null) {
                continue;
            }
            $ergebnis['neu'][$uebZiel] = $uebernommen;
            if (!in_array($uebAlt, $ergebnis['vomBenutzer'], true)) {
                $ergebnis['neu'][$uebAlt] = '';
                $ergebnis['geleert'][] = $uebAlt;
            }
            $ergebnis['uebernommen'][] = $uebZiel;
            $ergebnis['vomBenutzer'][] = $uebZiel;
            $ergebnis['vomBenutzer'][] = $uebAlt;
        }
        return $ergebnis;
    }

    /**
     * Stilwerte aus Rohwerten, so wie lade() sie liefert. Fuer den Vergleich in der Vorschau (E-31).
     * @param array<string, string> $roh
     * @return array<string, string>
     */
    public static function stilAusRoh(array $roh): array
    {
        $zeilen = [];
        foreach ($roh as $schluessel => $wert) {
            $zeilen[] = ['schluessel' => (string) $schluessel, 'wert' => (string) $wert];
        }
        return self::vollstaendig($zeilen);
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
        // Vereinsfarben sind optional im Formular: fehlt ein Feld, gilt der gesehene Stand.
        foreach (DesignWerte::VEREINSFARBEN as $schluessel) {
            if (!array_key_exists($schluessel, $eingabe) && array_key_exists($schluessel, $gesehen)) {
                $eingabe[$schluessel] = $gesehen[$schluessel];
            }
        }
        foreach (self::schluessel() as $schluessel) {
            if (!array_key_exists($schluessel, $eingabe)) {
                return self::ergebnis(false, false, [], [self::EINGABE_MELDUNG]);
            }
            if (!array_key_exists($schluessel, $gesehen)) {
                return self::ergebnis(false, false, [], [self::STAND_MELDUNG]);
            }
        }

        // Fehlt design in der Eingabe, bleibt der gespeicherte Wert erhalten (siehe $designFehlt unten).
        $designFehlt = !array_key_exists(DesignWerte::DESIGN_SCHLUESSEL, $eingabe);
        $designEingabe = $designFehlt
            ? ($gesehen[DesignWerte::DESIGN_SCHLUESSEL] ?? '')
            : $eingabe[DesignWerte::DESIGN_SCHLUESSEL];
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

        $neu = DesignWerte::vervollstaendigen($pruefung['werte']);
        $gesehenVoll = DesignWerte::vervollstaendigen($gesehenPruefung['werte']);
        $warnungen = $pruefung['warnungen'];
        $designNeu = $designEingabe;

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
            if ($designFehlt) {
                // Kein design in der Eingabe: der gespeicherte Wert bleibt (Speichern aendert design nicht, E-38).
                $designNeu = $dbDesign;
            }

            $dbMitDesign = $db + [DesignWerte::DESIGN_SCHLUESSEL => $dbDesign];
            $gesehenMitDesign = $gesehenVoll + [DesignWerte::DESIGN_SCHLUESSEL => $designGesehen];
            if (self::konflikte($dbMitDesign, $gesehenMitDesign, $vomBenutzer) !== []) {
                $this->pdo->rollBack();
                return self::ergebnis(false, true, [], [self::KONFLIKT_MELDUNG]);
            }

            // Uebernahmen (E-37, E-38) ueber dieselbe reine Funktion wie die Vorschau (E-31): nur bei geaenderten Stilfeldern.
            $uebernahme = self::uebernahmenAnwenden($dbRoh, $neu, $vomBenutzer);
            $neu = $uebernahme['neu'];
            $geleert = $uebernahme['geleert'];
            $vomBenutzer = array_values(array_unique($uebernahme['vomBenutzer']));

            $designZiel = $designNeu === '' ? null : $designNeu;
            // Zielzustand der Abweichungen relativ zur Basis der Vorlage und der Vereinsfarben (E-34, E-37).
            $overrides = Templates::overrides($designZiel, $neu);

            $upsert = $this->pdo->prepare(
                'INSERT INTO vc_design_werte (verein_id, schluessel, wert) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE wert = VALUES(wert)'
            );
            $protokoll = $this->pdo->prepare(
                'INSERT INTO kern_design_werte_protokoll (verein_id, schluessel, alter_wert, neuer_wert, benutzer, zeitpunkt) VALUES (?, ?, ?, ?, ?, NOW())'
            );

            $geaendert = [];
            if ($designNeu !== $dbDesign) {
                // Templatewechsel (E-34): design wird geschrieben; bestehende Abweichungen bleiben unveraendert.
                $upsert->execute([$vereinId, DesignWerte::DESIGN_SCHLUESSEL, $designNeu]);
                $protokoll->execute([$vereinId, DesignWerte::DESIGN_SCHLUESSEL, $dbDesign, $designNeu, $benutzer]);
                $geaendert[] = DesignWerte::DESIGN_SCHLUESSEL;
            }

            // Geschrieben wird nur, was der Benutzer geaendert hat (oder die Uebernahme betrifft). Unveraenderte
            // Felder bleiben wie gespeichert (E-34), damit ein abgeleiteter Wert nicht als Abweichung festgeschrieben wird.
            foreach (self::schluessel() as $schluessel) {
                if (!in_array($schluessel, $vomBenutzer, true)) {
                    continue;
                }
                if ($db[$schluessel] !== $neu[$schluessel]) {
                    // Die geleerte alte Spalte einer Uebernahme steht schon in der Zeile des Zielfelds (E-38).
                    if (!in_array($schluessel, $geleert, true)) {
                        $rohWert = $dbRoh[$schluessel] ?? null;
                        // Altwert: gespeicherter Rohwert, sonst der angezeigte Wert (Konzept 5.4).
                        $alt = ($rohWert !== null && $rohWert !== '') ? $rohWert : $db[$schluessel];
                        $protokoll->execute([$vereinId, $schluessel, $alt, $neu[$schluessel], $benutzer]);
                    }
                    $geaendert[] = $schluessel;
                }
                // Zielwert: Abweichung vom Startwert der Basis, sonst leer (Marker; vc_admin hat kein DELETE).
                $ziel = $overrides[$schluessel] ?? '';
                if (($dbRoh[$schluessel] ?? '') !== $ziel) {
                    $upsert->execute([$vereinId, $schluessel, $ziel]);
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
     * Zeilen zaehlen nicht als Override. Fehlende Vorlage = DesignWerte::STANDARD.
     *
     * @param list<array<string, mixed>> $zeilen
     * @return array<string, string>
     */
    private static function vollstaendig(array $zeilen): array
    {
        $gespeichert = self::altwerteAbbilden(self::rohZeilen($zeilen));
        $design = self::designAus($gespeichert);
        $overrides = DesignWerte::pruefe(array_intersect_key($gespeichert, DesignWerte::STANDARD))['werte'];

        return Templates::vollstaendig($design === '' ? null : $design, $overrides);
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
