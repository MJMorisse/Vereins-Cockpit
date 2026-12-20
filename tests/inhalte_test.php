<?php
declare(strict_types=1);

// Tests fuer Kern-Pruefungen (Seitentexte, Aktuelles) und Adminbereich-Logik (Inhalte, Aktuelles).
// Ausfuehrung: php tests/inhalte_test.php
// Keine Datenbank noetig. Schreibversuche ohne Konfiguration muessen sauber fehlschlagen.

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/kern/aktuelles.php';
require_once __DIR__ . '/../web/admin/inhalte_lib.php';
require_once __DIR__ . '/../web/admin/aktuelles_lib.php';
require_once __DIR__ . '/../web/basis/vorlage.php';

$fehlgeschlagen = [];
$anzahl = 0;

function pruefe(string $name, bool $bedingung): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = $name;
    }
}

// Freitext-Bereinigung
pruefe('Freitext: Steuerzeichen entfernt, CRLF vereinheitlicht', kern_freitext_bereinigen("a\x01b\r\nc") === "ab\nc");
pruefe('Freitext: Tab bleibt', kern_freitext_bereinigen("a\tb") === "a\tb");

// Seitentexte: Pflichtfelder und Laenge
$leer = kern_seitentext_pruefen(['titel' => '  ', 'text' => 'x']);
pruefe('Seitentext: leerer Titel abgelehnt', in_array('Titel ist ein Pflichtfeld.', $leer['fehler'], true));
$leerText = kern_seitentext_pruefen(['titel' => 'T', 'text' => '']);
pruefe('Seitentext: leerer Text abgelehnt', in_array('Text ist ein Pflichtfeld.', $leerText['fehler'], true));
pruefe('Seitentext: Titel 201 Zeichen abgelehnt', kern_seitentext_pruefen(['titel' => str_repeat('x', 201), 'text' => 'x'])['fehler'] !== []);
pruefe('Seitentext: Text 20001 Zeichen abgelehnt', kern_seitentext_pruefen(['titel' => 'T', 'text' => str_repeat('x', 20001)])['fehler'] !== []);
$gueltig = kern_seitentext_pruefen(['titel' => 'Impressum', 'text' => "Absatz\n\nWeiter"]);
pruefe('Seitentext: gueltig ohne Fehler', $gueltig['fehler'] === [] && $gueltig['werte']['titel'] === 'Impressum');

// Aenderungen fuer das Protokoll
$aend = kern_seitentext_aenderungen(['titel' => 'A', 'text' => 'T'], ['titel' => 'B', 'text' => 'T']);
pruefe('Protokoll: genau eine Aenderung (titel)', count($aend) === 1 && $aend[0]['feld'] === 'titel' && $aend[0]['alter_wert'] === 'A' && $aend[0]['neuer_wert'] === 'B');
pruefe('Protokoll: ohne Aenderung leer', kern_seitentext_aenderungen(['titel' => 'A', 'text' => 'T'], ['titel' => 'A', 'text' => 'T']) === []);

// Speichern ohne Konfiguration: nicht gespeichert, kein Schreiben
$ohneStand = kern_seitentext_speichern('impressum', ['titel' => 'T', 'text' => 'x'], 'admin', []);
pruefe('Speichern: fehlender Stand wird abgelehnt', $ohneStand['ok'] === false);
$ohneDb = kern_seitentext_speichern('impressum', ['titel' => 'T', 'text' => 'x'], 'admin', ['titel' => 'T', 'text' => 'y']);
pruefe('Speichern ohne DB: nicht gespeichert', $ohneDb['ok'] === false && $ohneDb['fehler'] !== []);

// Aktuelles: Pruefung
$akt = kern_aktuelles_pruefen(['titel' => 'T', 'anreisser' => 'A', 'text' => 'X', 'datum' => '2026-12-18', 'veroeffentlicht' => '1']);
pruefe('Aktuelles: gueltiger Eintrag ohne Fehler', $akt['fehler'] === [] && $akt['werte']['veroeffentlicht'] === 1);
pruefe('Aktuelles: unveroeffentlicht ist Standard 0', kern_aktuelles_pruefen(['titel' => 'T', 'anreisser' => 'A', 'text' => 'X', 'datum' => '2026-12-18'])['werte']['veroeffentlicht'] === 0);
pruefe('Aktuelles: Datum 30. Februar abgelehnt', kern_aktuelles_pruefen(['titel' => 'T', 'anreisser' => 'A', 'text' => 'X', 'datum' => '2026-02-30'])['fehler'] !== []);
pruefe('Aktuelles: Datum deutsch abgelehnt', kern_aktuelles_pruefen(['titel' => 'T', 'anreisser' => 'A', 'text' => 'X', 'datum' => '18.12.2026'])['fehler'] !== []);
pruefe('Aktuelles: Anreisser Pflicht', in_array('Anreißer ist ein Pflichtfeld.', kern_aktuelles_pruefen(['titel' => 'T', 'anreisser' => '', 'text' => 'X', 'datum' => '2026-12-18'])['fehler'], true));
pruefe('Aktuelles: Speichern ohne DB nicht gespeichert', kern_aktuelles_speichern(null, ['titel' => 'T', 'anreisser' => 'A', 'text' => 'X', 'datum' => '2026-12-18'])['ok'] === false);

