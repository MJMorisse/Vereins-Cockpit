<?php
declare(strict_types=1);

// Tests fuer die Modulschnittstelle (Asana M2-05, Konzept Abschnitt 3 und 9).
// Ausfuehrung: php tests/modul_schnittstelle_test.php
// Keine Datenbank noetig: geprueft werden die reinen Funktionen in web/kern/module.php.
// Ablauf: Wegwerf-Modul registrieren, aktivieren, aufrufen (Zugriffscode und Menue), deaktivieren, entfernen.
// Danach: zwei Module gleichzeitig aktiv, und Kollisionen (Kennung, Menue-ID, Seite, Tabelle, Recht, Kern).
// Quelltext-Pruefung von web/admin/index.php und web/kern/module.php (CSRF, kein SQL, Kern-Funktion), ebenfalls ohne Datenbank.
// Nicht geprueft hier: der echte HTTP-403 (vc_modul_seite_schuetzen) und die Anzeige im Browser.

require_once __DIR__ . '/../web/basis/vorlage.php';
require_once __DIR__ . '/../web/kern/module.php';

$fehlgeschlagen = [];
$anzahl = 0;

function modul_pruefe(string $name, bool $bedingung): void
{
    global $fehlgeschlagen, $anzahl;
    $anzahl++;
    if (!$bedingung) {
        $fehlgeschlagen[] = $name;
    }
}

/* Wirft der Aufruf eine InvalidArgumentException? */
function modul_wirft(callable $aufruf): bool
{
    try {
        $aufruf();
    } catch (InvalidArgumentException $e) {
        return true;
    }
    return false;
}

function modul_ids_im_menue(array $menue): array
{
    return array_map(static fn (array $e): string => (string) $e['id'], $menue);
}

function modul_bauen(string $id, string $menueId, string $ziel, string $tabelle, string $recht): array
{
    return [
        'id' => $id,
        'name' => ucfirst($id) . ' (Test)',
        'menue' => [['id' => $menueId, 'text' => ucfirst($menueId), 'ziel' => $ziel]],
        'rechte' => [$recht],
        'tabellen' => [$tabelle],
        'einstellungen' => [$id . '_hinweis'],
    ];
}

$kern = VC_MENUE;
$wegwerf = modul_bauen('wegwerf', 'wegwerf', 'wegwerf.php', 'mod_wegwerf_eintraege', 'wegwerf_lesen');
$alpha = modul_bauen('alpha', 'alpha', 'alpha.php', 'mod_alpha_eintraege', 'alpha_lesen');
$beta = modul_bauen('beta', 'beta', 'beta.php', 'mod_beta_eintraege', 'beta_lesen');

// Ausgangslage: leeres Register veraendert das Kern-Menue nicht.
modul_pruefe('leeres Register: keine Fehler', vc_modul_pruefen([], $kern) === []);
modul_pruefe('leeres Register: Menue unveraendert', vc_menue_eintraege($kern, [], []) === $kern);

// 1. Registrieren
$reg = vc_modul_registrieren([], $wegwerf, $kern);
modul_pruefe('registrieren: ein Eintrag', count($reg) === 1);
modul_pruefe('registrieren: auffindbar', vc_modul_finden($reg, 'wegwerf') !== null);
$frei = [];

// 2. Registriert, aber nicht freigeschaltet
modul_pruefe('deaktiviert: Zugriff 403', vc_modul_zugriffscode($reg, $frei, 'wegwerf') === 403);
modul_pruefe('deaktiviert: Menuepunkt fehlt', !in_array('wegwerf', modul_ids_im_menue(vc_menue_eintraege($kern, $reg, $frei)), true));
modul_pruefe('deaktiviert: Kern-Menue vollstaendig', vc_menue_eintraege($kern, $reg, $frei) === $kern);

// 3. Aktivieren und aufrufen (Zugriffscode und Menue)
$frei = vc_modul_schalten($reg, $frei, 'wegwerf', true);
modul_pruefe('aktiv: Zugriff 200', vc_modul_zugriffscode($reg, $frei, 'wegwerf') === 200);
$menue = vc_menue_eintraege($kern, $reg, $frei);
$letzter = $menue[count($menue) - 1];
modul_pruefe('aktiv: Menuepunkt am Ende', ($letzter['id'] ?? '') === 'wegwerf' && ($letzter['ziel'] ?? '') === 'wegwerf.php');
modul_pruefe('aktiv: Menuepunkt traegt Modul', ($letzter['modul'] ?? '') === 'wegwerf');
modul_pruefe('aktiv: Kern-Eintraege unveraendert vorne', array_slice($menue, 0, count($kern)) === $kern);

