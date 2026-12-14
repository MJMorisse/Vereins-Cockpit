<?php
declare(strict_types=1);

/*
 * Startseite. Vereinsdaten werden read-only aus kern_vereinsdaten gelesen
 * (Schema: db/migrations/0001_vereinsdaten.sql). Zugangsdaten: /etc/vc/web-db.env.
 * Fehler gehen nur ins error_log, die Seite zeigt dann Platzhalter.
 */

function vc_vereinsdaten(): array
{
    $daten = [];

    $cfg = @parse_ini_file('/etc/vc/web-db.env');
    if ($cfg === false) {
        error_log('VC Startseite: /etc/vc/web-db.env nicht lesbar, Platzhalter werden angezeigt.');
        return $daten;
    }

    try {
        $dsn = 'mysql:host=' . ($cfg['DB_HOST'] ?? 'localhost')
             . ';dbname=' . ($cfg['DB_NAME'] ?? '')
             . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $stmt = $pdo->prepare("SELECT schluessel, wert FROM kern_vereinsdaten WHERE schluessel IN ('name', 'logo_pfad', 'kontakt_email', 'kontakt_telefon')");
        $stmt->execute();

        foreach ($stmt->fetchAll() as $zeile) {
            $daten[$zeile['schluessel']] = $zeile['wert'];
        }
    } catch (PDOException $e) {
        error_log('VC Startseite DB-Fehler: ' . $e->getMessage());
    }

    return $daten;
}

/* Liefert den escapten Wert oder den Platzhalter, wenn der Wert fehlt oder leer ist. */
function vc_wert(array $daten, string $schluessel, string $platzhalter): string
{
    $wert = $daten[$schluessel] ?? null;
    if ($wert === null || trim((string) $wert) === '') {
        return htmlspecialchars($platzhalter, ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars((string) $wert, ENT_QUOTES, 'UTF-8');
}

$vd = vc_vereinsdaten();
$vereinsname   = vc_wert($vd, 'name', 'Ihr Verein');
$logoPfad      = trim((string) ($vd['logo_pfad'] ?? ''));
$kontaktEmail  = trim((string) ($vd['kontakt_email'] ?? ''));
$kontaktTel    = trim((string) ($vd['kontakt_telefon'] ?? ''));
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $vereinsname ?> - Startseite</title>
<style>
:root {
  --farbe-hintergrund: #ffffff;
  --farbe-text: #1a1a1a;
  --farbe-akzent: #1f4e79;
  --farbe-kopf-hintergrund: #f2f2f2;
  --farbe-box-hintergrund: #f7f7f7;
  --farbe-rahmen: #6b6b6b;
  --farbe-fuss-hintergrund: #1a1a1a;
  --farbe-fuss-text: #ffffff;
}
* { box-sizing: border-box; }
body {
  margin: 0;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 1rem;
  line-height: 1.6;
  color: var(--farbe-text);
  background: var(--farbe-hintergrund);
}
header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.5rem;
  background: var(--farbe-kopf-hintergrund);
  border-bottom: 2px solid var(--farbe-akzent);
}
.logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 96px;
  height: 96px;
  border: 2px dashed var(--farbe-rahmen);
  background: var(--farbe-hintergrund);
  color: var(--farbe-text);
  font-size: 0.875rem;
  text-align: center;
}
.logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
header h1 {
  margin: 0;
  font-size: 1.75rem;
  color: var(--farbe-akzent);
}
main {
  max-width: 1080px;
  margin: 0 auto;
  padding: 1.5rem;
}
.intro {
  font-size: 1.125rem;
  margin-bottom: 2rem;
}
.bereiche {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 1.25rem;
}
.bereich {
  padding: 1.25rem;
  background: var(--farbe-box-hintergrund);
  border: 1px solid var(--farbe-rahmen);
  border-radius: 6px;
}
.bereich h2 {
  margin: 0 0 0.5rem 0;
  font-size: 1.25rem;
  color: var(--farbe-akzent);
}
.bereich p {
  margin: 0;
}
footer {
  margin-top: 3rem;
  padding: 1rem 1.5rem;
  background: var(--farbe-fuss-hintergrund);
  color: var(--farbe-fuss-text);
}
footer .fuss-inhalt {
  max-width: 1080px;
  margin: 0 auto;
  display: flex;
  flex-wrap: wrap;
  gap: 1.5rem;
}
@media (max-width: 600px) {
  header h1 { font-size: 1.4rem; }
  .intro { font-size: 1rem; }
}
</style>
</head>
<body>
<header>
  <div class="logo" role="img" aria-label="Logo-Platzhalter">
<?php if ($logoPfad !== ''): ?>
    <img src="<?= htmlspecialchars($logoPfad, ENT_QUOTES, 'UTF-8') ?>" alt="Logo <?= $vereinsname ?>">
<?php else: ?>
    Logo
<?php endif; ?>
  </div>
  <h1><?= $vereinsname ?></h1>
</header>
<main>
  <p class="intro">Willkommen auf der Homepage Ihres Vereins. Die Seite wird gerade eingerichtet.</p>
  <div class="bereiche">
    <section class="bereich">
      <h2>Termine</h2>
      <p>folgt in K&uuml;rze</p>
    </section>
    <section class="bereich">
      <h2>Mannschaften</h2>
      <p>folgt in K&uuml;rze</p>
    </section>
    <section class="bereich">
      <h2>Aktuelles</h2>
      <p>folgt in K&uuml;rze</p>
    </section>
  </div>
</main>
<footer>
  <div class="fuss-inhalt">
    <span>Impressum</span>
    <span>Datenschutz</span>
    <span>E-Mail: <?= $kontaktEmail !== '' ? htmlspecialchars($kontaktEmail, ENT_QUOTES, 'UTF-8') : 'folgt' ?></span>
    <span>Telefon: <?= $kontaktTel !== '' ? htmlspecialchars($kontaktTel, ENT_QUOTES, 'UTF-8') : 'folgt' ?></span>
  </div>
</footer>
</body>
</html>
