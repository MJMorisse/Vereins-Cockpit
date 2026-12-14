<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern.
 * Schnittstelle fuer Vereinsangaben (Tabelle kern_vereinsdaten, Schema: db/migrations/0001_vereinsdaten.sql).
 * Dies ist die einzige Stelle mit SQL auf kern_vereinsdaten. Bausteine und Seiten lesen ueber
 * kern_vereinsdaten_lesen() und greifen nicht selbst auf die Tabelle zu.
 * Konzept: Abschnitt 4 (Besitzer der Datentypen) und Abschnitt 6.4 (Bausteine lesen ueber die Schnittstelle des Besitzers).
 * Zugangsdaten: /etc/vc/web-db.env (nicht im Code). Nur lesender Zugriff (SELECT).
 */

/* Whitelist: nur diese Schluessel duerfen gelesen werden. Alle anderen werden verworfen. */
const KERN_VEREINSDATEN_ERLAUBT = ['name', 'logo_pfad', 'kontakt_email', 'kontakt_telefon'];

/*
 * Liefert die Werte der angefragten Schluessel als Array schluessel => wert.
 * Fehler (Datei fehlt, pdo_mysql fehlt, Datenbank nicht erreichbar) werden ins error_log geschrieben,
 * die Funktion liefert dann ein leeres Array.
 */
function kern_vereinsdaten_lesen(array $schluessel): array
{
    $angefragt = [];
    foreach ($schluessel as $s) {
        if (is_string($s) && in_array($s, KERN_VEREINSDATEN_ERLAUBT, true) && !in_array($s, $angefragt, true)) {
            $angefragt[] = $s;
        }
    }
    if ($angefragt === []) {
        return [];
    }

    if (!extension_loaded('pdo_mysql')) {
        error_log('VC Kern Vereinsdaten: Extension pdo_mysql fehlt, leeres Ergebnis.');
        return [];
    }

    $cfg = @parse_ini_file('/etc/vc/web-db.env');
    if ($cfg === false) {
        error_log('VC Kern Vereinsdaten: /etc/vc/web-db.env nicht lesbar, leeres Ergebnis.');
        return [];
    }

    try {
        $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost')
             . ';dbname=' . ($cfg['DB_NAME'] ?? '')
             . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $platzhalter = implode(', ', array_fill(0, count($angefragt), '?'));
        $stmt = $pdo->prepare("SELECT schluessel, wert FROM kern_vereinsdaten WHERE schluessel IN ($platzhalter)");
        $stmt->execute($angefragt);

        $ergebnis = [];
        foreach ($stmt->fetchAll() as $zeile) {
            if (in_array($zeile['schluessel'], KERN_VEREINSDATEN_ERLAUBT, true)) {
                $ergebnis[$zeile['schluessel']] = (string) $zeile['wert'];
            }
        }
        return $ergebnis;
    } catch (Throwable $e) {
        error_log('VC Kern Vereinsdaten DB-Fehler: ' . $e->getMessage());
        return [];
    }
}