// 4. Deaktivieren: Register bleibt unveraendert, Tabelle bleibt deklariert
$vorher = $reg;
$frei = vc_modul_schalten($reg, $frei, 'wegwerf', false);
modul_pruefe('deaktivieren: Zugriff wieder 403', vc_modul_zugriffscode($reg, $frei, 'wegwerf') === 403);
modul_pruefe('deaktivieren: Menuepunkt wieder weg', !in_array('wegwerf', modul_ids_im_menue(vc_menue_eintraege($kern, $reg, $frei)), true));
modul_pruefe('deaktivieren: Register unveraendert', $reg === $vorher);
modul_pruefe('deaktivieren: Tabelle bleibt deklariert', vc_modul_finden($reg, 'wegwerf')['tabellen'] === ['mod_wegwerf_eintraege']);

// 5. Entfernen
$reg = vc_modul_entfernen($reg, 'wegwerf');
modul_pruefe('entfernen: Register leer', $reg === []);
modul_pruefe('entfernen: Zugriff 403', vc_modul_zugriffscode($reg, $frei, 'wegwerf') === 403);
modul_pruefe('entfernen: Menuepunkt weg', !in_array('wegwerf', modul_ids_im_menue(vc_menue_eintraege($kern, $reg, $frei)), true));
modul_pruefe('entfernen unbekannt wirft', modul_wirft(static fn () => vc_modul_entfernen([], 'wegwerf')));
modul_pruefe('schalten unbekannt wirft', modul_wirft(static fn () => vc_modul_schalten([], [], 'wegwerf', true)));

// 6. Zwei Module gleichzeitig aktiv, ohne Kollision
$reg = vc_modul_registrieren([], $alpha, $kern);
$reg = vc_modul_registrieren($reg, $beta, $kern);
$frei = vc_modul_schalten($reg, [], 'alpha', true);
$frei = vc_modul_schalten($reg, $frei, 'beta', true);
$ids = modul_ids_im_menue(vc_menue_eintraege($kern, $reg, $frei));
modul_pruefe('zwei aktiv: beide Menuepunkte', in_array('alpha', $ids, true) && in_array('beta', $ids, true));
modul_pruefe('zwei aktiv: Anzahl Menuepunkte', count($ids) === count($kern) + 2);
modul_pruefe('zwei aktiv: keine doppelten Menue-IDs', count(array_unique($ids)) === count($ids));
modul_pruefe('zwei aktiv: Register fehlerfrei', vc_modul_pruefen($reg, $kern) === []);
$frei = vc_modul_schalten($reg, $frei, 'alpha', false);
modul_pruefe('alpha aus, beta an: alpha 403', vc_modul_zugriffscode($reg, $frei, 'alpha') === 403);
modul_pruefe('alpha aus, beta an: beta 200', vc_modul_zugriffscode($reg, $frei, 'beta') === 200);
$uebersicht = vc_modul_uebersicht($reg, $frei);
modul_pruefe('Uebersicht: beta aktiv, alpha nicht', $uebersicht[0]['aktiv'] === false && $uebersicht[1]['aktiv'] === true);

