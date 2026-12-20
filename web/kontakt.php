<?php
declare(strict_types=1);

/* Kontakt: Einleitung aus den Seitentexten, Name, E-Mail, Telefon und Logo aus den Vereinsangaben. Kein Kontaktformular.
 * Lesefehler getrennt: Seitentexte (Einleitung) und Vereinsangaben (E-Mail, Telefon). Fehlende Angaben sind "nicht angegeben". */
require_once __DIR__ . '/basis/vorlage.php';
require_once __DIR__ . '/basis/seiten.php';

$verein = vc_vereinsangaben();
$vereinsLesefehler = kern_vereinsdaten_lesen_status(['kontakt_email', 'kontakt_telefon']) === null;
$alle = kern_seitentexte_lesen();
$e = ($alle ?? [])['kontakt'] ?? null;
$h1 = $e !== null && trim($e['titel']) !== '' ? $e['titel'] : 'Kontakt';
echo vc_seite_html('kontakt', $h1, $verein, seite_kontakt_inhalt_html($e, $verein, $alle === null, $vereinsLesefehler));
