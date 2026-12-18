<?php
declare(strict_types=1);

// Tests fuer vc_config_dir() (Konfigurationsordner pro Umgebung, Umgebungsvariable VC_CONFIG_DIR).
// Ausfuehrung: php tests/konfig_pfad_test.php
// Keine Datenbank noetig. Beide Dateien, die die Funktion enthalten, werden geladen, um den function_exists-Schutz zu pruefen.

require_once __DIR__ . '/../web/kern/vereinsdaten.php';
require_once __DIR__ . '/../web/admin/anmeldung_lib.php';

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

// Setzt beide Quellen zurueck (Server-Variable und Umgebungsvariable).
function konfig_zuruecksetzen(): void
{
    unset($_SERVER['VC_CONFIG_DIR']);
    putenv('VC_CONFIG_DIR');
}

konfig_zuruecksetzen();
pruefe('ohne Variable: Standard /etc/vc', vc_config_dir() === '/etc/vc');

$_SERVER['VC_CONFIG_DIR'] = '/etc/vc-prod';
pruefe('$_SERVER gesetzt: /etc/vc-prod', vc_config_dir() === '/etc/vc-prod');
konfig_zuruecksetzen();

putenv('VC_CONFIG_DIR=/tmp/x');
pruefe('nur putenv gesetzt: /tmp/x', vc_config_dir() === '/tmp/x');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '/etc/vc-prod/';
pruefe('Schraegstrich am Ende wird entfernt', vc_config_dir() === '/etc/vc-prod');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '';
pruefe('leerer Wert in $_SERVER: Standard /etc/vc', vc_config_dir() === '/etc/vc');
konfig_zuruecksetzen();

putenv('VC_CONFIG_DIR=');
pruefe('leerer Wert in putenv: Standard /etc/vc', vc_config_dir() === '/etc/vc');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '/etc/vc-prod';
putenv('VC_CONFIG_DIR=/tmp/x');
pruefe('$_SERVER hat Vorrang vor putenv', vc_config_dir() === '/etc/vc-prod');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '   ';
pruefe('nur Leerzeichen: Standard /etc/vc', vc_config_dir() === '/etc/vc');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '/';
pruefe('nur Schraegstrich: /', vc_config_dir() === '/');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '//';
pruefe('nur Schraegstriche (zwei): /', vc_config_dir() === '/');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = 42;
pruefe('kein String in $_SERVER, getenv nicht gesetzt: Standard /etc/vc', vc_config_dir() === '/etc/vc');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = 'rel/pfad';
pruefe('relativer Pfad wird unveraendert zurueckgegeben (nur absolute Pfade sind sinnvoll)', vc_config_dir() === 'rel/pfad');
konfig_zuruecksetzen();

$_SERVER['VC_CONFIG_DIR'] = '/etc/vc-prod';
putenv('VC_CONFIG_DIR=/tmp/x');
pruefe('$_SERVER hat Vorrang vor putenv (zweiter Fall mit anderem Pfad)', vc_config_dir() === '/etc/vc-prod');
konfig_zuruecksetzen();

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
