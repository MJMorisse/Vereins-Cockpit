<?php
declare(strict_types=1);

// Tests Korrekturrunde 2 (Asana 1221371281974180): Stand-Pruefung nur bei geaendertem Feld, Lesefehler je Seite.
// Ausfuehrung: php tests/seitentexte_fehler_test.php
// Keine Datenbank: alle Verbindungen sind Attrappen (optionaler Parameter $verbindung).

$_SERVER['VC_CONFIG_DIR'] = sys_get_temp_dir() . '/vc_test_kein_ordner_' . getmypid();

require_once __DIR__ . '/../web/basis/seiten.php';

/* Attrappe fuer eine Verbindung: haelt den Datenstand im Speicher, schreibt nichts. */
final class TestVerbindung
{
    public array $seitentexte = [];
    public array $protokoll = [];
    public int $updates = 0;
    private bool $tx = false;

    public function __construct(array $seitentexte = [])
    {
        $this->seitentexte = $seitentexte;
    }

    public function query(string $sql): TestAnweisung
    {
        return new TestAnweisung($this, $sql);
    }

    public function prepare(string $sql): TestAnweisung
    {
        return new TestAnweisung($this, $sql);
    }

    public function beginTransaction(): bool
    {
        $this->tx = true;
        return true;
    }

    public function commit(): bool
    {
        $this->tx = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->tx = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->tx;
    }

    public function lastInsertId(): string
    {
        return '0';
    }
}

/* Attrappe fuer eine Anweisung. Erkennt nur die Abfragen, die der Kern fuer Seitentexte benutzt. */
final class TestAnweisung
{
    private array $params = [];

    public function __construct(private TestVerbindung $verbindung, private string $sql)
    {
    }

    public function execute(array $params = []): bool
    {
        $this->params = $params;
        if (str_starts_with($this->sql, 'UPDATE kern_seitentexte ')) {
            $this->verbindung->seitentexte[$params[2]] = ['titel' => $params[0], 'text' => $params[1]];
            $this->verbindung->updates++;
        } elseif (str_starts_with($this->sql, 'INSERT INTO kern_seitentexte_protokoll')) {
            $this->verbindung->protokoll[] = $params;
        }
        return true;
    }

    public function fetch(): array|false
    {
        if (str_starts_with($this->sql, 'SELECT titel, text FROM kern_seitentexte')) {
            return $this->verbindung->seitentexte[$this->params[0]] ?? false;
        }
        return false;
    }

    public function fetchAll(): array
    {
        $zeilen = [];
        foreach ($this->verbindung->seitentexte as $schluessel => $t) {
            $zeilen[] = ['schluessel' => $schluessel, 'titel' => $t['titel'], 'text' => $t['text']];
        }
        return $zeilen;
    }
}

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

$verein = ['name' => 'Musterverein', 'email' => '', 'telefon' => '', 'logo' => false];

// Lesefehler: Verbindung schlaegt fehl (Attrappe wirft)
$fehlerVerbindung = static function (string $datei): object {
    throw new RuntimeException('Verbindung abgelehnt');
};
$leer = new TestVerbindung([]);
$leerVerbindung = static fn(string $datei): object => $leer;
$voll = new TestVerbindung(['impressum' => ['titel' => 'Impressum', 'text' => 'Text']]);
$vollVerbindung = static fn(string $datei): object => $voll;

pruefe('Lesen: Fehler liefert null', kern_seitentexte_lesen($fehlerVerbindung) === null);
pruefe('Lesen: leerer Bestand liefert [] (nicht null)', kern_seitentexte_lesen($leerVerbindung) === []);
pruefe('Lesen: Daten werden geliefert', (kern_seitentexte_lesen($vollVerbindung)['impressum']['titel'] ?? '') === 'Impressum');
pruefe('Aktuelles-Liste: Fehler liefert null', kern_aktuelles_liste_oeffentlich($fehlerVerbindung) === null);
pruefe('Aktuelles-Liste: leerer Bestand liefert []', kern_aktuelles_liste_oeffentlich($leerVerbindung) === []);

// Seiten je Fehlerfall (ohne Datenbank, nur die reinen Funktionen)
$textFehler = seite_text_inhalt_html(null, true);
$textLeer = seite_text_inhalt_html(null, false);
pruefe('Impressum/Datenschutz: Fehler ungleich leer', $textFehler !== $textLeer);
pruefe('Impressum/Datenschutz: Fehler ohne Satz des leeren Falls', !str_contains($textFehler, 'nicht verfügbar'));

