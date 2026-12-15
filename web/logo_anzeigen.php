<?php
declare(strict_types=1);

/*
 * Liefert das Vereinslogo aus dem Upload-Ordner ausserhalb des Webroots.
 * Der Inhaltstyp wird aus der geprueften Endung gesetzt, nie aus dem Dateinamen des Benutzers.
 * Ohne gueltiges Logo: 404.
 */
require_once __DIR__ . '/kern/logo.php';

$vd = kern_vereinsdaten_lesen(['logo_pfad']);
$pfad = kern_logo_datei_pfad((string) ($vd['logo_pfad'] ?? ''));
if ($pfad === null) {
    http_response_code(404);
    exit;
}

$endung = strtolower(pathinfo($pfad, PATHINFO_EXTENSION));
header('Content-Type: ' . kern_logo_mime($endung));
header('Content-Length: ' . (string) filesize($pfad));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline');
header('Cache-Control: public, max-age=300');
readfile($pfad);
