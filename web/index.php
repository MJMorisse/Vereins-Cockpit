<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ihr Verein - Startseite</title>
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
  <div class="logo" role="img" aria-label="Logo-Platzhalter">Logo</div>
  <h1>Ihr Verein</h1>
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
  </div>
</footer>
</body>
</html>