$startFehler = seite_start_inhalt_html(null);
pruefe('Startseite: Fehler ohne "Derzeit" und "keine Meldungen"', !str_contains($startFehler, 'Derzeit') && !str_contains($startFehler, 'keine Meldungen'));
pruefe('Startseite: leer zeigt "Derzeit keine Meldungen"', str_contains(seite_start_inhalt_html([]), 'Derzeit keine Meldungen'));

$listeFehler = seite_aktuelles_liste_html(null);
pruefe('Aktuelles: Fehler ohne "Derzeit gibt es keine Meldungen"', !str_contains($listeFehler, 'Derzeit gibt es keine Meldungen'));
pruefe('Aktuelles: Fehler ungleich leer', $listeFehler !== seite_aktuelles_liste_html([]));

pruefe('Kontakt: Seitentext-Fehler kennzeichnet E-Mail/Telefon nicht als Lesefehler (leere Angaben bleiben nicht angegeben)', substr_count(seite_kontakt_inhalt_html(null, $verein, true), 'nicht angegeben') === 2 && !str_contains(seite_kontakt_inhalt_html(null, $verein, true), 'derzeit nicht verfügbar'));
pruefe('Kontakt: leer zeigt weiter "nicht angegeben"', str_contains(seite_kontakt_inhalt_html(null, $verein, false), 'nicht angegeben'));

// Meldungen ohne Verbindungsdetails
foreach ([$textFehler, $startFehler, $listeFehler, seite_kontakt_inhalt_html(null, $verein, true)] as $html) {
    foreach (['SQLSTATE', 'mysql', 'DB_', 'Verbindung abgelehnt', 'host'] as $detail) {
        pruefe('Meldung ohne Verbindungsdetail: ' . $detail, !str_contains($html, $detail));
    }
}

// Stand-Pruefung beim Speichern (Attrappe, kein Schreiben in eine echte Datenbank)
$stand = ['titel' => 'Impressum', 'text' => 'Alter Text'];

$dritterTitel = new TestVerbindung(['impressum' => ['titel' => 'Dritter Titel', 'text' => 'Alter Text']]);
$r1 = kern_seitentext_speichern('impressum', ['titel' => 'Impressum', 'text' => 'Neuer Text'], 'admin', $stand, static fn(string $d): object => $dritterTitel);
pruefe('Stand: Dritter aendert nur Titel, Text bleibt speicherbar', $r1['ok'] === true);
pruefe('Stand: Titel des Dritten bleibt erhalten, Text gespeichert', ($dritterTitel->seitentexte['impressum']['titel'] ?? '') === 'Dritter Titel' && ($dritterTitel->seitentexte['impressum']['text'] ?? '') === 'Neuer Text');
pruefe('Stand: Protokoll nur fuer text', count($dritterTitel->protokoll) === 1 && $dritterTitel->protokoll[0][1] === 'text');

$dritterText = new TestVerbindung(['impressum' => ['titel' => 'Impressum', 'text' => 'Dritter Text']]);
$r2 = kern_seitentext_speichern('impressum', ['titel' => 'Neu', 'text' => 'Alter Text'], 'admin', $stand, static fn(string $d): object => $dritterText);
pruefe('Stand: Dritter aendert nur Text, Titel-Aenderung speicherbar', $r2['ok'] === true);
pruefe('Stand: Text des Dritten wird nicht ueberschrieben', ($dritterText->seitentexte['impressum']['text'] ?? '') === 'Dritter Text');

$konflikt = new TestVerbindung(['impressum' => ['titel' => 'Dritter Titel', 'text' => 'Alter Text']]);
$r3 = kern_seitentext_speichern('impressum', ['titel' => 'Mein Titel', 'text' => 'Neuer Text'], 'admin', $stand, static fn(string $d): object => $konflikt);
pruefe('Stand: geaenderter Titel mit Konflikt wird abgelehnt', ($r3['konflikt'] ?? false) === true && $r3['ok'] === false && $konflikt->updates === 0);

$r4 = kern_seitentext_speichern('impressum', ['titel' => 'Impressum', 'text' => 'Neuer Text'], 'admin', $stand, $fehlerVerbindung);
pruefe('Speichern bei Verbindungsfehler: nicht gespeichert, ohne Verbindungsdetail', $r4['ok'] === false && !str_contains(implode(' ', $r4['fehler']), 'Verbindung'));

echo $anzahl . ' Prüfungen, ' . count($fehlgeschlagen) . " fehlgeschlagen.\n";
foreach ($fehlgeschlagen as $name) {
    echo 'FEHLER: ' . $name . "\n";
}
exit($fehlgeschlagen === [] ? 0 : 1);
