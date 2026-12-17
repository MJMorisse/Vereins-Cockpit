// Screenshots der geaenderten Seiten (Konzept Abschnitt 8, Schritt 3).
// Laeuft im Workflow .github/workflows/screenshots.yml gegen den lokalen PHP-Server.
//
// Seitenzuordnung: Datei -> URLs. Neue Seiten hier eintragen, sonst wird nur die
// Startseite gerendert. Seiten unter web/admin/ (ausser login.php) brauchen eine
// Anmeldung und werden uebersprungen, weil die CI keine Zugangsdaten haben soll.

const { chromium } = require('playwright');
const fs = require('fs');
const { execSync } = require('child_process');

const BASIS_URL = process.env.BASIS_URL || 'http://127.0.0.1:8080';
const BASIS_BRANCH = process.env.GITHUB_BASE_REF || 'staging';

// Datei -> Liste von URLs.
const ZUORDNUNG = {
  'web/index.php': ['/'],
  'web/admin/login.php': ['/admin/login.php'],
  'web/logo_anzeigen.php': ['/logo_anzeigen.php'],
};

const RUECKFALL = ['/'];
const BRAUCHT_ANMELDUNG = /^web\/admin\/(?!login\.php$).*\.php$/;

function geaenderteDateien() {
  try {
    const ausgabe = execSync(`git diff --name-only origin/${BASIS_BRANCH}...HEAD`, { encoding: 'utf8' });
    return ausgabe.split('\n').map((z) => z.trim()).filter(Boolean);
  } catch (fehler) {
    console.log('Diff nicht ermittelbar, nutze Rueckfallseiten: ' + fehler.message);
    return [];
  }
}

(async () => {
  const dateien = geaenderteDateien().filter((d) => d.startsWith('web/'));
  console.log('Geaenderte Dateien unter web/: ' + (dateien.join(', ') || '(keine)'));

  const seiten = new Set();
  const uebersprungen = [];
  for (const datei of dateien) {
    if (BRAUCHT_ANMELDUNG.test(datei)) {
      uebersprungen.push(datei);
      continue;
    }
    (ZUORDNUNG[datei] || []).forEach((url) => seiten.add(url));
  }
  if (seiten.size === 0) {
    RUECKFALL.forEach((url) => seiten.add(url));
  }

  console.log('Seiten: ' + [...seiten].join(', '));
  if (uebersprungen.length > 0) {
    console.log('Uebersprungen (Anmeldung noetig): ' + uebersprungen.join(', '));
  }

  fs.mkdirSync('screenshots', { recursive: true });

  const breiten = [
    [1280, 800, '1280'],
    [390, 844, '390'],
  ];

  const browser = await chromium.launch();
  try {
    for (const [breite, hoehe, kennung] of breiten) {
      const context = await browser.newContext({ viewport: { width: breite, height: hoehe } });
      const page = await context.newPage();
      for (const url of seiten) {
        const name = url === '/' ? 'startseite' : url.replace(/[^a-z0-9]+/gi, '-').replace(/^-+|-+$/g, '');
        const ziel = `screenshots/${name}-${kennung}.png`;
        const antwort = await page.goto(BASIS_URL + url, { waitUntil: 'networkidle' });
        const status = antwort === null ? 'kein Status' : antwort.status();
        console.log(`${url} (${kennung}px) Status ${status} -> ${ziel}`);
        await page.screenshot({ path: ziel, fullPage: true });
      }
      await context.close();
    }
  } finally {
    await browser.close();
  }

  const uebersicht = [
    'Gerenderte Seiten:',
    ...[...seiten].map((url) => BASIS_URL + url),
    '',
    'Breiten: 1280x800 und 390x844',
    'Uebersprungen (Anmeldung noetig): ' + (uebersprungen.join(', ') || 'keine'),
  ].join('\n');
  fs.writeFileSync('screenshots/uebersicht.txt', uebersicht + '\n');
  console.log(uebersicht);
})().catch((fehler) => {
  console.error('Screenshots fehlgeschlagen: ' + fehler.message);
  process.exit(1);
});
