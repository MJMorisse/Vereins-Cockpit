<?php
declare(strict_types=1);

/*
 * Startseite. Ausgabe ueber die gemeinsame Vorlage (basis/vorlage.php).
 * Vereinsangaben, Aktuelles und Mannschaften kommen ueber die Kern-Schnittstellen. Diese Seite fuehrt kein eigenes SQL aus.
 * Bei DB-Fehler zeigt sie den Platzhalter "Ihr Verein" (vc_vereinsangaben).
 */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
echo vc_seite_html('start', $verein['name'], $verein, seite_start_inhalt_html(kern_aktuelles_liste_oeffentlich(), kern_mannschaften_liste_oeffentlich()));
