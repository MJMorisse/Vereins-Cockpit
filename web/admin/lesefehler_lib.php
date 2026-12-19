<?php
declare(strict_types=1);

// Lesefehler im Adminbereich (Asana P1-02, Konzept Abschnitt 9, Eintrag "Konfiguration pro Umgebung", 18.12.2026).
// Ist die Datenbank beim Lesen nicht erreichbar, bleibt das Formular sichtbar. Beim Speichern wird
// diese Meldung ausgegeben; es wird weder gespeichert noch ueberschrieben.
// Die Kern-Schnittstelle liefert dafuer null (kern_vereinsdaten_lesen_status()).
require_once __DIR__ . '/../kern/vereinsdaten.php';

// Wortlaut laut Konzept Abschnitt 9 (Stammdaten beim Speichern bei Lesefehler).
const ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH = 'Die Vereinsdaten konnten nicht gespeichert werden.';
