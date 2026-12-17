# Code-Audit: Dateien in Kern, Basis-Modul, Fachmodule und Altlasten

Asana-Aufgabe: [P2] Code-Audit: Dateien in Kern, Basis-Inhalte und Module einteilen (GID 1221371412629245)
Stand: Branch `staging`, Commit 4cf55c0 (Basis des Branchs `umsetzung/1221371412629245-code-audit`)
Grundlage: `docs/KONZEPT.md`, Abschnitt 3 (Module), Abschnitt 4 (Besitzer der Datentypen), Abschnitt 5.1 (Eigentuemer-Register).

Dieses Dokument ist eine Bestandsaufnahme. Es trifft keine fachlichen Entscheidungen und aendert keinen Code. Jede Aussage nennt eine Fundstelle (Datei:Zeile). Wo keine Fundstelle existiert, steht das ausdruecklich dort.

---

## 1. Dateizuordnung

Erfasst: 48 Dateien (ohne `.git`). Kategorien: Kern, Basis-Modul, Fachmodul, Deploy und Betrieb, Test, Dokumentation, Altlast.

### Repository-Wurzel und `.github/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `README.md` | Altlast | Projektbeschreibung. Nennt Ordner und Dokumente, die im Repo fehlen (siehe Befund B7). |
| `.github/workflows/deploy-staging.yml` | Deploy und Betrieb | Push auf `staging` (Pfade `web/**`, `deploy/**`, `db/migrations/**`): rsync nach Test-Server, Migrationen. |
| `.github/workflows/deploy.yml` | Deploy und Betrieb | Push auf `main` (Pfad `web/**`): rsync nach Produktion, ohne Migrationsstufe. |
| `.github/workflows/php-lint.yml` | Deploy und Betrieb | PHP-Syntaxpruefung (`php -l`) und Ausfuehrung aller `tests/*.php` bei Pull Requests. Keine Eigentuemer-Pruefung. |

### `base-modul/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `base-modul/.gitkeep` | Basis-Modul | Platzhalter, Ordner leer. Inhalt nicht gelesen (61 Byte). |

### `core/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `core/.gitkeep` | Kern | Platzhalter. Inhalt nicht gelesen (61 Byte). |
| `core/Gestaltung/CssVariablen.php` | Kern (ruhend, Phase 2) | Erzeugt CSS-Variablen aus Designwerten. Keine Einbindung in `web/` gefunden. |
| `core/Gestaltung/DesignSpeicher.php` | Kern (ruhend, Phase 2) | Liest und schreibt Designwerte in `vc_design_werte` (Schreibweg, siehe Abschnitt 2). Kein Aufrufer in `web/` gefunden. |
| `core/Gestaltung/DesignWerte.php` | Kern (ruhend, Phase 2) | Whitelists, Standardwerte und Kontrastpruefung der Designwerte. |
| `core/Gestaltung/schema.sql` | Kern (ruhend, Phase 2) | Tabelle `vc_design_werte`. Liegt ausserhalb `db/migrations/` (Konzept, Abschnitt 9). |
| `core/Gestaltung/templates/stil.php` | Kern (ruhend, Phase 2) | Template-Baustein, gibt CSS-Variablen im Seitenkopf aus. Kein Einbindungspunkt gefunden. |

### `db/migrations/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `db/migrations/.gitkeep` | Deploy und Betrieb | Platzhalter. Inhalt nicht gelesen (1 Byte). |
| `db/migrations/0001_vereinsdaten.sql` | Kern | Tabelle `kern_vereinsdaten` (Vereinsangaben). |
| `db/migrations/0002_vereinsdaten_protokoll.sql` | Kern | Tabelle `kern_vereinsdaten_protokoll` (Aenderungsprotokoll). |
| `db/migrations/0003_admin_benutzer.sql` | Kern | Tabelle `kern_admin_benutzer` (Adminkonten, nur Hash). |
| `db/migrations/0004_admin_anmeldeversuche.sql` | Kern | Tabelle `kern_admin_anmeldeversuche` (Ratenbremse). |

