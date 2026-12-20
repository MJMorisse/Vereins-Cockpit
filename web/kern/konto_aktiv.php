<?php
declare(strict_types=1);

// Kern: Pruefung bei jeder Anfrage, ob ein Adminkonto noch aktiv ist (M2-02 Korrektur 3, Konzept Abschnitt 5).
// Nur lesend. Verbindung ueber kern_benutzer_pdo() aus web/kern/benutzer.php (vc_admin, admin-db.env).
// Direktaufruf ist nicht vorgesehen; die Datei wird von web/admin/anmeldung_lib.php eingebunden.

require_once __DIR__ . '/benutzer.php';

const KERN_KONTO_AKTIV_SQL = 'SELECT aktiv FROM kern_admin_benutzer WHERE benutzername = ? LIMIT 1';

/*
 * Liefert true (Konto vorhanden und aktiv), false (deaktiviert oder nicht vorhanden) oder null (Lesefehler).
 * Der Benutzername wird wie bei der Anmeldung normalisiert. Keine Ausgabe, Fehler nur als Protokollzeile ohne Werte.
 * $verbindung: nur fuer Tests.
 */
function kern_admin_konto_aktiv(string $benutzername, ?callable $verbindung = null): ?bool
{
    try {
        $pdo = kern_benutzer_pdo($verbindung);
        $stmt = $pdo->prepare(KERN_KONTO_AKTIV_SQL);
        $stmt->execute([kern_admin_benutzername_normalisieren($benutzername)]);
        $zeile = $stmt->fetch();
        if ($zeile === false) {
            return false;
        }
        return (int) $zeile['aktiv'] === 1;
    } catch (Throwable $e) {
        error_log('VC Kern Sitzungspruefung: ' . get_class($e));
        return null;
    }
}
