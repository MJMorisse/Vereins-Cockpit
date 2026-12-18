<?php
declare(strict_types=1);

// Kern: Pruefregeln und Hash-Erzeugung fuer Adminzugaenge.
// Reine Funktionen, ohne Datenbank. Klartext-Passwoerter werden nicht gespeichert und nicht ausgegeben.

const KERN_ADMIN_PASSWORT_MINDESTLAENGE = 12;
// bcrypt (PASSWORD_DEFAULT) verarbeitet nur die ersten 72 Bytes. Laengere Passwoerter werden
// deshalb abgelehnt und nicht stillschweigend gekuerzt.
const KERN_ADMIN_PASSWORT_MAXBYTES = 72;
const KERN_ADMIN_BENUTZERNAME_MAXLAENGE = 64;

/**
 * Macht einen Benutzernamen einheitlich: Leerzeichen am Rand entfernen, Kleinbuchstaben.
 * Wird vor Pruefung und Speicherung angewendet, damit z. B. "Anna" als "anna" gilt.
 */
function kern_admin_benutzername_normalisieren(string $benutzername): string
{
    return mb_strtolower(trim($benutzername), 'UTF-8');
}

/**
 * Prueft einen Benutzernamen: nicht leer, hoechstens 64 Zeichen, nur a-z, 0-9, Punkt, Bindestrich, Unterstrich.
 * Prueft die normalisierte Form.
 * @return string[] Fehlermeldungen, leer bedeutet gueltig.
 */
function kern_admin_benutzername_pruefen(string $benutzername): array
{
    $benutzername = kern_admin_benutzername_normalisieren($benutzername);
    $fehler = [];
    if ($benutzername === '') {
        $fehler[] = 'Der Benutzername darf nicht leer sein.';
    } elseif (mb_strlen($benutzername, 'UTF-8') > KERN_ADMIN_BENUTZERNAME_MAXLAENGE) {
        $fehler[] = 'Der Benutzername darf höchstens 64 Zeichen lang sein.';
    } elseif (preg_match('/^[a-z0-9._-]+$/D', $benutzername) !== 1) {
        $fehler[] = 'Der Benutzername darf nur Kleinbuchstaben a bis z, Ziffern 0 bis 9, Punkt, Bindestrich und Unterstrich enthalten.';
    }
    return $fehler;
}

/**
 * Prueft ein Passwort: mindestens 12 Zeichen, hoechstens 72 Bytes.
 * Ein Passwort ueber 72 Bytes wird abgelehnt, nicht gekuerzt.
 * @return string[] Fehlermeldungen, leer bedeutet gueltig.
 */
function kern_admin_passwort_pruefen(string $passwort): array
{
    $fehler = [];
    if (mb_strlen($passwort, 'UTF-8') < KERN_ADMIN_PASSWORT_MINDESTLAENGE) {
        $fehler[] = 'Das Passwort muss mindestens 12 Zeichen lang sein.';
    }
    if (strlen($passwort) > KERN_ADMIN_PASSWORT_MAXBYTES) {
        $fehler[] = 'Das Passwort darf höchstens 72 Bytes lang sein. Umlaute und Sonderzeichen brauchen mehr als ein Byte. Bitte ein kürzeres Passwort wählen; es wird nicht gekürzt.';
    }
    return $fehler;
}

/**
 * Erzeugt den Hash fuer die Speicherung (password_hash, PASSWORD_DEFAULT).
 * Wirft eine Ausnahme, wenn das Passwort die Pruefung nicht besteht.
 */
function kern_admin_passwort_hash(string $passwort): string
{
    $fehler = kern_admin_passwort_pruefen($passwort);
    if ($fehler !== []) {
        throw new InvalidArgumentException(implode(' ', $fehler));
    }
    $hash = password_hash($passwort, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Der Passwort-Hash konnte nicht erzeugt werden.');
    }
    return $hash;
}

/**
 * Prueft ein Passwort gegen einen gespeicherten Hash.
 */
function kern_admin_passwort_pruefen_gegen_hash(string $passwort, string $hash): bool
{
    return password_verify($passwort, $hash);
}
