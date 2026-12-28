<?php
declare(strict_types=1);

// Tests fuer den Setup-Assistenten im Adminbereich (M4-03, Asana 1221371282003870).
// Ausfuehrung: php tests/setup_test.php
// Keine Datenbank noetig. Geprueft werden: Schritte und Navigation, Formular Name und Kontakt,
// Logo (Formular und Regeln ueber kern_logo_pruefen), Farben (Eingabe, Stand, Pruefung, Formular, Vorschau),
// Startseite ohne Formular, und die Verdrahtung (Quelltext, schwach).
// NICHT geprueft (nur mit echter Datenbank, auf test.vereinscockpit.app): Schreiben ueber die Kern-Schnittstellen,
// Stand-Konflikte gegen die Tabelle, Lesefehler gegen die echte Datenbank, Protokolleintrag, Markierung aus der Tabelle (ladeMarkierungen),
// design bleibt beim Speichern mit Vorlage (Datenbankebene).

require_once __DIR__ . '/../web/admin/setup_lib.php';
require_once __DIR__ . '/../web/kern/logo.php';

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

$standard = DesignWerte::STANDARD;
$anzahlStandard = count($standard);

// --- Schritte und Navigation ---
pruefe('Schritte: genau vier in fester Reihenfolge', array_keys(SETUP_SCHRITTE) === ['name', 'logo', 'farben', 'startseite']);
pruefe('Schritt: fehlend ergibt Standardschritt', setup_schritt(null) === 'name');
pruefe('Schritt: leer ergibt Standardschritt', setup_schritt('') === 'name');
pruefe('Schritt: unbekannt ergibt Standardschritt', setup_schritt('unbekannt') === 'name');
pruefe('Schritt: farben bleibt farben', setup_schritt('farben') === 'farben');
pruefe('Schritt: startseite bleibt startseite', setup_schritt('startseite') === 'startseite');

$nav = setup_navigation_html('logo');
pruefe('Navigation: aktueller Schritt ohne Link', str_contains($nav, '<strong aria-current="step">Logo</strong>') && !str_contains($nav, 'setup.php?schritt=logo'));
pruefe('Navigation: anderer Schritt mit Link', str_contains($nav, 'href="setup.php?schritt=name"') && str_contains($nav, 'href="setup.php?schritt=farben"'));

pruefe('Meldungen: Text wird escaped', str_contains(setup_meldungen_html(['<x>']), '&lt;x&gt;'));

