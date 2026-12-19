<?php
declare(strict_types=1);

// Lesefehler im Adminbereich (Asana P1-02): Ist die Datenbank beim Laden nicht erreichbar,
// zeigt das Formular keine leeren Felder und kann nicht gespeichert werden.
// Die Kern-Schnittstelle liefert dafuer null (kern_vereinsdaten_lesen_status()).
require_once __DIR__ . '/../kern/vereinsdaten.php';

// Wortlaut ist ein Vorschlag (nicht im Konzept festgelegt), siehe Pull Request.
const ADMIN_MELDUNG_DB_NICHT_VERFUEGBAR = 'Die Vereinsdaten sind derzeit nicht verfügbar. Es können keine Angaben angezeigt oder gespeichert werden. Bitte versuchen Sie es später erneut.';

/** HTML der Meldung bei Lesefehler. Keine Verbindungsdetails, kein Formular. */
function admin_lesefehler_html(): string
{
    return '<p>' . htmlspecialchars(ADMIN_MELDUNG_DB_NICHT_VERFUEGBAR, ENT_QUOTES, 'UTF-8') . "</p>\n";
}
