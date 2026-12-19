<?php
declare(strict_types=1);

// Tests fuer Lesefehler getrennt von fehlendem Eintrag (Konzept Abschnitt 9).
// Ausfuehrung: php tests/lesefehler_test.php
// Keine Datenbank noetig: Attrappen ersetzen die Verbindung. VC_CONFIG_DIR zeigt auf einen nicht vorhandenen Ordner.

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/basis/seiten.php';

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

/* Attrappe: Abfrage liefert die angegebenen Zeilen (leer = kein Eintrag). */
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
                    public function fetch(): array|false
                    {
                        return $this->zeilen[0] ?? false;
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

$eintrag = ['id' => 7, 'titel' => 'Titel', 'datum' => '2026-12-18', 'anreisser' => 'Anriss', 'text' => 'Text'];

// Aktuelles-Detail: drei getrennte Zustaende
$lese = kern_aktuelles_einzel_oeffentlich(7, attrappe_fehler());
pruefe('Einzel: Lesefehler ergibt Status lesefehler', $lese['status'] === 'lesefehler');
$fehlt = kern_aktuelles_einzel_oeffentlich(7, attrappe_zeilen([]));
pruefe('Einzel: fehlender Eintrag ergibt nicht_gefunden', $fehlt['status'] === 'nicht_gefunden');
$da = kern_aktuelles_einzel_oeffentlich(7, attrappe_zeilen([$eintrag]));
pruefe('Einzel: vorhandener Eintrag ergibt gefunden mit Titel', $da['status'] === 'gefunden' && $da['eintrag']['titel'] === 'Titel');

// Lesefehler ist nicht "nicht gefunden"
pruefe('Einzel: Lesefehler ist nicht nicht_gefunden', $lese['status'] !== 'nicht_gefunden');

// Meldungen: Lesefehler ohne Satz des fehlenden Eintrags
$meldung = seite_lesefehler_html();
pruefe('Lesefehler-Meldung: Text gemaess Auftrag', str_contains($meldung, 'Die Inhalte können gerade nicht geladen werden. Bitte später erneut versuchen.'));
pruefe('Lesefehler-Meldung: nicht die 404-Meldung', !str_contains($meldung, 'Dieser Eintrag ist nicht verfügbar'));
pruefe('404-Meldung bleibt unveraendert', str_contains(seite_nicht_gefunden_html(), 'Dieser Eintrag ist nicht verfügbar.'));

// Quelltext: 404 nur im Zweig nicht_gefunden, Lesefehler mit 503 und eigener Meldung
$seite = (string) file_get_contents(__DIR__ . '/../web/aktuelles.php');
$pos404 = strpos($seite, 'http_response_code(404);');
$posNicht = strpos($seite, "=== 'nicht_gefunden'");
$posLese = strpos($seite, "=== 'lesefehler'");
pruefe('Seite: 404 genau einmal', $pos404 !== false && substr_count($seite, 'http_response_code(404);') === 1);
pruefe('Seite: 404 nur im Zweig nicht_gefunden', $posNicht !== false && $pos404 > $posNicht && $pos404 < ($posNicht + 200));
pruefe('Seite: Lesefehler mit 503 und eigener Meldung', $posLese !== false && str_contains($seite, 'http_response_code(503);') && str_contains($seite, 'seite_lesefehler_html()'));
pruefe('Seite: Lesefehler-Zweig vor dem 404-Zweig', $posLese !== false && $posNicht !== false && $posLese < $posNicht);

// Vereinsdaten: Lesefehler (null) getrennt von fehlender Angabe ([])
$vdFehler = kern_vereinsdaten_lesen_status(['kontakt_email'], attrappe_fehler());
pruefe('Vereinsdaten: Lesefehler ergibt null', $vdFehler === null);
$vdFehlt = kern_vereinsdaten_lesen_status(['kontakt_email'], attrappe_zeilen([]));
pruefe('Vereinsdaten: fehlende Angabe ergibt leeres Array (kein Lesefehler)', $vdFehlt === []);
$vdDa = kern_vereinsdaten_lesen_status(['kontakt_email'], attrappe_zeilen([['schluessel' => 'kontakt_email', 'wert' => 'info@example.invalid']]));
pruefe('Vereinsdaten: vorhandene Angabe wird gelesen', ($vdDa['kontakt_email'] ?? null) === 'info@example.invalid');
pruefe('Vereinsdaten: Wrapper liefert bei Lesefehler []', kern_vereinsdaten_lesen(['kontakt_email']) === []);
pruefe('Vereinsdaten: ohne Konfiguration ohne Datenbank ist es Lesefehler (null)', kern_vereinsdaten_lesen_status(['kontakt_email']) === null);

// Kontaktseite: Vereinsangaben-Lesefehler zeigt "derzeit nicht verfuegbar", fehlende Angaben "nicht angegeben"
$leer = ['name' => 'Ihr Verein', 'logo' => false, 'email' => '', 'telefon' => ''];
$kontaktLese = seite_kontakt_inhalt_html(['titel' => 'K', 'text' => 'Einleitung'], $leer, false, true);
pruefe('Kontakt: Lesefehler E-Mail = derzeit nicht verfügbar', substr_count($kontaktLese, 'derzeit nicht verfügbar') === 2);
pruefe('Kontakt: Lesefehler zeigt nicht "nicht angegeben"', !str_contains($kontaktLese, 'nicht angegeben'));
$kontaktFehlt = seite_kontakt_inhalt_html(['titel' => 'K', 'text' => 'Einleitung'], $leer, false, false);
pruefe('Kontakt: fehlende Angaben ohne Lesefehler = nicht angegeben', substr_count($kontaktFehlt, 'nicht angegeben') === 2);
pruefe('Kontakt: fehlende Angaben ohne Lesefehler zeigen nicht "derzeit"', !str_contains($kontaktFehlt, 'derzeit nicht verfügbar'));
$seitentextFehler = seite_kontakt_inhalt_html(null, $leer, true, false);
pruefe('Kontakt: Seitentext-Lesefehler betrifft E-Mail nicht', substr_count($seitentextFehler, 'nicht angegeben') === 2);
pruefe('Kontakt: Seitentext-Lesefehler zeigt Einleitungs-Meldung', str_contains($seitentextFehler, 'Die Einleitung kann derzeit nicht geladen werden.'));

// Startseiten-Platzhalter bleibt (vc_vereinsangaben unveraendert)
pruefe('Platzhalter Ihr Verein bleibt bei fehlender Datenbank', vc_vereinsangaben()['name'] === 'Ihr Verein');

// Keine Verbindungsdetails in Protokollmeldungen (Quelltext der Lesepfade)
$kernAkt = (string) file_get_contents(__DIR__ . '/../web/kern/aktuelles.php');
pruefe('Logs Aktuelles: kein getMessage im Lesepfad', !str_contains($kernAkt, "'VC Kern Aktuelles Lesefehler: ' . \$e->getMessage()"));
$kernVd = (string) file_get_contents(__DIR__ . '/../web/kern/vereinsdaten.php');
pruefe('Logs Vereinsdaten: kein getMessage und kein Pfad im Lesepfad', !str_contains($kernVd, 'DB-Fehler: ') && !str_contains($kernVd, "' . \$pfad . ' nicht lesbar"));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