// --- Formular Name und Kontakt ---
$werte = ['name' => 'TSG Test', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'];
$stand = ['name' => 'TSG Test', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'];
$html = setup_name_formular_html($werte, $stand, 'TOKEN123', []);
pruefe('Name: Formular geht an setup.php?schritt=name', str_contains($html, '<form method="post" action="setup.php?schritt=name" novalidate>'));
pruefe('Name: CSRF-Feld mit Token', str_contains($html, 'name="csrf_token" value="TOKEN123"'));
pruefe('Name: Stand-Felder je Feld', str_contains($html, 'name="stand_name" value="TSG Test"') && str_contains($html, 'name="stand_kontakt_email" value="info@example.de"') && str_contains($html, 'name="stand_kontakt_telefon" value="0123 456"'));
pruefe('Name: Eingabefeld name mit Wert', str_contains($html, 'name="name" maxlength="100" value="TSG Test"'));
pruefe('Name: Eingabefelder E-Mail und Telefon', str_contains($html, 'name="kontakt_email"') && str_contains($html, 'name="kontakt_telefon"'));
pruefe('Name: kein JavaScript', !str_contains($html, '<script'));
pruefe('Name: Auswirkung vor dem Speichern', strpos($html, 'Startseite: Seitentitel und Kopfzeile') < strpos($html, '<button type="submit">Speichern</button>'));
pruefe('Name: ohne Aenderung nichts markiert', !str_contains($html, '(geändert)'));

$html = setup_name_formular_html(['name' => 'Neu', 'kontakt_email' => 'info@example.de', 'kontakt_telefon' => '0123 456'], $stand, 'T', []);
pruefe('Name: geaenderter Name markiert', str_contains($html, 'Startseite: Seitentitel und Kopfzeile <strong>(geändert)</strong>'));

$html = setup_name_formular_html(['name' => '<b>x</b>', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => null, 'kontakt_email' => null, 'kontakt_telefon' => null], 'T', []);
pruefe('Name: Wert wird escaped', str_contains($html, '&lt;b&gt;x&lt;/b&gt;') && !str_contains($html, '<b>x'));
pruefe('Name: fehlender Stand leer', str_contains($html, 'name="stand_name" value=""'));

$daten = setup_name_daten(null);
pruefe('Name: Lesefehler ergibt leere Werte', $daten['werte'] === ['name' => '', 'kontakt_email' => '', 'kontakt_telefon' => '']);
pruefe('Name: Lesefehler ergibt keinen Stand', $daten['stand'] === ['name' => null, 'kontakt_email' => null, 'kontakt_telefon' => null]);
$daten = setup_name_daten(['name' => 'TSG', 'kontakt_email' => '', 'kontakt_telefon' => '0123']);
pruefe('Name: Werte aus Datenbank', $daten['werte']['name'] === 'TSG' && $daten['werte']['kontakt_telefon'] === '0123');

// --- Logo: Formular ---
$html = setup_logo_html('T', '', []);
pruefe('Logo: Upload-Formular mit Mehrteil-Kodierung', str_contains($html, 'enctype="multipart/form-data"') && str_contains($html, 'action="setup.php?schritt=logo"'));
pruefe('Logo: Stand-Feld leer ohne Logo', str_contains($html, 'name="stand_logo_pfad" value=""'));
pruefe('Logo: Akzeptiert nur PNG, JPG, WebP', str_contains($html, 'accept="image/png,image/jpeg,image/webp"') && !str_contains($html, 'svg'));
pruefe('Logo: Hinweis nennt Grenzen und SVG-Verbot', str_contains($html, 'PNG, JPG und WebP') && str_contains($html, '2 MB') && str_contains($html, 'SVG ist nicht erlaubt'));
pruefe('Logo: ohne Logo Hinweis', str_contains($html, 'Es ist noch kein Logo hinterlegt.'));
pruefe('Logo: Auswirkung nennt Startseite', str_contains($html, 'Startseite: Logo im Kopfbereich'));
pruefe('Logo: kein JavaScript', !str_contains($html, '<script'));

$html = setup_logo_html('T', 'uploads/abc.png', []);
pruefe('Logo: aktuelles Logo wird angezeigt', str_contains($html, 'src="../logo_anzeigen.php"'));
pruefe('Logo: Stand-Feld mit Pfad', str_contains($html, 'name="stand_logo_pfad" value="uploads/abc.png"'));

// --- Logo: Regeln (kern_logo_pruefen, reine Pruefung) ---
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>';
pruefe('Logo-Regel: Konstante 2 MB', KERN_LOGO_MAX_BYTES === 2097152);
pruefe('Logo-Regel: erlaubte Endungen', KERN_LOGO_ERLAUBTE_ENDUNGEN === ['png', 'jpg', 'webp']);
pruefe('Logo-Regel: gueltiges PNG wird angenommen', kern_logo_pruefen('logo.png', strlen($png), $png)['ok'] === true);
pruefe('Logo-Regel: SVG per Endung abgelehnt', kern_logo_pruefen('logo.svg', strlen($svg), $svg)['ok'] === false);
pruefe('Logo-Regel: SVG-Inhalt unter PNG-Namen abgelehnt', kern_logo_pruefen('logo.png', strlen($svg), $svg)['ok'] === false);
pruefe('Logo-Regel: Grossschreibung SVG abgelehnt', kern_logo_pruefen('LOGO.SVG', strlen($svg), $svg)['ok'] === false);
pruefe('Logo-Regel: mehr als 2 MB abgelehnt', kern_logo_pruefen('logo.png', KERN_LOGO_MAX_BYTES + 1, $png)['ok'] === false);
pruefe('Logo-Regel: genau 2 MB nicht durch Groesse abgelehnt', kern_logo_pruefen('logo.png', KERN_LOGO_MAX_BYTES, $png)['ok'] === true);
pruefe('Logo-Regel: Endung passt nicht zum Inhalt', kern_logo_pruefen('logo.jpg', strlen($png), $png)['ok'] === false);
pruefe('Logo-Regel: GIF abgelehnt', kern_logo_pruefen('logo.gif', strlen($png), $png)['ok'] === false);
pruefe('Logo-Regel: leere Datei abgelehnt', kern_logo_pruefen('logo.png', 0, '')['ok'] === false);

// --- Farben: Eingabe, Stand, Pruefung ---
pruefe('Farben: drei Vereinsfarben (E-37, E-38)', SETUP_FARBFELDER === ['vereinsfarbe_1', 'vereinsfarbe_2', 'vereinsfarbe_3']);
pruefe('Farben: Farbfelder sind Designwerte', array_diff(SETUP_FARBFELDER, array_keys($standard)) === []);

$eingabe = setup_farben_eingabe(['vereinsfarbe_1' => '#123456', 'vereinsfarbe_2' => '#abcdef', 'vereinsfarbe_3' => '#fedcba', 'schrift_ueberschrift' => 'evil'], $standard);
pruefe('Farben-Eingabe: Fall 1, drei Vereinsfarben aus dem Formular', $eingabe['vereinsfarbe_1'] === '#123456' && $eingabe['vereinsfarbe_2'] === '#abcdef' && $eingabe['vereinsfarbe_3'] === '#fedcba');
pruefe('Farben-Eingabe: Nicht-Farbe kommt aus dem Stand', $eingabe['schrift_ueberschrift'] === (string) $standard['schrift_ueberschrift']);
pruefe('Farben-Eingabe: Seitenfarben kommen aus dem Stand', $eingabe['farbe_primaer'] === (string) $standard['farbe_primaer']);
pruefe('Farben-Eingabe: alle Schluessel vorhanden', count($eingabe) === $anzahlStandard);
$mitStand = $standard;
$mitStand['vereinsfarbe_1'] = '#abcdef';
pruefe('Farben-Eingabe: Nicht-Text ergibt den Stand', setup_farben_eingabe(['vereinsfarbe_1' => ['x']], $mitStand)['vereinsfarbe_1'] === '#abcdef');
$leer = setup_farben_eingabe(['vereinsfarbe_1' => '#000000', 'leer_vereinsfarbe_1' => '1'], $mitStand);
pruefe('Farben-Eingabe: Fall 2, leere Farbe 1 wird nicht als #000000 gespeichert', $leer['vereinsfarbe_1'] === '');
pruefe('Farben-Eingabe: Fall 2, angekreuzte Farbe 2 bleibt leer', setup_farben_eingabe(['leer_vereinsfarbe_2' => '1', 'vereinsfarbe_2' => '#000000'], $mitStand)['vereinsfarbe_2'] === '');

$postStand = [];
foreach (array_keys($standard) as $schluessel) {
    $postStand['stand_' . $schluessel] = (string) $standard[$schluessel];
}
$gesehen = setup_farben_stand_aus_post($postStand);
pruefe('Farben-Stand: vollstaendig', is_array($gesehen) && count($gesehen) === $anzahlStandard);
$ohne = $postStand;
unset($ohne['stand_' . array_key_first($standard)]);
pruefe('Farben-Stand: fehlender Schluessel ergibt null', setup_farben_stand_aus_post($ohne) === null);
$kein = $postStand;
$kein['stand_' . array_key_first($standard)] = ['x'];
pruefe('Farben-Stand: Nicht-Text ergibt null', setup_farben_stand_aus_post($kein) === null);
$lang = $postStand;
$lang['stand_' . array_key_first($standard)] = str_repeat('a', 65);
pruefe('Farben-Stand: zu langer Wert ergibt null', setup_farben_stand_aus_post($lang) === null);

$pruefung = setup_farben_pruefen(['vereinsfarbe_1' => '#1A2B3C']);
pruefe('Farben-Pruefung: gueltige Farbe ohne Fehler', $pruefung['fehler'] === [] && $pruefung['werte'] !== null);
pruefe('Farben-Pruefung: Vereinsfarbe 1 wird kleingeschrieben gespeichert', $pruefung['werte']['vereinsfarbe_1'] === '#1a2b3c');
pruefe('Farben-Pruefung: Vereinsfarbe 1 wird Primaerfarbe (E-37)', $pruefung['werte']['farbe_primaer'] === '#1a2b3c');

$pruefung = setup_farben_pruefen(setup_farben_eingabe(['vereinsfarbe_1' => 'rot'], $standard));
pruefe('Farben-Pruefung: ungueltige Farbe blockiert', $pruefung['werte'] === null && $pruefung['fehler'] !== []);
pruefe('Farben-Pruefung: Fehler nennt den Schluessel', str_contains(implode(' ', $pruefung['fehler']), 'vereinsfarbe_1'));

$pruefung = setup_farben_pruefen(array_merge($standard, ['farbe_text' => '#ffffff', 'farbe_hintergrund' => '#ffffff']));
pruefe('Farben-Pruefung: schwacher Kontrast ist Warnung, kein Fehler', $pruefung['fehler'] === [] && $pruefung['warnungen'] !== []);

// --- Vereinsfarben, Fall 3: Vorlage bei leerer Farbe 1 (E-38, Templates::basis) ---
$ohneV1 = ['vereinsfarbe_1' => ''];
pruefe('Fall 3: leere Farbe 1, Vorlage Sport: Startwerte', Templates::basis('sport', $ohneV1)['farbe_primaer'] === '#1576d6' && Templates::basis('sport', $ohneV1)['farbe_text'] === '#000000');
pruefe('Fall 3: leere Farbe 1, Vorlage Klubhaus: Startwerte', Templates::basis('vereinsseite', $ohneV1)['farbe_primaer'] === '#1576d6' && Templates::basis('vereinsseite', $ohneV1)['farbe_akzent'] === '#ffb000');
pruefe('Fall 3: leere Farbe 1, Vorlage Schlicht: Startwerte und Text #1a1a1a', Templates::basis('schlicht', $ohneV1)['farbe_primaer'] === '#1f4e79' && Templates::basis('schlicht', $ohneV1)['farbe_text'] === '#1a1a1a');
pruefe('Fall 3: gesetzte Farbe 1 gewinnt vor der Vorlage', Templates::basis('sport', ['vereinsfarbe_1' => '#112233'])['farbe_primaer'] === '#112233');

// --- Speichern: Vorlage bleibt (E-38, Korrektur PR #144) ---
pruefe('Speichern: Vorlage sport ist zulaessig', DesignWerte::pruefeDesign('sport') === null);
$mitVorlage = setup_farben_eingabe(['vereinsfarbe_1' => '#123456'], $standard, 'sport');
pruefe('Speichern: gesetzte Vorlage geht als design in die Eingabe (Speichern aendert design nicht)', ($mitVorlage[DesignWerte::DESIGN_SCHLUESSEL] ?? null) === 'sport');
$ohneVorlage = setup_farben_eingabe(['vereinsfarbe_1' => '#123456'], $standard);
pruefe('Speichern: ohne Vorlage kein design in der Eingabe (gespeicherter Wert bleibt)', !array_key_exists(DesignWerte::DESIGN_SCHLUESSEL, $ohneVorlage));

// --- Farben: Formular ---

// --- Farben: Formular ---
$html = setup_farben_html($standard, $standard, 'T', [], null);
pruefe('Farben-Formular: drei Vereinsfarben-Felder mit Ankreuzfeld', substr_count($html, 'type="color"') === 3 && substr_count($html, 'type="checkbox"') === 3);
pruefe('Farben-Formular: leere Farbe 1 ist als nicht gesetzt markiert', str_contains($html, 'name="leer_vereinsfarbe_1" value="1" checked'));
pruefe('Farben-Formular: leere Farbe 1 zeigt nicht #000000', str_contains($html, 'name="vereinsfarbe_1" value="#ffffff"') && !str_contains($html, 'name="vereinsfarbe_1" value="#000000"'));
pruefe('Farben-Formular: Stand-Feld je Designwert', substr_count($html, 'name="stand_') === $anzahlStandard);
pruefe('Farben-Formular: Vorschau-Schaltflaeche', str_contains($html, 'name="aktion" value="vorschau"'));
pruefe('Farben-Formular: Speichern-Schaltflaeche', str_contains($html, 'name="aktion" value="speichern"'));
pruefe('Farben-Formular: Auswirkung vorhanden', str_contains($html, '<h2>Auswirkung</h2>'));
pruefe('Farben-Formular: CSRF-Feld', str_contains($html, 'name="csrf_token" value="T"'));
pruefe('Farben-Formular: kein JavaScript', !str_contains($html, '<script'));
pruefe('Farben-Formular: ohne Vorschau kein Vorschau-Abschnitt', !str_contains($html, '<h2>Vorschau der Startseite</h2>'));

$html = setup_farben_html($standard, $standard, 'T', [], '<p>VORSCHAUTEST</p>');
pruefe('Farben-Formular: Vorschau erscheint vor dem Formular', str_contains($html, 'VORSCHAUTEST') && strpos($html, 'VORSCHAUTEST') < strpos($html, '<form'));

// --- Vorschau: wirksamer Wert wie auf der Live-Seite (E-31), abgeleitet aus Vereinsfarben 1 bis 3 (E-37, E-36) ---
// Vollstaendiges Formular-Array wie im echten Formular: alle Schluessel gesetzt, Stand mit abweichenden Seitenfarben.
$formularPost = ['csrf_token' => 'T', 'aktion' => 'vorschau'];
foreach (array_keys($standard) as $schluessel) {
    $formularPost['stand_' . $schluessel] = (string) $standard[$schluessel];
    $formularPost[$schluessel] = (string) $standard[$schluessel];
}
$formularPost['stand_farbe_primaer'] = '#ff0000';
$formularPost['stand_farbe_sekundaer'] = '#00ff00';
$formularPost['stand_farbe_akzent'] = '#ff00ff';
$formularPost['farbe_primaer'] = '#ff0000';
$formularPost['farbe_sekundaer'] = '#00ff00';
$formularPost['farbe_akzent'] = '#ff00ff';
$formularPost['vereinsfarbe_1'] = '#123456';
$formularPost['vereinsfarbe_2'] = '#abcdef';
$formularPost['vereinsfarbe_3'] = '#fedcba';
$formularStand = setup_farben_stand_aus_post($formularPost);
pruefe('Vorschau Formular: Stand aus dem Formular lesbar', is_array($formularStand));
$formularEingabe = setup_farben_eingabe($formularPost, $formularStand);
pruefe('Vorschau Formular: Eingabe enthaelt Stand-Seitenfarbe (Speichern-Pfad)', $formularEingabe['farbe_akzent'] === '#ff00ff');
$formularVorschau = setup_farben_pruefen($formularEingabe, 'sport');
pruefe('Vorschau Formular: Vorschau erzeugt', $formularVorschau['fehler'] === [] && is_array($formularVorschau['werte']));
pruefe('Vorschau Formular: Primaer aus Vereinsfarbe 1', $formularVorschau['werte']['farbe_primaer'] === '#123456');
pruefe('Vorschau Formular: Sekundaer aus Vereinsfarbe 2', $formularVorschau['werte']['farbe_sekundaer'] === '#abcdef');
pruefe('Vorschau Formular: Akzent aus Vereinsfarbe 3', $formularVorschau['werte']['farbe_akzent'] === '#fedcba');
pruefe('Vorschau Formular: Vereinsfarbe 1 bleibt im Ergebnis', $formularVorschau['werte']['vereinsfarbe_1'] === '#123456');

// Leere Vereinsfarbe 1 mit Vorlage: Startwerte der Vorlage, Stand und Vereinsfarben 2 und 3 werden nicht abgeleitet (Fall 3)
$leerV1 = setup_farben_eingabe(['vereinsfarbe_1' => '#000000', 'leer_vereinsfarbe_1' => '1', 'vereinsfarbe_2' => '#abcdef', 'vereinsfarbe_3' => '#fedcba'], $formularStand);
$leerVorschau = setup_farben_pruefen($leerV1, 'sport');
pruefe('Vorschau leere Farbe 1 mit Vorlage sport: Primaer ist Startwert', $leerVorschau['werte']['farbe_primaer'] === '#1576d6');
pruefe('Vorschau leere Farbe 1 mit Vorlage sport: Sekundaer ist Startwert', $leerVorschau['werte']['farbe_sekundaer'] === '#4d5a66');
pruefe('Vorschau leere Farbe 1 mit Vorlage sport: Akzent ist Startwert', $leerVorschau['werte']['farbe_akzent'] === '#ffb000');
pruefe('Vorschau leere Farbe 1: Vereinsfarbe 1 bleibt leer', $leerVorschau['werte']['vereinsfarbe_1'] === '');
$leerSchlicht = setup_farben_pruefen($leerV1, 'schlicht');
pruefe('Vorschau leere Farbe 1 mit Vorlage schlicht: Primaer ist Startwert', $leerSchlicht['werte']['farbe_primaer'] === '#1f4e79');

// Markierungen wie DesignSpeicher::markierungen() sie aus der Tabelle liefert (reine Funktion, ohne Datenbank).
$zeilenOverride = [['schluessel' => 'farbe_akzent', 'wert' => '#ff00ff']];
$markAkzent = DesignSpeicher::markierungen($zeilenOverride);
pruefe('Markierung: Zeile mit Wert ist Override', $markAkzent['farbe_akzent'] === DesignSpeicher::MARKIERUNG_OVERRIDE);
pruefe('Markierung: keine Zeile ist abgeleitet', $markAkzent['farbe_primaer'] === DesignSpeicher::MARKIERUNG_ABGELEITET);
pruefe('Markierung: leere Zeile ist abgeleitet', DesignSpeicher::markierungen([['schluessel' => 'farbe_akzent', 'wert' => '']])['farbe_akzent'] === DesignSpeicher::MARKIERUNG_ABGELEITET);
pruefe('Markierung: ungueltiger Wert zaehlt nicht als Override', DesignSpeicher::markierungen([['schluessel' => 'farbe_primaer', 'wert' => 'rot']])['farbe_primaer'] === DesignSpeicher::MARKIERUNG_ABGELEITET);
pruefe('Markierung: je Farbe ein Eintrag', array_keys(DesignSpeicher::markierungen([])) === ['farbe_primaer', 'farbe_sekundaer', 'farbe_akzent', 'farbe_text', 'farbe_hintergrund']);

// Override (Fehler aus dem Test-Agenten): Vorschau zeigte die neue Vereinsfarbe 1, die Speicherung behielt den alten Override.
// Jetzt zeigt die Vorschau den gespeicherten Akzent; Primaer und Sekundaer folgen den neuen Vereinsfarben.
$vorStand = array_merge($standard, ['farbe_akzent' => '#ff00ff']);
$formOverride = setup_farben_eingabe(['vereinsfarbe_1' => '#123456', 'vereinsfarbe_2' => '#abcdef'], $vorStand);
$vorOverride = setup_farben_pruefen($formOverride, '', $markAkzent);
pruefe('Override: Vorschau behaelt den gespeicherten Akzent', $vorOverride['werte']['farbe_akzent'] === '#ff00ff');
pruefe('Override: Vorschau Primaer aus neuer Vereinsfarbe 1', $vorOverride['werte']['farbe_primaer'] === '#123456');
pruefe('Override: Vorschau Sekundaer aus Vereinsfarbe 2', $vorOverride['werte']['farbe_sekundaer'] === '#abcdef');
pruefe('Override: ohne Markierung waere der Akzent abgeleitet', setup_farben_pruefen($formOverride, '')['werte']['farbe_akzent'] === '#123456');

// Override ohne Vereinsfarbe 1 (Vorlage sport): der gespeicherte Wert gewinnt vor der Vorlage, abgeleitet nimmt den Startwert.
$mitPrimaer = array_merge($standard, ['farbe_primaer' => '#0a0b0c']);
$ohneV1 = setup_farben_eingabe(['leer_vereinsfarbe_1' => '1'], $mitPrimaer);
pruefe('Override ohne Vereinsfarbe 1: gespeicherte Primaer bleibt', setup_farben_pruefen($ohneV1, 'sport', ['farbe_primaer' => DesignSpeicher::MARKIERUNG_OVERRIDE])['werte']['farbe_primaer'] === '#0a0b0c');
pruefe('Abgeleitet ohne Vereinsfarbe 1: Startwert der Vorlage', setup_farben_pruefen($ohneV1, 'sport', ['farbe_primaer' => DesignSpeicher::MARKIERUNG_ABGELEITET])['werte']['farbe_primaer'] === '#1576d6');

// Formular liefert design mit (setup.php reicht die Vorlage in die Eingabe). Das darf die Vorschau nicht blockieren.
$mitDesign = setup_farben_eingabe(['vereinsfarbe_1' => '#123456'], $standard, 'sport');
$vorMitDesign = setup_farben_pruefen($mitDesign, 'sport');
pruefe('Vorschau: design aus dem Formular blockiert nicht', $vorMitDesign['fehler'] === [] && is_array($vorMitDesign['werte']));
pruefe('Vorschau: Primaer aus Vereinsfarbe 1 trotz design in der Eingabe', $vorMitDesign['werte']['farbe_primaer'] === '#123456');
$ohneAkzent = setup_farben_pruefen(['vereinsfarbe_1' => '#112233'], 'sport');
pruefe('Vorschau: ohne Vereinsfarbe 2 nimmt Sekundaer Vereinsfarbe 1', $ohneAkzent['werte']['farbe_sekundaer'] === '#112233');
pruefe('Vorschau: ohne Vereinsfarbe 3 nimmt Akzent Vereinsfarbe 1', $ohneAkzent['werte']['farbe_akzent'] === '#112233');
pruefe('Vorschau: Primaer aus Vereinsfarbe 1', $ohneAkzent['werte']['farbe_primaer'] === '#112233');

// Speichern: Ueberschreibungen bleiben in der Speicher-Eingabe unberuehrt (Speichern ist unveraendert)
$ueberschrieben = $standard;
$ueberschrieben['farbe_primaer'] = '#ff0000';
$ueberschrieben['farbe_akzent'] = '#ff00ff';
$speichernEingabe = setup_farben_eingabe(['vereinsfarbe_1' => '#112233'], $ueberschrieben);
pruefe('Speichern: Akzent-Override bleibt in der Speicher-Eingabe', $speichernEingabe['farbe_akzent'] === '#ff00ff');
pruefe('Speichern: Primaer-Override bleibt in der Speicher-Eingabe', $speichernEingabe['farbe_primaer'] === '#ff0000');
pruefe('Speichern: Vereinsfarbe 1 wird in die Speicher-Eingabe uebernommen', $speichernEingabe['vereinsfarbe_1'] === '#112233');

// --- Vorschau ---
$vorschau = setup_vorschau_html($standard, '<Verein>');
pruefe('Vorschau: Name wird escaped', str_contains($vorschau, '&lt;Verein&gt;') && !str_contains($vorschau, '<Verein>'));
pruefe('Vorschau: leerer Name nimmt Beispielnamen', str_contains(setup_vorschau_html($standard, null), SETUP_BEISPIELNAME));
pruefe('Vorschau: Leerzeichen als Name nimmt Beispielnamen', str_contains(setup_vorschau_html($standard, '   '), SETUP_BEISPIELNAME));
$kaputt = $standard;
$kaputt['farbe_primaer'] = 'rot';
pruefe('Vorschau: ungueltige Werte ergeben Hinweis statt Fehler', str_contains(setup_vorschau_html($kaputt, 'X'), 'Die Vorschau kann mit diesen Werten nicht erzeugt werden.'));

// --- Startseite: nur Anzeige ---
$html = setup_startseite_html(null, null, []);
pruefe('Startseite: Lesefehler zeigt Hinweis', str_contains($html, 'Die Vorschau ist gerade nicht'));
pruefe('Startseite: Link auf die oeffentliche Seite', str_contains($html, 'href="../index.php"'));
pruefe('Startseite: kein Formular', !str_contains($html, '<form'));
pruefe('Startseite: sagt, dass nichts gespeichert wird', str_contains($html, 'Dieser Schritt speichert nichts.'));

$html = setup_startseite_html($standard, 'TSG', []);
pruefe('Startseite: Vorschau mit gespeichertem Stand', str_contains($html, '<h2>Vorschau</h2>') && str_contains($html, 'TSG'));
pruefe('Startseite: weiterhin kein Formular', !str_contains($html, '<form'));

// --- E-38: Uebernahme nur bei leerer Vereinsfarbe 1; farbe_primaer bleibt unveraendert (reine Logik) ---
// Die Protokollzeile entsteht in DesignSpeicher::speichere() und braucht die Datenbank (nicht in der Sandbox).
pruefe('E-38: Uebernahme bei leerer Vereinsfarbe 1 und gespeicherter Primaer', DesignSpeicher::uebernahmeVereinsfarbe1(['vereinsfarbe_1' => '', 'farbe_primaer' => '#AABBCC'], '') === '#aabbcc');
pruefe('E-38: keine Uebernahme, wenn Vereinsfarbe 1 gespeichert ist', DesignSpeicher::uebernahmeVereinsfarbe1(['vereinsfarbe_1' => '#112233', 'farbe_primaer' => '#aabbcc'], '') === null);
pruefe('E-38: keine Uebernahme, wenn Vereinsfarbe 1 im Formular gesetzt ist', DesignSpeicher::uebernahmeVereinsfarbe1(['vereinsfarbe_1' => '', 'farbe_primaer' => '#aabbcc'], '#123456') === null);
pruefe('E-38: keine Uebernahme ohne gespeicherte Primaer', DesignSpeicher::uebernahmeVereinsfarbe1(['vereinsfarbe_1' => '', 'farbe_primaer' => ''], '') === null);
pruefe('E-38: keine Uebernahme ohne Zeilen', DesignSpeicher::uebernahmeVereinsfarbe1([], '') === null);
pruefe('E-38: ungueltige Primaer wird nicht uebernommen', DesignSpeicher::uebernahmeVereinsfarbe1(['vereinsfarbe_1' => '', 'farbe_primaer' => 'rot'], '') === null);

// --- E-37, E-38: Vorschau wendet dieselben Uebernahmen an wie das Speichern (Punkt 2, 3) ---
// Beispiel aus dem Auftrag: Vereinsfarbe 1 leer, Primaer gespeichert, Vereinsfarbe 2 gesetzt.
// Stand = gespeicherte Werte (wie das Formular sie zeigt), damit nur die Formularaenderungen zaehlen (E-31).
$beispielStand = DesignSpeicher::stilAusRoh(['farbe_primaer' => '#123456']);
$beispielEingabe = setup_farben_eingabe(['leer_vereinsfarbe_1' => '1', 'vereinsfarbe_2' => '#abcdef', 'vereinsfarbe_3' => '#fedcba'], $beispielStand);
$beispiel = setup_farben_pruefen($beispielEingabe, 'sport', ['farbe_primaer' => DesignSpeicher::MARKIERUNG_OVERRIDE], ['farbe_primaer' => '#123456']);
pruefe('Vorschau Uebernahme 1: Vereinsfarbe 1 kommt aus gespeicherter Primaer', $beispiel['werte']['vereinsfarbe_1'] === '#123456');
pruefe('Vorschau Uebernahme 1: Primaer folgt Vereinsfarbe 1 (Spalte nach Uebernahme abgeleitet)', $beispiel['werte']['farbe_primaer'] === '#123456');
pruefe('Vorschau Uebernahme 1+2: Sekundaer zeigt Vereinsfarbe 2, nicht den Vorlagen-Startwert', $beispiel['werte']['farbe_sekundaer'] === '#abcdef');
pruefe('Vorschau Uebernahme 1+2: Sekundaer ist nicht der Startwert sport', $beispiel['werte']['farbe_sekundaer'] !== '#4d5a66');
pruefe('Vorschau Uebernahme 1+2: Akzent aus Vereinsfarbe 3', $beispiel['werte']['farbe_akzent'] === '#fedcba');

// Ohne Rohwerte (Standard) keine Uebernahme: Vorschau wie bisher.
$ohneRoh = setup_farben_pruefen($beispielEingabe, 'sport', ['farbe_primaer' => DesignSpeicher::MARKIERUNG_OVERRIDE]);
pruefe('Vorschau ohne Rohwerte: keine Uebernahme in Vereinsfarbe 1', $ohneRoh['werte']['vereinsfarbe_1'] === '');

// Sekundaer-Uebernahme in der Vorschau (E-37): Vereinsfarbe 2 leer, gespeicherte Sekundaer.
$sekStand = DesignSpeicher::stilAusRoh(['farbe_sekundaer' => '#654321']);
$sekEingabe = setup_farben_eingabe(['vereinsfarbe_1' => '#112233', 'leer_vereinsfarbe_2' => '1'], $sekStand);
$sek = setup_farben_pruefen($sekEingabe, '', ['farbe_sekundaer' => DesignSpeicher::MARKIERUNG_OVERRIDE], ['farbe_sekundaer' => '#654321']);
pruefe('Vorschau Uebernahme 2: Vereinsfarbe 2 kommt aus gespeicherter Sekundaer', $sek['werte']['vereinsfarbe_2'] === '#654321');
pruefe('Vorschau Uebernahme 2: Sekundaer folgt Vereinsfarbe 2', $sek['werte']['farbe_sekundaer'] === '#654321');
$formV2 = setup_farben_pruefen(setup_farben_eingabe(['vereinsfarbe_1' => '#112233', 'vereinsfarbe_2' => '#abcdef'], $standard), '', [], ['farbe_sekundaer' => '#654321']);
pruefe('Vorschau Uebernahme 2: gesetzte Vereinsfarbe 2 im Formular verhindert die Uebernahme', $formV2['werte']['vereinsfarbe_2'] === '#abcdef');

// Reine Logik E-37 (Sekundaer), Gegenstueck zu E-38 unten.
pruefe('E-37: Uebernahme in Vereinsfarbe 2 bei leerer Vereinsfarbe 2', DesignSpeicher::uebernahmeVereinsfarbe2(['vereinsfarbe_2' => '', 'farbe_sekundaer' => '#AABBCC'], '') === '#aabbcc');
pruefe('E-37: keine Uebernahme, wenn Vereinsfarbe 2 gespeichert ist', DesignSpeicher::uebernahmeVereinsfarbe2(['vereinsfarbe_2' => '#112233', 'farbe_sekundaer' => '#aabbcc'], '') === null);
pruefe('E-37: keine Uebernahme, wenn Vereinsfarbe 2 im Formular gesetzt ist', DesignSpeicher::uebernahmeVereinsfarbe2(['vereinsfarbe_2' => '', 'farbe_sekundaer' => '#aabbcc'], '#123456') === null);
pruefe('E-37: keine Uebernahme ohne gespeicherte Sekundaer', DesignSpeicher::uebernahmeVereinsfarbe2(['vereinsfarbe_2' => '', 'farbe_sekundaer' => ''], '') === null);
pruefe('E-37: ungueltige Sekundaer wird nicht uebernommen', DesignSpeicher::uebernahmeVereinsfarbe2(['vereinsfarbe_2' => '', 'farbe_sekundaer' => 'rot'], '') === null);

// --- E-31: Vorschau und Speichern nutzen dieselbe Uebernahme-Bedingung ---
$dbNurPrimaer = ['farbe_primaer' => '#123456'];
$standNurPrimaer = DesignSpeicher::stilAusRoh($dbNurPrimaer);
pruefe('E-31: Stand aus Rohwerten enthaelt die gespeicherte Primaerfarbe', $standNurPrimaer['farbe_primaer'] === '#123456');
$vorschauOhneAenderung = setup_farben_pruefen(setup_farben_eingabe(['leer_vereinsfarbe_1' => '1'], $standNurPrimaer), '', [], $dbNurPrimaer);
pruefe('E-31 Vorschau: ohne geaenderte Felder wird nichts uebernommen (Vereinsfarbe 1 bleibt leer)', $vorschauOhneAenderung['fehler'] === [] && $vorschauOhneAenderung['werte']['vereinsfarbe_1'] === '');
$vorschauMitAenderung = setup_farben_pruefen(setup_farben_eingabe(['leer_vereinsfarbe_1' => '1', 'vereinsfarbe_2' => '#abcdef'], $standNurPrimaer), '', [], $dbNurPrimaer);
pruefe('E-31 Vorschau: mit geaenderten Feldern wird uebernommen (Vereinsfarbe 1 aus Primaerfarbe)', $vorschauMitAenderung['werte']['vereinsfarbe_1'] === '#123456');
$speichernOhneAenderung = DesignSpeicher::uebernahmenAnwenden($dbNurPrimaer, $standNurPrimaer, []);
pruefe('E-31 Speichern: ohne geaenderte Felder keine Uebernahme, Werte unveraendert', $speichernOhneAenderung['uebernommen'] === [] && $speichernOhneAenderung['geleert'] === [] && $speichernOhneAenderung['neu'] === $standNurPrimaer);
$speichernNurVorlage = DesignSpeicher::uebernahmenAnwenden($dbNurPrimaer, $standNurPrimaer, ['design']);
pruefe('E-31 Speichern: nur die Vorlage geaendert, keine Uebernahme', $speichernNurVorlage['uebernommen'] === []);
$neuMitAkzent = $standNurPrimaer;
$neuMitAkzent['farbe_akzent'] = '#112233';
$speichernMitAenderung = DesignSpeicher::uebernahmenAnwenden($dbNurPrimaer, $neuMitAkzent, ['farbe_akzent']);
pruefe('E-31 Speichern: mit geaenderten Feldern gilt die Uebernahme (E-38)', $speichernMitAenderung['uebernommen'] === ['vereinsfarbe_1'] && $speichernMitAenderung['geleert'] === ['farbe_primaer'] && $speichernMitAenderung['neu']['vereinsfarbe_1'] === '#123456' && $speichernMitAenderung['neu']['farbe_primaer'] === '');

// --- Verdrahtung (Quelltext, schwach) ---
$seite = (string) file_get_contents(__DIR__ . '/../web/admin/setup.php');
$lib = (string) file_get_contents(__DIR__ . '/../web/admin/setup_lib.php');
$rechte = (string) file_get_contents(__DIR__ . '/../web/kern/rechte.php');
$index = (string) file_get_contents(__DIR__ . '/../web/admin/index.php');

pruefe('Seite: Anmeldung wird geprueft', str_contains($seite, 'vc_admin_angemeldet()') && str_contains($seite, "vc_admin_weiterleiten('login.php')"));
pruefe('Seite: Recht fuer setup.php wird geprueft', str_contains($seite, "kern_recht_seite_pruefen('setup.php', vc_admin_rolle_aktuell())"));
pruefe('Seite: CSRF wird geprueft', str_contains($seite, 'vc_admin_csrf_pruefen($gesendet, $token)'));
pruefe('Seite: Name ueber Kern-Schnittstelle', str_contains($seite, "stammdaten_post_verarbeiten(\$_POST, \$benutzer, 'kern_vereinsdaten_speichern')"));
pruefe('Seite: Logo ueber Kern-Schnittstelle', str_contains($seite, 'kern_logo_hochladen('));
pruefe('Seite: Farben ueber Kern-Schnittstelle', str_contains($seite, 'dw_speichern($eingabe, $gesehen, $benutzer)'));
pruefe('Seite: Vorschau liest Markierungen nur lesend (E-31)', str_contains($seite, 'ladeMarkierungen(DW_VEREIN_ID)') && str_contains($seite, 'setup_farben_pruefen($eingabe, dw_lesen_vorlage() ?? \'\', $lesen[\'markierungen\'], $lesen[\'roh\'])'));
$speicher = (string) file_get_contents(__DIR__ . '/../web/kern/gestaltung/DesignSpeicher.php');
pruefe('Seite: Vorlage wird beim Speichern in Eingabe und Stand uebernommen (E-38)', str_contains($seite, '$gesehen[DesignWerte::DESIGN_SCHLUESSEL] = $vorlage;') && str_contains($seite, 'setup_farben_eingabe($_POST, $gesehen, $vorlage)'));
pruefe('Speicher: fehlendes design behaelt den gespeicherten Wert', str_contains($speicher, 'if ($designFehlt) {') && str_contains($speicher, '$designNeu = $dbDesign;'));
pruefe('E-38: Uebernahme laeuft ueber die gemeinsame reine Regel', str_contains($speicher, 'self::uebernahme($dbRoh'));
pruefe('E-37/E-38: beide Uebernahmen in einer Zuordnung', str_contains($speicher, "'vereinsfarbe_1' => 'farbe_primaer', 'vereinsfarbe_2' => 'farbe_sekundaer'"));
pruefe('E-38: Protokoll-Schleife bleibt bestehen', str_contains($speicher, 'INSERT INTO kern_design_werte_protokoll'));
pruefe('E-31: Vorschau und Speichern rufen dieselbe Uebernahme-Funktion auf', str_contains($lib, 'DesignSpeicher::uebernahmenAnwenden(') && str_contains($speicher, 'self::uebernahmenAnwenden($dbRoh, $neu, $vomBenutzer)'));
// Zeilen mit // zaehlen nicht: die Kopfzeile von setup.php nennt den Aufruf nur als Hinweis.
$seiteOhneKommentare = (string) preg_replace('#^\s*//.*$#m', '', $seite);
pruefe('Seite: kein direkter Vereinsdaten-Schreibaufruf', !str_contains($seiteOhneKommentare, 'kern_vereinsdaten_speichern('));
pruefe('Seite: Lesefehler blockiert Schreiben', str_contains($seite, 'ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH'));
pruefe('Seite: kein JavaScript', !str_contains($seite, '<script'));
pruefe('Seite: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $seite) !== 1);
pruefe('Seite: keine direkte Datenbankverbindung', !str_contains($seite, 'query(') && !str_contains($seite, 'exec(') && !str_contains($seite, 'prepare('));
pruefe('Lib: kein direktes SQL', preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $lib) !== 1);
pruefe('Lib: kein JavaScript', !str_contains($lib, '<script'));
pruefe('Rechte: setup.php ist dem Recht admin zugeordnet', str_contains($rechte, "'setup.php' => 'admin'"));
pruefe('Navigation: Eintrag nur mit Recht', str_contains($index, "kern_recht_seite_erlaubt('setup.php', vc_admin_rolle_aktuell())") && str_contains($index, 'href="setup.php"'));

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . ' fehlgeschlagen.' . PHP_EOL;
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . PHP_EOL;
}
exit($fehlgeschlagen === [] ? 0 : 1);