// Adminbereich Inhalte: Ablauf
$speichernOk = static fn(string $s, array $w, string $b, array $st): array => ['ok' => true, 'fehler' => []];
$speichernKonflikt = static fn(string $s, array $w, string $b, array $st): array => ['ok' => false, 'konflikt' => true, 'fehler' => ['Konflikt'], 'alt' => ['titel' => 'Neu', 'text' => 'Neu']];
$stand = ['stand_titel' => 'Alt', 'stand_text' => 'Alt'];

$ok = inhalte_post_verarbeiten('impressum', ['titel' => 'Neu', 'text' => 'Text'] + $stand, 'admin', $speichernOk);
pruefe('Inhalte: gespeichert bei Erfolg', $ok['gespeichert'] === true);
$leerPost = inhalte_post_verarbeiten('impressum', ['titel' => '', 'text' => 'Text'] + $stand, 'admin', $speichernOk);
pruefe('Inhalte: Pflichtfeld leer => nicht gespeichert', $leerPost['gespeichert'] === false && $leerPost['meldungen'] !== []);
$keinStand = inhalte_post_verarbeiten('impressum', ['titel' => 'Neu', 'text' => 'Text'], 'admin', $speichernOk);
pruefe('Inhalte: fehlender Stand => nicht gespeichert', $keinStand['gespeichert'] === false);
$keineAenderung = inhalte_post_verarbeiten('impressum', ['titel' => 'Alt', 'text' => 'Alt'] + $stand, 'admin', $speichernOk);
pruefe('Inhalte: ohne Aenderung nicht gespeichert', $keineAenderung['gespeichert'] === false);
$konflikt = inhalte_post_verarbeiten('impressum', ['titel' => 'Mein', 'text' => 'Text'] + $stand, 'admin', $speichernKonflikt);
pruefe('Inhalte: Konflikt => nicht gespeichert, Stand aktualisiert', $konflikt['gespeichert'] === false && $konflikt['stand']['titel'] === 'Neu' && $konflikt['werte']['titel'] === 'Mein');

// Adminbereich Inhalte: Formular maskiert, Status sichtbar, Pflichtfelder markiert
$form = inhalte_formular_html('impressum', ['titel' => '"><script>x</script>', 'text' => 'T'], ['titel' => 'a', 'text' => 'b'], 'tok', true, []);
pruefe('Inhalte-Formular: Titel maskiert', !str_contains($form, '<script>x') && str_contains($form, '&lt;script&gt;'));
pruefe('Inhalte-Formular: Status gespeichert', str_contains($form, 'Status: gespeichert.'));
pruefe('Inhalte-Formular: Status nicht gespeichert', str_contains(inhalte_formular_html('impressum', [], [], 'tok', false, []), 'Status: nicht gespeichert.'));
pruefe('Inhalte-Formular: Pflichtfelder', substr_count($form, ' required') >= 2);

// Adminbereich Aktuelles: Eingabe und Ausgabe
$post = aktuelles_werte_aus_post(['titel' => 'T', 'datum' => '2026-12-18', 'veroeffentlicht' => '1']);
pruefe('Aktuelles-Admin: Checkbox gesetzt => 1', $post['veroeffentlicht'] === 1);
pruefe('Aktuelles-Admin: Checkbox fehlt => 0', aktuelles_werte_aus_post([])['veroeffentlicht'] === 0);
pruefe('Aktuelles-Admin: Eingabe kein Text => leer', aktuelles_werte_aus_post(['titel' => ['array']])['titel'] === '');
$af = aktuelles_formular_html(['titel' => '<i>x</i>', 'datum' => '2026-12-18', 'anreisser' => '', 'text' => '', 'veroeffentlicht' => 1], 3, 'tok', []);
pruefe('Aktuelles-Admin: Formular maskiert', !str_contains($af, '<i>x</i>') && str_contains($af, '&lt;i&gt;x&lt;/i&gt;'));
pruefe('Aktuelles-Admin: Veroeffentlicht vorbelegt', str_contains($af, 'checked'));
pruefe('Aktuelles-Admin: leere Liste', str_contains(aktuelles_liste_html([], 'tok'), 'Noch keine'));
$al = aktuelles_liste_html([['id' => 2, 'titel' => '<b>t</b>', 'datum' => '2026-12-18', 'veroeffentlicht' => 0]], 'tok');
pruefe('Aktuelles-Admin: Liste maskiert und Status', !str_contains($al, '<b>t</b>') && str_contains($al, 'nicht veröffentlicht'));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