### `deploy/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `deploy/.gitkeep` | Deploy und Betrieb | Platzhalter. Inhalt nicht gelesen (61 Byte). |
| `deploy/admin_anlegen.php` | Deploy und Betrieb | CLI-Skript zum Anlegen eines Adminkontos (Schreibweg, siehe Abschnitt 2). |
| `deploy/backup/vc-backup.cron` | Deploy und Betrieb | Cron-Eintrag, taeglich 03:30, ruft `vc-backup.sh` auf. |
| `deploy/backup/vc-backup.sh` | Deploy und Betrieb | Taegliche `mysqldump`-Sicherung von `vc_app`, Aufbewahrung 14 Tage. |
| `deploy/migrate.sh` | Deploy und Betrieb | Wendet `db/migrations/*.sql` an, fuehrt Buch in `schema_migrations`. |
| `deploy/nginx/vc-staging.conf` | Deploy und Betrieb | Nginx-Konfiguration Test-Server (`test.vereinscockpit.app`, Zugangsschutz). |
| `deploy/nginx/vereins-cockpit.conf` | Deploy und Betrieb | Nginx-Konfiguration Produktion (Stand vor Certbot). |

### `docs/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `docs/KONZEPT.md` | Dokumentation | Konzept, verbindliche Grundlage fuer dieses Audit. |
| `docs/BETRIEB.md` | Dokumentation | Betriebsprotokoll (Server, Datenbanken, Staging). |
| `docs/README.md` | Altlast | Platzhalter: verweist auf den 90-Tage-Plan in Asana, "wird spaeter ersetzt". |
| `docs/gestaltung/kontrastpruefung.md` | Dokumentation | Beschreibung der Kontrastpruefung der Designwerte (Pull Request #8). |

### `module/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `module/.gitkeep` | Fachmodul | Platzhalter, Ordner leer. Inhalt nicht gelesen (61 Byte). Kein Fachmodul im Repo. |

### `tests/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `tests/admin_login_test.php` | Test | Passwortpruefung, CSRF, Sperrlogik, Konfig-Leser, Fehlerprotokoll (ohne Datenbank). |
| `tests/admin_logout_test.php` | Test | Logout nur per POST mit gueltigem CSRF-Token. |
| `tests/admin_passwort_test.php` | Test | Passwortregeln, Hash, Benutzername, Migration 0003. |
| `tests/anmeldung_konfig_test.php` | Test | Konfig-Leser der Anmeldung (Schluessel, Anfuehrungszeichen). Zweck aus der Kopfzeile; Details nicht vollstaendig geprueft (siehe Abschnitt 6). |
| `tests/anmeldung_ratenbremse_test.php` | Test | Ratenbremse: 5 Fehlversuche in 15 Minuten, Sperrende, Erfolg setzt zurueck. |
| `tests/gestaltung_test.php` | Test | Whitelists, Farbformat, Kontrastpruefung, CSS-Ausgabe. |
| `tests/logo_upload_test.php` | Test | Logo-Pruefung (Endung, Inhalt, 2 MB), Loeschen der alten Datei, Upload-Schutz. |
| `tests/stand_auswirkung_test.php` | Test | Stand-Pruefung (Konflikt), Auswirkungsanzeige, Pflicht-Stand. |
| `tests/vereinsdaten_protokoll_test.php` | Test | Aenderungslogik des Protokolls, Pflicht zum Benutzer, Migration 0002. |
| `tests/vereinsdaten_pruefen_test.php` | Test | Pruefregeln fuer Name, E-Mail, Telefon, Logo-Pfad. |

### `web/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `web/index.php` | Kern | Startseite. Liest Vereinsangaben ueber `kern_vereinsdaten_lesen()`. Feste Farben im Kopf (Befund B5). |
| `web/logo_anzeigen.php` | Kern | Liefert das Vereinslogo aus `uploads/` ausserhalb des Webroots. |

### `web/admin/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `web/admin/anmeldung_lib.php` | Kern | Anmeldung im Adminbereich: Sitzung, CSRF, Ratenbremse, Versuchsprotokoll. |
| `web/admin/index.php` | Kern | Startseite des Adminbereichs (nach Anmeldung). |
| `web/admin/login.php` | Kern | Anmeldeformular. |
| `web/admin/logo.php` | Kern | Logo-Upload im Adminbereich mit Stand-Pruefung. |
| `web/admin/logout.php` | Kern | Abmeldung (nur POST mit CSRF-Token). |

### `web/kern/`

| Pfad | Kategorie | Zweck |
|---|---|---|
| `web/kern/admin_passwort.php` | Kern | Pruefregeln fuer Benutzername und Passwort, Hash-Erzeugung. |
| `web/kern/logo.php` | Kern | Logo-Upload: Pruefung, Speichern, Ersetzen, Loeschen der alten Datei. |
| `web/kern/vereinsdaten.php` | Kern | Schnittstelle fuer Vereinsangaben (Lesen, Pruefen, Speichern mit Protokoll und Stand-Pruefung). |

---

## 2. Schreibwege gegen das Eigentuemer-Register

Gesucht wurde nach `INSERT`, `UPDATE`, `DELETE`, `REPLACE`, `DROP`, `TRUNCATE`, `ALTER`, `CREATE` sowie nach Dateisystem-Schreibzugriffen (`file_put_contents`, `unlink`, `mkdir`).

### 2.1 Datenbank-Schreibwege

| Fundstelle | Tabelle | Aufrufer | Besitzer laut Konzept Abschnitt 4 | Bewertung |
|---|---|---|---|---|
| `web/kern/vereinsdaten.php:316` | `kern_vereinsdaten` (INSERT ... ON DUPLICATE KEY UPDATE) | `kern_vereinsdaten_speichern()`, aufgerufen aus `web/kern/logo.php` und `web/admin/logo.php` | Kern (Vereinsangaben) | konform |
| `web/kern/vereinsdaten.php:319` | `kern_vereinsdaten_protokoll` (INSERT) | `kern_vereinsdaten_speichern()` | Kern (Protokoll der Vereinsangaben) | konform, Protokoll in derselben Transaktion |
| `web/admin/anmeldung_lib.php:203` | `kern_admin_anmeldeversuche` (INSERT) | `vc_admin_versuch_eintragen()`, aufgerufen aus `web/admin/login.php` | Kern | kein fremder Besitzer. Schreibt aber direkt aus dem Adminbereich, nicht ueber eine Kern-Schnittstelle (Abweichung A1) |
| `deploy/admin_anlegen.php:115` | `kern_admin_benutzer` (INSERT) | CLI-Skript | Kern (Benutzer) | konform |
| `core/Gestaltung/DesignSpeicher.php:66` und `:68` | `vc_design_werte` (INSERT ... ON DUPLICATE KEY UPDATE) | `DesignSpeicher::speichere()`, kein Aufrufer im Repo | Nicht in Abschnitt 4 definiert. Code nennt Kern (`core/Gestaltung/schema.sql:2`) | Luecke, kein Verstoss belegt (A2) |
| `deploy/migrate.sh:30`, `:42` | `schema_migrations` (CREATE, ALTER) | Migrationsskript | Nicht in Abschnitt 4 definiert | Luecke (A3) |
| `deploy/migrate.sh:93`, `:99`, `:104` | `schema_migrations` (INSERT, UPDATE) | Migrationsskript | Nicht in Abschnitt 4 definiert | Luecke (A3) |
| `db/migrations/0001_vereinsdaten.sql:2` | `kern_vereinsdaten` (CREATE) | Pipeline | Kern | konform |
| `db/migrations/0002_vereinsdaten_protokoll.sql:4` | `kern_vereinsdaten_protokoll` (CREATE) | Pipeline | Kern | konform |
| `db/migrations/0003_admin_benutzer.sql:3` | `kern_admin_benutzer` (CREATE) | Pipeline | Kern | konform |
| `db/migrations/0004_admin_anmeldeversuche.sql:3` | `kern_admin_anmeldeversuche` (CREATE) | Pipeline | Kern | konform |
| `core/Gestaltung/schema.sql:7` | `vc_design_werte` (CREATE) | manuell, nicht ueber `db/migrations/` | Siehe `DesignSpeicher.php` | Ablage abweichend von Konzept Abschnitt 9 (B4) |

Nicht gefunden: `DELETE`, `DROP`, `TRUNCATE` als ausgefuehrte Anweisung. Die Vorkommen in `deploy/migrate.sh:84` und `:86` sind die Pruefregel fuer Migrationen, keine Ausfuehrung.

### 2.2 Dateisystem-Schreibwege (keine Datenbank)

| Fundstelle | Vorgang | Besitzer | Bewertung |
|---|---|---|---|
| `web/kern/logo.php:104` | `file_put_contents` im Ordner `uploads/` | Kern (Logo der Vereinsangaben) | konform |
| `web/kern/logo.php:111` | `unlink`, Rueckbau bei fehlgeschlagenem Speichern | Kern | konform |
| `web/kern/logo.php:134` | `unlink` der alten Logo-Datei nach erfolgreichem Ersetzen | Kern | konform |

### 2.3 Ergebnis Eigentuemer-Register

- **Verstoesse (Datei schreibt Daten eines fremden Besitzers): 0.** Keine Fundstelle schreibt in Daten, die Abschnitt 4 einem anderen Modul zuweist.
- **Abweichungen und Luecken, die der Betreiber klaeren muss: 3** (A1 bis A3, siehe unten).
- **Automatische Pruefung nach Abschnitt 5.1: nicht vorhanden.** `.github/workflows/php-lint.yml` fuehrt nur `php -l` und `tests/*.php` aus. Es gibt keinen Test, der den Eigentuemer-Register prueft.

**A1, Adminbereich schreibt Anmeldeversuche direkt:** `web/admin/anmeldung_lib.php:203`. Abschnitt 4 sagt, der Adminbereich arbeitet "nur ueber Kern-Schnittstelle". Abschnitt 9 (Eintrag zur Adminbereich-Datenbankrechte) erlaubt `vc_admin` den direkten INSERT ausdruecklich. Die Stellen widersprechen sich. Entscheidung beim Betreiber.

**A2, Designwerte ohne Eigentuemer in Abschnitt 4:** `core/Gestaltung/DesignSpeicher.php:66`, `:68`. Abschnitt 9 sagt: "Der Eigentuemer der Designwerte (Abschnitt 4) wird bei Phase 2 festgelegt". Die Tabelle in Abschnitt 4 hat dazu keine Zeile.

**A3, Migrationsprotokoll ohne Eigentuemer:** `deploy/migrate.sh:30` bis `:104` (`schema_migrations`). Die Tabelle ist technisch, steht aber nicht in Abschnitt 4.

---

## 3. Fest verdrahtete TSG- und Server-Werte

Befund: Im Produktcode steht **kein Vereinsname**. Die Startseite zeigt den Platzhalter "Ihr Verein". Der Name "TSG Seckenhausen-Fahrenhorst" kommt nur in der Dokumentation vor (`docs/KONZEPT.md:7`, `README.md:22`).

| Kategorie | Wert | Fundstelle |
|---|---|---|
| Vereinsname | Platzhalter "Ihr Verein" | `web/index.php:23` |
| Vereinsname | Name im Konzept als Mandant | `docs/KONZEPT.md:7` |
| Domain (Produktion) | `vereinscockpit.app`, `www.vereinscockpit.app` | `deploy/nginx/vereins-cockpit.conf:9`, `:32`, `:33`; `docs/BETRIEB.md:43` |
| Domain (Test) | `test.vereinscockpit.app` | `deploy/nginx/vc-staging.conf:3`; `docs/BETRIEB.md:87` |
| Farben (Standardwerte) | `#1f4e79`, `#6b7785`, `#e0a100`, `#1a1a1a`, `#ffffff` | `core/Gestaltung/DesignWerte.php:19` bis `:23` |
| Farben (fest im Kopf) | `#ffffff`, `#1a1a1a`, `#1f4e79`, `#f2f2f2`, `#f7f7f7`, `#6b6b6b`, `#1a1a1a`, `#ffffff` | `web/index.php:36` bis `:43` (CSS-Variablen, nicht aus Designwerten) |
| Logo-Pfad (Regel) | Nur relativ unter `uploads/` | `web/kern/vereinsdaten.php` (Funktion `kern_logo_pfad_gueltig`) |
| Logo-Ordner (absolut, Kommentar) | `/var/www/vc-staging/uploads` | `web/kern/logo.php:18` |
| Logo-Platzhalter | Text "Logo" und Aria-Label | `web/index.php:134` |
| Konfigurationsdatei (Web) | `/etc/vc/web-db.env` | `web/kern/vereinsdaten.php:63` (Kommentare `:11`) |
| Konfigurationsdatei (Admin-Schreiben) | `/etc/vc/admin-db.env` | `web/kern/vereinsdaten.php:344`; `web/admin/anmeldung_lib.php:15` |
| Konfigurationsdatei (Anlegen) | `/etc/vc/anlegen-db.env` | `deploy/admin_anlegen.php:36` (Kommentar `:6`) |
| Webroot Test | `/var/www/vc-staging/public` | `deploy/nginx/vc-staging.conf:5`; `.github/workflows/deploy-staging.yml:36`, `:44`, `:52` |
| Webroot Produktion | `/var/www/vereins-cockpit/public` | `deploy/nginx/vereins-cockpit.conf:10`; `.github/workflows/deploy.yml:27` |
| Zugangsschutz-Datei | `/etc/nginx/.vc-staging-htpasswd` | `deploy/nginx/vc-staging.conf:9` |
| PHP-Socket | `/run/php/php8.3-fpm.sock` | `deploy/nginx/vc-staging.conf:22`; `deploy/nginx/vereins-cockpit.conf:20` |
| Sicherungsordner | `/var/backups/vc` | `deploy/backup/vc-backup.sh:7` |
| Sicherungsskript | `/usr/local/bin/vc-backup.sh` | `deploy/backup/vc-backup.cron:5` |
| Server-IP (nur Doku) | Adresse des Servers | `docs/BETRIEB.md:43`, `:87` |
| E-Mail-Adressen | Keine echten Adressen im Code. Nur Beispiel-Adressen in Tests (`example.org`) | `tests/vereinsdaten_protokoll_test.php:34`, `:35`, `:54`; `tests/vereinsdaten_pruefen_test.php:39` |

Hinweis: Die Werte in `web/index.php:36` bis `:43` sind nicht an die Designwerte gebunden. Konzept Abschnitt 6.1 verlangt, dass Designwerte als CSS-Variablen ausgegeben werden. Das ist in der Startseite nicht umgesetzt (B5).

---

## 4. Interne Werkzeuge (Aufgaben- und Kommentarverwaltung)

Befund: **Keine Fundstelle** fuer Aufgaben- oder Kommentarverwaltung im Produktcode. `core/`, `web/`, `base-modul/` und `module/` enthalten keinen solchen Code. `base-modul/` und `module/` sind leer.

Nur Fundstellen ausserhalb des Produkts:

| Fundstelle | Inhalt | Bewertung |
|---|---|---|
| `README.md:15` bis `:16` | "Asana-Projekt" fuer den Plan, "Technische Aufgaben: GitHub-Issues" | Projektsteuerung, nicht Produkt |
| `docs/README.md:3` | Verweis auf den 90-Tage-Plan in Asana | Projektsteuerung, nicht Produkt |
| `tests/admin_login_test.php:71`, `tests/anmeldung_konfig_test.php:43` und `:44` | Woertlich "Kommentar" in Testdaten (Konfigurationszeile) | kein Werkzeug |

Ausserdem: Die Module "Umfragen" und "Aufgabenverwaltung" (Konzept Abschnitt 3, Nr. 10 und 11) sind im Repo nicht angelegt. Es gibt also nichts zum Herausnehmen im Code.

---

## 5. Befunde und Vorschlag

Dieser Abschnitt beschreibt nur, was sich aus der Bestandsaufnahme ergibt. Entscheidungen trifft der Betreiber.

| Nr. | Befund | Fundstelle |
|---|---|---|
| B1 | Der automatische Eigentuemer-Test nach Konzept 5.1 fehlt im Repo. | `.github/workflows/php-lint.yml` |
| B2 | Eigentuemer fuer `vc_design_werte` und `schema_migrations` fehlt in Abschnitt 4. | Abschnitt 2, A2 und A3 |
| B3 | Adminbereich schreibt Anmeldeversuche direkt, nicht ueber eine Kern-Schnittstelle. Konzept widerspricht sich (Abschnitt 4 gegen Abschnitt 9). | `web/admin/anmeldung_lib.php:203` |
| B4 | Gestaltung ist ruhend (Konzept 9), liegt aber in `core/`. `schema.sql` liegt ausserhalb `db/migrations/`. Die Templates sind nicht eingebunden. | `core/Gestaltung/`, `core/Gestaltung/schema.sql:7` |
| B5 | Startseite nutzt feste Farben statt Designwerte. Das ist Phase-2-Thema. | `web/index.php:36` bis `:43` |
| B6 | Der Begriff "Basis-Modul" steht nicht in Konzept Abschnitt 3. `base-modul/` ist leer. Die Startseite liegt in `web/`, Konzept ordnet die Homepage dem Kern zu. | `docs/KONZEPT.md`, Abschnitt 3; `base-modul/.gitkeep` |
| B7 | `README.md` beschreibt Inhalte, die nicht im Repo liegen: `AGB`, `AVV`, `Datenschutz`, `Loeschkonzept` (in `docs/`), sowie Startseite und Impressum im Basis-Modul. Das ist die wichtigste Altlast in der Dokumentation. | `README.md:8` und `:11` |
| B8 | Ein Setup-Assistent fehlt. Vorhanden ist nur das CLI-Skript zum Anlegen eines Adminkontos. | `deploy/admin_anlegen.php` |
| B9 | Laut Betriebsprotokoll hat die GitHub-Umgebung `staging` eine Branch-Beschraenkung auf `main`. Konzept Abschnitt 8 sieht Deploy von `staging` vor. Das ist im Repo nicht pruefbar. | `docs/BETRIEB.md:87` |

**Vorschlag, Reihenfolge (keine Entscheidung):**

1. Betreiber klaert A1 bis A3 (Schreibweg Adminbereich, Eigentuemer Designwerte, Eigentuemer Migrationsprotokoll). Danach kann das Konzept Abschnitt 4 ergaenzt werden.
2. Der Eigentuemer-Test nach Konzept 5.1 wird als eigene Aufgabe angelegt. Er braucht eine Aenderung an `.github/workflows/` und ist deshalb dem Betreiber vorbehalten.
3. Begriff "Basis-Modul" klaeren: Gehoeren Startseite, Aktuelles, Kontakt, Impressum und Datenschutz in `base-modul/`, oder bleibt alles im Kern?
4. Entscheidung zu Gestaltung (B4): ruhend lassen, oder Ablage aendern (Schema nach `db/migrations/`, wenn Phase 2 beginnt).
5. `README.md` und `docs/README.md` bereinigen (B7).
6. Setup-Assistent als Folgeaufgabe (B8), nach Klaerung der Punkte 1 und 3.

Altlast-Kandidaten, die der Betreiber entscheidet: `README.md` (veraltete Angaben), `docs/README.md` (Platzhalter), `core/Gestaltung/` (ruhend, Phase 2). Gestrichen wird nichts in diesem PR.

---

## 6. Methode und Luecken

**Methode**

- Dateiliste: GitHub-Repository-Inhalt auf Branch `staging`, rekursiv.
- Inhalte: je Datei ueber den GitHub-Abruf gelesen. Zeilennummern wurden mit `grep -n` in lokalen Kopien ermittelt.
- Schreibwege: `grep -n -E "\b(INSERT|UPDATE|DELETE|REPLACE|DROP|TRUNCATE|ALTER|CREATE)\b"` ueber alle PHP-, SQL- und Shell-Dateien. Dateisystem: `file_put_contents|unlink|mkdir`.
- Fest verdrahtete Werte: Suche nach Vereinsname, Domains, Farbcodes, `/var/www`, `/etc/`, `/usr/local`, `@`, `uploads`, IP-Adressen.
- Werkzeuge: Suche nach `aufgabe|kommentar|todo|asana|umfrage|task` in PHP, Shell und YAML.

**Luecken (nicht geprueft oder unklar)**

- Fuenf Platzhalter `.gitkeep` (`base-modul/`, `core/`, `deploy/`, `module/`, `db/migrations/`): nur Dateinamen und Groesse erfasst, Inhalt nicht gelesen.
- `tests/anmeldung_konfig_test.php`: Der erste Abruf schlug fehl. Der Zweck steht in der Kopfzeile. Die Testfaelle wurden nicht vollstaendig ausgewertet. Die Kategorie "Test" ist gesichert, Details sind offen.
- `deploy/migrate.sh`: Der erste Abruf schlug fehl, der zweite war erfolgreich.
- Fachmodule aus Konzept Abschnitt 4 (Ehrenamt, Mannschaft, Platz, Spielplan, Training, Event, Finanzen, Medien) sind im Repo nicht vorhanden. Ihre Schreibwege konnten nicht geprueft werden.
- Lesezugriffe auf fremde Tabellen wurden nicht geprueft. Der Auftrag verlangte nur Schreibwege.
- GitHub-Einstellungen (Branch-Schutz, Umgebungen, Pruefer) sind nicht im Repo. Sie wurden nicht geprueft.
- Konzept-Verweise nennen Abschnitte, keine Zeilen.
