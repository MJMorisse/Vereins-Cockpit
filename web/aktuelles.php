<?php
declare(strict_types=1);

/* Aktuelles: Liste (nur veroeffentlichte Eintraege) und Detailansicht per ?id=. Unbekannte oder unveroeffentlichte id: 404. Lesefehler: 503 mit eigener Meldung, nie 404. */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id !== null && $id !== false) {
    $ergebnis = kern_aktuelles_einzel_oeffentlich((int) $id);
    if ($ergebnis['status'] === 'lesefehler') {
        http_response_code(503);
        echo vc_seite_html('aktuelles', 'Aktuelles', $verein, seite_lesefehler_html());
        exit;
    }
    if ($ergebnis['status'] === 'nicht_gefunden') {
        http_response_code(404);
        echo vc_seite_html('aktuelles', 'Aktuelles', $verein, seite_nicht_gefunden_html());
        exit;
    }
    $eintrag = $ergebnis['eintrag'];
    echo vc_seite_html('aktuelles', $eintrag['titel'], $verein, seite_aktuelles_detail_html($eintrag));
    exit;
}

echo vc_seite_html('aktuelles', 'Aktuelles', $verein, seite_aktuelles_liste_html(kern_aktuelles_liste_oeffentlich()));
