<?php
declare(strict_types=1);

/* Impressum: Text aus der Datenbank (kern_seitentexte). Ohne DB-Text: sichtbarer Hinweis. Keine Rechtstexte im Code. */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
$alle = kern_seitentexte_lesen();
$e = ($alle ?? [])['impressum'] ?? null;
$h1 = $e !== null && trim($e['titel']) !== '' ? $e['titel'] : 'Impressum';
echo vc_seite_html('impressum', $h1, $verein, seite_text_inhalt_html($e, $alle === null));
