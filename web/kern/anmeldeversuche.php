<?php
declare(strict_types=1);

// Kern: Schnittstelle fuer Anmeldeversuche (Ratenbremse des Adminbereichs).
// Eigentuemer: Kern (Konzept Abschnitt 4). Hier steht das einzige SQL auf kern_admin_anmeldeversuche.
// Die Entscheidungslogik ist rein; der Speicher wird injiziert, damit die Tests ohne Datenbank laufen.
// Direktaufruf dieser Datei ist nicht vorgesehen. Beim Laden wird keine Datenbankverbindung geoeffnet.

if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

const KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX = 5;
const KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN = 900; // 15 Minuten

/** Speicher fuer Anmeldeversuche. Datenbank-Implementierung: KernAnmeldeversucheTabelle. Tests nutzen eine Attrappe. */
interface KernAnmeldeversucheSpeicher
{
    /**
     * Liefert die juengsten Versuche eines Benutzernamens, neueste zuerst, hoechstens $anzahl Zeilen.
     * Zeilen haben die Schluessel erfolgreich (0 oder 1) und zeitpunkt (Text).
     *
     * @return list<array<string,mixed>>
     */
    public function letzte(string $benutzername, int $anzahl): array;

    /** Traegt einen Versuch ein (erfolgreich oder nicht). */
    public function eintragen(string $benutzername, bool $erfolgreich, int $jetzt): void;
}

/** Datenbank-Implementierung des Speichers. Einziges SQL auf kern_admin_anmeldeversuche. */
final class KernAnmeldeversucheTabelle implements KernAnmeldeversucheSpeicher
{
    public function __construct(private PDO $pdo)
    {
    }

    public function letzte(string $benutzername, int $anzahl): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT erfolgreich, zeitpunkt FROM kern_admin_anmeldeversuche WHERE benutzername = ? ORDER BY id DESC LIMIT '
            . max(1, $anzahl)
        );
        $stmt->execute([$benutzername]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function eintragen(string $benutzername, bool $erfolgreich, int $jetzt): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO kern_admin_anmeldeversuche (benutzername, erfolgreich, zeitpunkt) VALUES (?, ?, ?)'
        );
        $stmt->execute([$benutzername, $erfolgreich ? 1 : 0, date('Y-m-d H:i:s', $jetzt)]);
    }
}

/**
 * Wertet die Versuchszeilen aus. Reine Funktion, keine Datenbank.
 * Erwartet die Zeilen neueste zuerst und gibt sie aelteste zuerst zurueck.
 * Ein nicht lesbarer Zeitstempel wirft PDOException. Der Anmeldeablauf behandelt das wie einen Datenbankfehler:
 * Meldung "nicht verfuegbar", keine Sperre.
 *
 * @param list<array<string,mixed>> $zeilen
 * @return list<array{erfolgreich:bool,zeit:int}>
 * @throws PDOException bei unlesbarem Zeitstempel
 */
function kern_anmeldeversuche_verlauf_aus_zeilen(array $zeilen): array
{
    $verlauf = [];
    foreach (array_reverse($zeilen) as $zeile) {
        $zeit = strtotime((string) ($zeile['zeitpunkt'] ?? ''));
        if ($zeit === false) {
            throw new PDOException('Zeitstempel in den Anmeldeversuchen ist nicht lesbar.');
        }
        $verlauf[] = ['erfolgreich' => ((int) ($zeile['erfolgreich'] ?? 0)) === 1, 'zeit' => $zeit];
    }
    return $verlauf;
}

/**
 * Sperrentscheidung auf dem Verlauf (aelteste zuerst). Reine Funktion, Zeit als Unix-Sekunden.
 * Zaehlt die Fehlversuche nach dem letzten Erfolg. Abgewiesene Versuche werden nicht gespeichert.
 *
 * @param list<array{erfolgreich:bool,zeit:int}> $verlauf
 */
function kern_anmeldeversuche_sperre_aus_verlauf(array $verlauf, int $jetzt): bool
{
    $fehlzeiten = [];
    for ($i = count($verlauf) - 1; $i >= 0; $i--) {
        if ($verlauf[$i]['erfolgreich']) {
            break;
        }
        $fehlzeiten[] = $verlauf[$i]['zeit'];
    }
    return kern_anmeldeversuche_sperre_aktiv($fehlzeiten, $jetzt);
}

/**
 * Kern der Sperrlogik auf den Fehlzeiten nach dem letzten Erfolg. Reine Funktion.
 * Gesperrt, wenn die letzten KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX Fehlversuche innerhalb von
 * KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN liegen. Die Sperre endet genau KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN
 * nach dem fuenften (juengsten ausloesenden) Fehlversuch.
 *
 * @param list<int> $fehlzeiten Zeitpunkte der Fehlversuche nach dem letzten Erfolg (beliebige Reihenfolge)
 */
function kern_anmeldeversuche_sperre_aktiv(array $fehlzeiten, int $jetzt): bool
{
    sort($fehlzeiten, SORT_NUMERIC);
    $anzahl = count($fehlzeiten);
    if ($anzahl < KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX) {
        return false;
    }
    $ausloeser = $fehlzeiten[$anzahl - 1];
    $erster = $fehlzeiten[$anzahl - KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX];
    if ($ausloeser - $erster > KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN) {
        return false;
    }
    return $jetzt < $ausloeser + KERN_ANMELDEVERSUCHE_SPERRE_SEKUNDEN;
}

/**
 * Schnittstelle PRUEFEN: ist der Benutzername gesperrt? Liest nur, schreibt nichts.
 * Wirft PDOException bei unlesbarem Zeitstempel.
 */
function kern_anmeldeversuche_pruefen(KernAnmeldeversucheSpeicher $speicher, string $benutzername, int $jetzt): bool
{
    $zeilen = $speicher->letzte($benutzername, KERN_ANMELDEVERSUCHE_FEHLVERSUCHE_MAX);
    return kern_anmeldeversuche_sperre_aus_verlauf(kern_anmeldeversuche_verlauf_aus_zeilen($zeilen), $jetzt);
}

/**
 * Schnittstelle EINTRAGEN: traegt einen Versuch ein (erfolgreich oder Fehlversuch).
 * Der Aufrufer ruft diese Funktion nur fuer Versuche auf, die nicht gesperrt abgewiesen werden.
 */
function kern_anmeldeversuche_eintragen(KernAnmeldeversucheSpeicher $speicher, string $benutzername, bool $erfolgreich, int $jetzt): void
{
    $speicher->eintragen($benutzername, $erfolgreich, $jetzt);
}
