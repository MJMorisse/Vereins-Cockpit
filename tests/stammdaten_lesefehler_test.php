<?php
declare(strict_types=1);

// Tests fuer P1-02: Lesefehler im Adminbereich (Stammdaten und Logo).
// Konzept Abschnitt 9 (Eintrag vom 18.12.2026): Bei Lesefehler bleibt das Formular sichtbar.
// Beim Speichern wird "Die Vereinsdaten konnten nicht gespeichert werden." ausgegeben; es wird nichts
// geschrieben und nichts ueberschrieben. Keine Verbindungsdetails in der Meldung.
// Ausfuehrung: php tests/stammdaten_lesefehler_test.php
// Keine Datenbank noetig: Attrappen ersetzen die Verbindung. VC_CONFIG_DIR zeigt auf einen nicht vorhandenen Ordner.

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/admin/lesefehler_lib.php';
require_once __DIR__ . '/../web/admin/stammdaten_lib.php';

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

/* Attrappe: Verbindung schlaegt fehl (wie eine nicht erreichbare Datenbank). */
function attrappe_fehler(): callable
{
    return static function (string $datei): object {
        throw new RuntimeException('Verbindung fehlgeschlagen (Attrappe)');
    };
}

/* Attrappe: Abfrage liefert die angegebenen Zeilen (leer = keine Angabe). */
function attrappe_zeilen(array $zeilen): callable
{
    return static function (string $datei) use ($zeilen): object {
        return new class ($zeilen) {
            public function __construct(private array $zeilen)
            {
            }
            public function prepare(string $sql): object
            {
                $zeilen = $this->zeilen;
                return new class ($zeilen) {
                    public function __construct(private array $zeilen)
                    {
                    }
                    public function execute(array $parameter): bool
                    {
                        return true;
                    }
                    public function fetchAll(): array
                    {
                        return $this->zeilen;
                    }
                };
            }
        };
    };
}

// Kern-Schnittstelle: Lesefehler ist null, fehlende Angabe ist [] (kein Lesefehler).
pruefe('Kern: Lesefehler ergibt null', kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER, attrappe_fehler()) === null);
pruefe('Kern: fehlende Angaben ergeben [] statt null', kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER, attrappe_zeilen([])) === []);

// Meldung: Konzept-Wortlaut, ohne Verbindungsdetails.
$meldung = ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH;
pruefe('Meldung: Konzept-Wortlaut', $meldung === 'Die Vereinsdaten konnten nicht gespeichert werden.');
pruefe('Meldung: keine Verbindungsdetails', preg_match('/Attrappe|\.env|DB_|mysql|VC_CONFIG_DIR|Verbindung/i', $meldung) !== 1);

// Lesefehler: Formular bleibt sichtbar und zeigt die Meldung.
$formularLesefehler = stammdaten_formular_html(
    array_fill_keys(STAMMDATEN_FELDER, ''),
    array_fill_keys(STAMMDATEN_FELDER, null),
    'token',
    [$meldung]
);
pruefe('Lesefehler: Formular sichtbar', str_contains($formularLesefehler, '<form') && str_contains($formularLesefehler, '<button type="submit">Speichern</button>'));
pruefe('Lesefehler: Konzept-Meldung im Formular', str_contains($formularLesefehler, 'Die Vereinsdaten konnten nicht gespeichert werden.'));
pruefe('Lesefehler: keine Verbindungsdetails im Formular', preg_match('/Attrappe|\.env|DB_|mysql|VC_CONFIG_DIR|Verbindung/i', $formularLesefehler) !== 1);

// Normalfall unveraendert: Formular mit Werten, ohne Lesefehler-Meldung.
$formularNormal = stammdaten_formular_html(
    ['name' => 'Testverein', 'kontakt_email' => '', 'kontakt_telefon' => ''],
    ['name' => 'Testverein', 'kontakt_email' => null, 'kontakt_telefon' => null],
    'token',
    []
);
pruefe('Normalfall: Formular vorhanden', str_contains($formularNormal, '<form') && str_contains($formularNormal, 'Speichern'));
pruefe('Normalfall: keine Lesefehler-Meldung', !str_contains($formularNormal, ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH));

// Quelltext: Seiten zeigen bei Lesefehler das Formular, speichern nur ausserhalb des Lesefehlers.
$stammdaten = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten.php');
$logo = (string) file_get_contents(__DIR__ . '/../web/admin/logo.php');

pruefe('Stammdaten: liest mit Fehlerstatus', str_contains($stammdaten, 'kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER)'));
pruefe('Stammdaten: kein Wrapper kern_vereinsdaten_lesen mehr', !str_contains($stammdaten, 'kern_vereinsdaten_lesen('));
pruefe('Stammdaten: Konzept-Meldung beim Speichern', str_contains($stammdaten, 'ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH'));
pruefe('Stammdaten: Formular bleibt (keine Ausblende-Meldung mehr)', str_contains($stammdaten, 'stammdaten_formular_html(') && !str_contains($stammdaten, 'admin_lesefehler_html'));
$posLesefehlerStammdaten = strpos($stammdaten, '\'POST\' && $lesefehler) {');
$posSpeichernStammdaten = strpos($stammdaten, '$zustand = stammdaten_post_verarbeiten(');
pruefe('Stammdaten: Speichern erst nach dem Lesefehler-Zweig', $posLesefehlerStammdaten !== false && $posSpeichernStammdaten !== false && $posLesefehlerStammdaten < $posSpeichernStammdaten);

pruefe('Logo: liest mit Fehlerstatus', str_contains($logo, "kern_vereinsdaten_lesen_status(['logo_pfad'])"));
pruefe('Logo: kein Wrapper kern_vereinsdaten_lesen mehr', !str_contains($logo, 'kern_vereinsdaten_lesen('));
pruefe('Logo: Konzept-Meldung beim Upload', str_contains($logo, 'ADMIN_MELDUNG_SPEICHERN_NICHT_MOEGLICH'));
pruefe('Logo: Formular bleibt (keine Ausblende-Meldung mehr)', str_contains($logo, '<form method="post"') && !str_contains($logo, 'admin_lesefehler_html'));
$posLesefehlerLogo = strpos($logo, '\'POST\' && $lesefehler) {');
$posUploadLogo = strpos($logo, '$ergebnis = kern_logo_hochladen(');
pruefe('Logo: Upload erst nach dem Lesefehler-Zweig', $posLesefehlerLogo !== false && $posUploadLogo !== false && $posLesefehlerLogo < $posUploadLogo);

echo $anzahl . ' Pruefungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
