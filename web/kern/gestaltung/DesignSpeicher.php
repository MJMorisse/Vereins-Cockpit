<?php
declare(strict_types=1);

require_once __DIR__ . '/DesignWerte.php';

/**
 * Speichert und liest Designwerte pro Verein in der Tabelle vc_design_werte
 * (siehe schema.sql). Eigentümer der Daten ist der Kern (Konzept, Abschnitt 4).
 *
 * Alle Zugriffe sind an die verein_id gebunden und nutzen Prepared Statements.
 */
final class DesignSpeicher
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Liefert die vollständigen, validierten Werte eines Vereins.
     * Fehlende Schlüssel werden mit den Standardwerten ergänzt.
     *
     * @return array<string, string>
     */
    public function lade(int $vereinId): array
    {
        $this->pruefeVereinId($vereinId);

        $stmt = $this->pdo->prepare(
            'SELECT schluessel, wert FROM vc_design_werte WHERE verein_id = :verein'
        );
        $stmt->execute(['verein' => $vereinId]);

        $gespeichert = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $gespeichert[(string) $zeile['schluessel']] = (string) $zeile['wert'];
        }

        $ergebnis = DesignWerte::pruefe($gespeichert);

        return DesignWerte::vervollstaendigen($ergebnis['werte']);
    }

    /**
     * Speichert die übergebenen Werte. Ungültige Eingaben werden vollständig abgelehnt,
     * nichts wird dann geschrieben.
     *
     * Kontrastwarnungen verhindern das Speichern nicht. Sie werden zurückgegeben,
     * damit der Adminbereich sie anzeigen kann.
     *
     * @param array<string, mixed> $werte
     * @return array<string, string> Kontrastwarnungen je Farbpaar (leer, wenn alles ausreicht)
     * @throws InvalidArgumentException bei ungültigen Werten
     */
    public function speichere(int $vereinId, array $werte): array
    {
        $this->pruefeVereinId($vereinId);

        $ergebnis = DesignWerte::pruefe($werte);
        if ($ergebnis['fehler'] !== []) {
            throw new InvalidArgumentException(
                'Ungültige Designwerte: ' . implode(', ', array_keys($ergebnis['fehler']))
            );
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO vc_design_werte (verein_id, schluessel, wert)
             VALUES (:verein, :schluessel, :wert)
             ON DUPLICATE KEY UPDATE wert = VALUES(wert)'
        );

        $this->pdo->beginTransaction();
        try {
            foreach ($ergebnis['werte'] as $schluessel => $wert) {
                $stmt->execute([
                    'verein' => $vereinId,
                    'schluessel' => $schluessel,
                    'wert' => $wert,
                ]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $ergebnis['warnungen'];
    }

    private function pruefeVereinId(int $vereinId): void
    {
        if ($vereinId < 1) {
            throw new InvalidArgumentException('Ungültige Verein-ID.');
        }
    }
}
