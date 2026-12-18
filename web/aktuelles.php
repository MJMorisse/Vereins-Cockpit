<?php
declare(strict_types=1);

/* Aktuelles: Liste (nur veroeffentlichte Eintraege) und Detailansicht per ?id=. Unbekannte oder unveroeffentlichte id: 404. */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id !== null && $id !== false) {
    $eintrag = kern_aktuelles_einzel_oeffentlich((int) $id);
    if ($eintrag === null) {
        http_response_code(404);
        echo vc_seite_html('aktuelles', 'Aktuelles', $verein, seite_nicht_gefunden_html());
        exit;
    }
    echo vc_seite_html('aktuelles', $eintrag['titel'], $verein, seite_aktuelles_detail_html($eintrag));
    exit;
}

echo vc_seite_html('aktuelles', 'Aktuelles', $verein, seite_aktuelles_liste_html(kern_aktuelles_liste_oeffentlich()));
