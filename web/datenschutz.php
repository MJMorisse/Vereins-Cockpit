<?php
declare(strict_types=1);

/* Datenschutz: Text aus der Datenbank (kern_seitentexte). Ohne DB-Text: sichtbarer Hinweis. Keine Rechtstexte im Code. */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
$alle = kern_seitentexte_lesen();
$e = ($alle ?? [])['datenschutz'] ?? null;
$h1 = $e !== null && trim($e['titel']) !== '' ? $e['titel'] : 'Datenschutz';
echo vc_seite_html('datenschutz', $h1, $verein, seite_text_inhalt_html($e, $alle === null));
