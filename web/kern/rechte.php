<?php
declare(strict_types=1);

// Rechte im Adminbereich (M2-07, Koordinator-Entscheidung 24.12.2026, Start: Rolle admin).
// Zentrale Pruefung fuer alle Adminseiten. Reine Regeln: keine Datenbank, kein SQL, keine Sitzung.
// Die Rolle eines Kontos liest web/kern/konto_aktiv.php (kern_admin_konto_status()); aufgerufen wird die Pruefung
// aus web/admin/anmeldung_lib.php (vc_admin_angemeldet()).
// Nicht gebaut (Fachentscheidung, spaeter): Rechte-Matrix je Bereich und Aktion, Rechte je Verein,
// Protokoll verweigerter Zugriffe (betrifft Personendaten und das Eigentuemer-Register).

// Rechte. Start: nur admin.
const VC_RECHTE = ['admin'];

// Rolle => Rechte. Start: die Rolle admin hat das Recht admin.
const VC_ROLLEN_RECHTE = [
    'admin' => ['admin'],
];

// Adminseite => benoetigtes Recht. null = ohne Anmeldung (Anmeldung und Abmeldung).
// Eine Seite, die hier nicht steht, ist gesperrt (Standard ist sicher).
const VC_SEITEN_RECHTE = [
    'login.php' => null,
    'logout.php' => null,
    'index.php' => 'admin',
    'stammdaten.php' => 'admin',
    'logo.php' => 'admin',
    'inhalte.php' => 'admin',
    'aktuelles.php' => 'admin',
    'personen.php' => 'admin',
    'mannschaften.php' => 'admin',
    'trainingszeiten.php' => 'admin',
    'benutzer.php' => 'admin',
    'protokoll.php' => 'admin',
    'designwerte.php' => 'admin',
    'setup.php' => 'admin',
];

// Aktion innerhalb einer Seite (Schaltflaeche) => benoetigtes Recht.
const VC_AKTIONEN_RECHTE = [
    'modul_schalten' => 'admin',
];

/** Hat die Rolle das Recht? Unbekannte oder fehlende Rolle hat kein Recht. */
function kern_recht_rolle_hat(?string $rolle, string $recht): bool
{
    if ($rolle === null || !isset(VC_ROLLEN_RECHTE[$rolle])) {
        return false;
    }
    return in_array($recht, VC_ROLLEN_RECHTE[$rolle], true);
}

/** Darf die Rolle diese Adminseite sehen? Nicht gelistete Seiten sind gesperrt. */
function kern_recht_seite_erlaubt(string $seite, ?string $rolle): bool
{
    if (!array_key_exists($seite, VC_SEITEN_RECHTE)) {
        return false;
    }
    $recht = VC_SEITEN_RECHTE[$seite];
    if ($recht === null) {
        return true;
    }
    return kern_recht_rolle_hat($rolle, $recht);
}

/** Darf die Rolle diese Aktion (Schaltflaeche) ausloesen? Unbekannte Aktionen sind gesperrt. */
function kern_recht_aktion_erlaubt(string $aktion, ?string $rolle): bool
{
    if (!array_key_exists($aktion, VC_AKTIONEN_RECHTE)) {
        return false;
    }
    return kern_recht_rolle_hat($rolle, VC_AKTIONEN_RECHTE[$aktion]);
}

/**
 * Menue: gibt nur die Punkte zurueck, deren Seite die Rolle sehen darf. Reihenfolge bleibt erhalten.
 * Jeder Punkt ist ein Array mit dem Schluessel 'seite'.
 *
 * @param list<array<string,mixed>> $eintraege
 * @return list<array<string,mixed>>
 */
function kern_recht_menue(array $eintraege, ?string $rolle): array
{
    $erlaubt = [];
    foreach ($eintraege as $eintrag) {
        $seite = $eintrag['seite'] ?? null;
        if (is_string($seite) && kern_recht_seite_erlaubt($seite, $rolle)) {
            $erlaubt[] = $eintrag;
        }
    }
    return $erlaubt;
}

/**
 * Zentrale Pruefung zu Beginn einer Adminseite. Ohne Recht: 403 ohne Inhalt, die Ausgabe endet hier.
 */
function kern_recht_seite_pruefen(string $seite, ?string $rolle): void
{
    if (kern_recht_seite_erlaubt($seite, $rolle)) {
        return;
    }
    http_response_code(403);
    exit;
}
