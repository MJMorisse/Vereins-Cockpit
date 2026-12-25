<?php
declare(strict_types=1);

// Kern: Pruefung bei jeder Anfrage, ob ein Adminkonto noch aktiv ist (M2-02 Korrektur 3, Konzept Abschnitt 5),
// und Lesen von Rolle und Anmeldedaten (M2-06, Konzept Abschnitt 5.2: das SQL steht im Kern, nicht in web/admin/).
// Nur lesend. Verbindung ueber kern_benutzer_pdo() aus web/kern/benutzer.php (vc_admin, admin-db.env).
// Direktaufruf ist nicht vorgesehen; die Datei wird von web/admin/anmeldung_lib.php eingebunden.

require_once __DIR__ . '/benutzer.php';

const KERN_KONTO_AKTIV_SQL = 'SELECT aktiv FROM kern_admin_benutzer WHERE benutzername = ? LIMIT 1';
const KERN_KONTO_STATUS_SQL = 'SELECT aktiv, rolle FROM kern_admin_benutzer WHERE benutzername = ? LIMIT 1';
const KERN_KONTO_ANMELDUNG_SQL = 'SELECT id, benutzername, passwort_hash, aktiv, rolle FROM kern_admin_benutzer WHERE benutzername = ? LIMIT 1';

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

/*
 * Liefert Aktivstatus und Rolle eines Kontos in einer Abfrage (M2-06).
 * Rueckgabe: ['aktiv' => bool, 'rolle' => string|null], bei fehlendem Konto ['aktiv' => false, 'rolle' => null],
 * bei Lesefehler null. Der Benutzername wird wie bei der Anmeldung normalisiert. Keine Ausgabe.
 * $verbindung: nur fuer Tests.
 *
 * @return array{aktiv:bool,rolle:?string}|null
 */
function kern_admin_konto_status(string $benutzername, ?callable $verbindung = null): ?array
{
    try {
        $pdo = kern_benutzer_pdo($verbindung);
        $stmt = $pdo->prepare(KERN_KONTO_STATUS_SQL);
        $stmt->execute([kern_admin_benutzername_normalisieren($benutzername)]);
        $zeile = $stmt->fetch();
        if ($zeile === false) {
            return ['aktiv' => false, 'rolle' => null];
        }
        $rolle = $zeile['rolle'] ?? null;
        return [
            'aktiv' => (int) $zeile['aktiv'] === 1,
            'rolle' => is_string($rolle) ? $rolle : null,
        ];
    } catch (Throwable $e) {
        error_log('VC Kern Sitzungspruefung: ' . get_class($e));
        return null;
    }
}

/*
 * Liest die Anmeldedaten eines Kontos fuer die Anmeldung (M2-06). Nur lesend, ueber die uebergebene Verbindung.
 * Rueckgabe: Zeile mit id, benutzername, passwort_hash, aktiv, rolle oder null (kein Konto).
 * Wirft PDOException bei Abfragefehler; der Aufrufer (web/admin/login.php) meldet generisch.
 *
 * @return array<string,mixed>|null
 */
function kern_admin_anmeldekonto_lesen(PDO $pdo, string $benutzername): ?array
{
    $stmt = $pdo->prepare(KERN_KONTO_ANMELDUNG_SQL);
    $stmt->execute([$benutzername]);
    $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
    return $zeile === false ? null : $zeile;
}
