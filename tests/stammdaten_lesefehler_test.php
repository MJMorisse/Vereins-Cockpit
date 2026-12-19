<?php
declare(strict_types=1);

// Tests fuer P1-02: Lesefehler im Adminbereich (Stammdaten und Logo).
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

// Meldung bei Lesefehler: vorhanden, ohne Formular, ohne Verbindungsdetails.
$meldung = admin_lesefehler_html();
pruefe('Meldung: Text vorhanden', str_contains($meldung, 'derzeit nicht verfügbar'));
pruefe('Meldung: kein Formular', !str_contains($meldung, '<form') && !str_contains($meldung, '<input'));
pruefe('Meldung: keine Verbindungsdetails', !str_contains($meldung, 'Attrappe') && !str_contains($meldung, '.env'));

// Normalfall unveraendert: Stammdaten-Formular mit Speichern-Knopf bleibt vorhanden.
$formular = stammdaten_formular_html(['name' => 'Testverein', 'kontakt_email' => '', 'kontakt_telefon' => ''], ['name' => 'Testverein', 'kontakt_email' => null, 'kontakt_telefon' => null], 'token', []);
pruefe('Normalfall: Formular vorhanden', str_contains($formular, '<form') && str_contains($formular, 'Speichern'));

// Quelltext: Seiten nutzen den Fehlerstatus und nicht mehr den Wrapper, der Lesefehler als [] verbirgt.
$stammdaten = (string) file_get_contents(__DIR__ . '/../web/admin/stammdaten.php');
$logo = (string) file_get_contents(__DIR__ . '/../web/admin/logo.php');
pruefe('Stammdaten: liest mit Fehlerstatus', str_contains($stammdaten, 'kern_vereinsdaten_lesen_status(STAMMDATEN_FELDER)'));
pruefe('Stammdaten: kein Wrapper kern_vereinsdaten_lesen mehr', !str_contains($stammdaten, 'kern_vereinsdaten_lesen('));
pruefe('Stammdaten: Speichern nur ohne Lesefehler', str_contains($stammdaten, '!$lesefehler && ($_SERVER'));
pruefe('Logo: liest mit Fehlerstatus', str_contains($logo, "kern_vereinsdaten_lesen_status(['logo_pfad'])"));
pruefe('Logo: kein Wrapper kern_vereinsdaten_lesen mehr', !str_contains($logo, 'kern_vereinsdaten_lesen('));
pruefe('Logo: Upload nur ohne Lesefehler', str_contains($logo, '!$lesefehler && ($_SERVER'));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