// 7. Kollisionen (jede muss abgelehnt werden)
modul_pruefe('Kollision Kennung', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('alpha', 'alpha2', 'alpha2.php', 'mod_alpha_x', 'alpha2_lesen'), $kern)));
modul_pruefe('Kollision Menue-ID', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('gamma', 'alpha', 'gamma.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));
modul_pruefe('Kollision Seite', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('gamma', 'gamma', 'alpha.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));
modul_pruefe('Kollision Tabelle (fremdes Praefix)', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('beta', 'beta', 'beta.php', 'mod_alpha_eintraege', 'beta_lesen'), $kern)));
modul_pruefe('Kollision Tabelle (Kern-Name)', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('beta', 'beta', 'beta.php', 'kern_vereinsdaten', 'beta_lesen'), $kern)));
modul_pruefe('Kollision Recht', modul_wirft(static fn () => vc_modul_registrieren($reg, modul_bauen('gamma', 'gamma', 'gamma.php', 'mod_gamma_eintraege', 'alpha_lesen'), $kern)));
modul_pruefe('Kollision Kern-Menue-ID', modul_wirft(static fn () => vc_modul_registrieren([], modul_bauen('gamma', 'start', 'gamma.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));
modul_pruefe('Kollision Kern-Seite', modul_wirft(static fn () => vc_modul_registrieren([], modul_bauen('gamma', 'gamma', 'kontakt.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));
modul_pruefe('ungueltige Kennung', modul_wirft(static fn () => vc_modul_registrieren([], modul_bauen('Gamma_X', 'gamma', 'gamma.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));
modul_pruefe('ungueltige Seite (Pfad)', modul_wirft(static fn () => vc_modul_registrieren([], modul_bauen('gamma', 'gamma', '../gamma.php', 'mod_gamma_eintraege', 'gamma_lesen'), $kern)));

// Freischaltung pro Modul (M2-05): Die Pruefungen brechen vor dem Schreibzugriff ab, also ohne Datenbank.
$freischaltungOhneAnmeldung = vc_modul_freischaltung_setzen('wegwerf', true, null, false);
modul_pruefe('Freischaltung ohne Anmeldung abgelehnt (ohne DB)', $freischaltungOhneAnmeldung['ok'] === false);
$freischaltungUnbekannt = vc_modul_freischaltung_setzen('wegwerf', true, 'admin', false);
modul_pruefe('Freischaltung unbekanntes Modul abgelehnt (ohne DB)', $freischaltungUnbekannt['ok'] === false);

// Quelltext-Pruefung (ohne Datenbank): Adminseite und Kern-Schreibweg.
$adminIndex = file_get_contents(__DIR__ . '/../web/admin/index.php');
$kernModul = file_get_contents(__DIR__ . '/../web/kern/module.php');
modul_pruefe('Quelltext: index.php lesbar', is_string($adminIndex));
modul_pruefe('Quelltext: module.php lesbar', is_string($kernModul));
$adminIndex = is_string($adminIndex) ? $adminIndex : '';
$kernModul = is_string($kernModul) ? $kernModul : '';
modul_pruefe('Quelltext: index.php hat CSRF-Pruefung und Token im Modulformular',
    str_contains($adminIndex, 'vc_admin_csrf_pruefen(') && str_contains($adminIndex, 'name="csrf_token"'));
modul_pruefe('Quelltext: index.php ruft die Kern-Funktion auf', str_contains($adminIndex, 'vc_modul_freischaltung_setzen('));
modul_pruefe('Quelltext: index.php ohne SQL und ohne PDO',
    preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|DROP|ALTER|CREATE)\b|->prepare\(|->query\(|->exec\(|PDO/', $adminIndex) === 0);
modul_pruefe('Quelltext: Kern-Funktion vorhanden',
    str_contains($kernModul, 'function vc_modul_freischaltung_setzen(string $modul, bool $aktiv, ?string $angemeldet, bool $erwartetAktiv, array $register = VC_MODUL_REGISTER): array'));
modul_pruefe('Quelltext: Kern-Schreibweg ohne unbedingtes Ueberschreiben (kein ON DUPLICATE KEY UPDATE)', !str_contains($kernModul, 'ON DUPLICATE KEY UPDATE'));
// M4-02 (E-26): Registerfeld entfaellt, Laenge 255, Schreibweg mit Zeilensperre und Protokoll mit Text.
modul_pruefe('Quelltext M4-02: kein Registerfeld sperrhinweis mehr', !str_contains($kernModul, "\$modul['sperrhinweis']"));
modul_pruefe('Quelltext M4-02: Laenge 255 (VC_MODUL_SPERRHINWEIS_MAX) und kein 200-Zeichen-Limit', str_contains($kernModul, 'const VC_MODUL_SPERRHINWEIS_MAX = 255;') && !str_contains($kernModul, "'UTF-8') > 200"));
modul_pruefe('Quelltext M4-02: Sperr-Hinweis-Schreibweg sperrt die Zeile (FOR UPDATE)', str_contains($kernModul, 'FOR UPDATE'));
modul_pruefe('Quelltext M4-02: Protokoll mit alt_text und neu_text', str_contains($kernModul, 'zeitpunkt, alt_text, neu_text)'));
modul_pruefe('Quelltext M4-02: Adminseite sendet aktion modul_sperrhinweis mit CSRF', str_contains($adminIndex, "'modul_sperrhinweis'") && str_contains($adminIndex, 'name="sperrhinweis"'));

// Punkt 1 (Konzept Abschnitt 5, Punkt 5): Schreiben nur bei angezeigtem Zustand, sonst Meldung, kein stilles Ueberschreiben.
modul_pruefe('Quelltext P1: Aktivieren nur bei angezeigtem Zustand 0',
    str_contains($kernModul, 'UPDATE kern_module_freischaltung SET aktiv = 1 WHERE modul = ? AND aktiv = 0'));
modul_pruefe('Quelltext P1: Deaktivieren nur bei angezeigtem Zustand 1',
    str_contains($kernModul, 'UPDATE kern_module_freischaltung SET aktiv = 0 WHERE modul = ? AND aktiv = 1'));
modul_pruefe('Quelltext P1: Zeilenanzahl wird geprueft (rowCount)', str_contains($kernModul, 'rowCount()'));
modul_pruefe('Quelltext P1: Abweichung fuehrt zur Meldung "bitte Seite neu laden"',
    str_contains($kernModul, 'Der Zustand wurde inzwischen geändert, bitte Seite neu laden.'));
modul_pruefe('Quelltext P1: Gleicher Zielzustand wird abgelehnt (vor dem Schreibzugriff)', str_contains($kernModul, 'if ($aktiv === $erwartetAktiv)'));
modul_pruefe('Quelltext P1: Formular sendet den angezeigten Zustand (name="erwartet") mit',
    str_contains($adminIndex, 'name="erwartet"') && str_contains($adminIndex, "vc_admin_post_text('erwartet', 1)"));
modul_pruefe('Quelltext P1: Kern-Funktion erhaelt den angezeigten Zustand',
    str_contains($adminIndex, 'vc_modul_freischaltung_setzen($kennung, $aktiv, (string) $benutzer, $erwartet)'));

// Punkt 2 (Konzept Abschnitt 5, Punkt 3): Auswirkung am Schalter sichtbar, nur Text.
modul_pruefe('Quelltext P2: Auswirkungstext in web/kern/module.php definiert',
    str_contains($kernModul, 'function vc_modul_auswirkungstext(bool $aktivNeu): string'));
modul_pruefe('Quelltext P2: Schalter zeigt den Auswirkungstext und verknuepft ihn mit dem Button',
    str_contains($adminIndex, 'vc_modul_auswirkungstext(') && str_contains($adminIndex, 'aria-describedby="auswirkung-'));
modul_pruefe('Auswirkung deaktivieren: Menuepunkt verschwindet, 403, Tabellen bleiben bestehen',
    str_contains(vc_modul_auswirkungstext(false), 'Der Menüpunkt verschwindet')
    && str_contains(vc_modul_auswirkungstext(false), '403')
    && str_contains(vc_modul_auswirkungstext(false), 'Die Tabellen bleiben bestehen'));
modul_pruefe('Auswirkung aktivieren: Menuepunkt erscheint, Seiten erreichbar, Tabellen bleiben unveraendert',
    str_contains(vc_modul_auswirkungstext(true), 'Der Menüpunkt erscheint')
    && str_contains(vc_modul_auswirkungstext(true), 'Seiten des Moduls sind erreichbar')
    && str_contains(vc_modul_auswirkungstext(true), 'Die Tabellen bleiben unverändert'));

// M4-02 (E-25, E-26): Sperr-Hinweis, Protokoll, Rolle.
$m402 = modul_bauen('hinweis', 'hinweis', 'hinweis.php', 'mod_hinweis_eintraege', 'hinweis_lesen');
// M4-02 (E-26): Das Registerfeld sperrhinweis entfaellt als Quelle. Es wird nicht geprueft und hat keine Wirkung.
$altesFeld = $m402 + ['sperrhinweis' => str_repeat('x', 300)];
modul_pruefe('Registerfeld sperrhinweis ohne Wirkung (keine Registerfehler)', vc_modul_pruefen([$altesFeld], $kern) === []);
// Laenge 255 (VARCHAR(255)), gemessen in Zeichen.
modul_pruefe('Sperr-Hinweis normalisieren: 255 Zeichen gueltig', vc_modul_sperrhinweis_normalisieren(str_repeat('x', 255)) === str_repeat('x', 255));
modul_pruefe('Sperr-Hinweis normalisieren: 256 Zeichen wird abgelehnt', modul_wirft(static fn () => vc_modul_sperrhinweis_normalisieren(str_repeat('x', 256))));
modul_pruefe('Sperr-Hinweis normalisieren: 255 Umlaute gueltig', vc_modul_sperrhinweis_normalisieren(str_repeat('ä', 255)) === str_repeat('ä', 255));
modul_pruefe('Sperr-Hinweis normalisieren: Leerraum entfernt', vc_modul_sperrhinweis_normalisieren('  Text  ') === 'Text');
modul_pruefe('Sperr-Hinweis normalisieren: leer ergibt null', vc_modul_sperrhinweis_normalisieren('   ') === null);
$hinweisUebersicht = vc_modul_uebersicht([$m402], [], ['hinweis' => 'Manuell gesperrt, bitte pruefen.']);
modul_pruefe('Uebersicht: Sperr-Hinweis aus der Quelle (Kennung => Text)', $hinweisUebersicht[0]['sperrhinweis'] === 'Manuell gesperrt, bitte pruefen.');
modul_pruefe('Uebersicht: leerer Hinweis ergibt null', vc_modul_uebersicht([$m402], [], ['hinweis' => '  '])[0]['sperrhinweis'] === null);
modul_pruefe('Uebersicht: ohne Hinweis null', vc_modul_uebersicht([modul_bauen('ohne', 'ohne', 'ohne.php', 'mod_ohne_x', 'ohne_lesen')], [])[0]['sperrhinweis'] === null);
modul_pruefe('Sperr-Hinweis sperrt den Schalter nicht (E-26): aktiv bleibt 200', vc_modul_zugriffscode([$m402], ['hinweis' => true], 'hinweis') === 200);
modul_pruefe('Protokoll: Migration 0017 vorhanden', file_exists(__DIR__ . '/../db/migrations/0017_kern_module_protokoll.sql'));
modul_pruefe('Protokoll: Rechte-Datei vorhanden (Eintrag, Betreiber fuehrt aus)', file_exists(__DIR__ . '/../deploy/rechte/2026-12-26_modul_protokoll.sql'));
modul_pruefe('Protokoll: Schreibung in derselben Transaktion (beginTransaction, INSERT, commit)',
    str_contains($kernModul, '$pdo->beginTransaction();') && str_contains($kernModul, 'INSERT INTO kern_module_protokoll') && str_contains($kernModul, '$pdo->commit();'));
modul_pruefe('Protokoll: Rollback bei Fehler', str_contains($kernModul, '$pdo->rollBack();'));
modul_pruefe('Rolle (E-26): Modulabschnitt nur mit Recht (Abschnitt und Schalter)', substr_count($adminIndex, "kern_recht_aktion_erlaubt('modul_schalten'") >= 3);
modul_pruefe('Rolle (E-26): keine Rolle redakteur in web/kern/rechte.php', !str_contains((string) file_get_contents(__DIR__ . '/../web/kern/rechte.php'), 'redakteur'));

// M4-02 (E-26), Nachtrag: 403 fuer die ganze Seite ohne Recht, fuer GET und POST, vor jeder Verarbeitung.
$wache = preg_match('/if \(!kern_recht_aktion_erlaubt\(\'modul_schalten\', vc_admin_rolle_aktuell\(\)\)\) \{\s*http_response_code\(403\);\s*exit;\s*\}/', $adminIndex, $treffer, PREG_OFFSET_CAPTURE);
$posDaten = strpos($adminIndex, '$daten = vc_dashboard_daten()');
modul_pruefe('E-26 Seite: 403-Pruefung fuer die ganze Seite vorhanden', $wache === 1);
modul_pruefe('E-26 Seite: 403-Pruefung ohne Methodenbedingung (GET und POST)', $wache === 1 && !str_contains($treffer[0][0], 'REQUEST_METHOD'));
modul_pruefe('E-26 Seite: 403-Pruefung vor der Verarbeitung (vor Dashboard-Daten)', $wache === 1 && $posDaten !== false && $treffer[0][1] < $posDaten);
modul_pruefe('E-26 Seite: alte POST-only-Pruefung entfernt',
    !str_contains($adminIndex, "'POST' && vc_admin_post_text('aktion', 40) === 'modul_freischaltung' && !kern_recht"));

// M4-02 Korrektur: $modulMeldungen wird vor dem Sperr-Block angelegt (sonst fehlen die Meldungen).
$posMeldungenInit = strpos($adminIndex, '$modulMeldungen = [];');
$posSperrBlock = strpos($adminIndex, "vc_admin_post_text('aktion', 40) === 'modul_sperrhinweis'");
modul_pruefe('Quelltext M4-02 Korrektur: $modulMeldungen = [] steht vor dem Sperr-Block',
    $posMeldungenInit !== false && $posSperrBlock !== false && $posMeldungenInit < $posSperrBlock);
modul_pruefe('Quelltext M4-02 Korrektur: $modulMeldungen = [] genau einmal (kein Zuruecksetzen nach dem Sperr-Block)',
    substr_count($adminIndex, '$modulMeldungen = [];') === 1);

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
