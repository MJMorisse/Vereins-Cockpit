<?php
declare(strict_types=1);

// Kern: Pruefregeln und Hash-Erzeugung fuer Adminzugaenge.
// Reine Funktionen, ohne Datenbank. Klartext-Passwoerter werden nicht gespeichert und nicht ausgegeben.

const KERN_ADMIN_PASSWORT_MINDESTLAENGE = 12;
const KERN_ADMIN_BENUTZERNAME_MAXLAENGE = 64;

/**
 * Prueft einen Benutzernamen (nicht leer, hoechstens 64 Zeichen).
 * @return string[] Fehlermeldungen, leer bedeutet gueltig.
 */
function kern_admin_benutzername_pruefen(string $benutzername): array
{
    $fehler = [];
    if (trim($benutzername) === '') {
        $fehler[] = 'Der Benutzername darf nicht leer sein.';
    } elseif (mb_strlen($benutzername, 'UTF-8') > KERN_ADMIN_BENUTZERNAME_MAXLAENGE) {
        $fehler[] = 'Der Benutzername darf höchstens 64 Zeichen lang sein.';
    }
    return $fehler;
}

/**
 * Prueft die Mindestlaenge eines Passworts (in Zeichen).
 * @return string[] Fehlermeldungen, leer bedeutet gueltig.
 */
function kern_admin_passwort_pruefen(string $passwort): array
{
    $fehler = [];
    if (mb_strlen($passwort, 'UTF-8') < KERN_ADMIN_PASSWORT_MINDESTLAENGE) {
        $fehler[] = 'Das Passwort muss mindestens 12 Zeichen lang sein.';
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
