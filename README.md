# Vereins-Cockpit (VC)

Modulare Homepage- und Verwaltungsplattform fuer Vereine. Erster Mandant: TSG Seckenhausen-Fahrenhorst e.V. Die TSG-Live-Website ist nicht Teil dieses Repositories.

Dieser README beschreibt den Stand des Basis-Moduls (Pull Request #70, Branch `umsetzung/1221371281974180-basis-modul`). Verbindlich ist `docs/KONZEPT.md`.

## Ordnerstruktur

- `web/`: Webroot-Inhalt. Oeffentliche Seiten, Adminbereich, Bausteine und Kern-Schnittstellen (siehe unten).
- `web/basis/`: Gemeinsame Bausteine der oeffentlichen Seiten: `vorlage.php` (Kopf, Fusszeile, Hauptmenue `VC_MENUE`), `seiten.php` (Seiteninhalte als Funktionen), `style.css` (Farben und Schriften als CSS-Variablen).
- `web/kern/`: Kern-Schnittstellen (Datenzugriff und Logik): `vereinsdaten.php`, `seitentexte.php`, `aktuelles.php`, `logo.php`, `admin_passwort.php`. Nach Konzept 5.8 sind sie nicht direkt aufrufbar; die Sperre in `deploy/nginx/` prueft `tests/sicherheit_test.php`.
- `web/admin/`: Adminbereich (Anmeldung, Stammdaten, Logo, Inhalte, Aktuelles). Die Dateien `*_lib.php` sind interne Logik.
- `core/`: Enthaelt nur `Gestaltung/` (Designwerte). Das ist Phase 2 und in Phase 1 nicht in Benutzung (Konzept 9).
- `base-modul/` und `module/`: Leer (nur `.gitkeep`). Dort liegen keine Bausteine. Die Bausteine des Basis-Moduls liegen in `web/`.
- `db/migrations/`: Migrationen `0001` bis `0005`. Die Migrationen laufen ueber `deploy/migrate.sh`.
- `deploy/`: Deploy- und Provisionierungs-Skripte, Backup (`backup/`), Nginx-Konfiguration (`nginx/`).
- `tests/`: PHP-Tests. `php-lint.yml` fuehrt alle `tests/*.php` aus.
- `docs/`: `KONZEPT.md` (verbindlich), `BETRIEB.md` (Betriebsprotokoll), `CODE-AUDIT.md`, `gestaltung/kontrastpruefung.md`, `README.md` (Verweis auf den 90-Tage-Plan in Asana). Rechtstexte (AGB, AVV, Loeschkonzept) sind in diesem Repository nicht vorhanden.
- `.github/workflows/`: CI und Deployment.

## Oeffentliche Seiten

| Seite | Datei | Inhalt |
|---|---|---|
| Startseite | `web/index.php` | Begruessung, Bereiche Termine und Mannschaften (Platzhalter "folgt in Kuerze"), die drei neuesten veroeffentlichten Aktuelles-Eintraege |
| Aktuelles | `web/aktuelles.php` | Liste der veroeffentlichten Eintraege. Detailansicht mit `?id=`. Unbekannte oder nicht veroeffentlichte ID: HTTP 404 |
| Kontakt | `web/kontakt.php` | Einleitung aus den Seitentexten, Name, E-Mail, Telefon und Logo aus den Vereinsangaben. Kein Kontaktformular |
| Impressum | `web/impressum.php` | Text aus `kern_seitentexte` (Schluessel `impressum`). Ohne Text: sichtbarer Hinweis |
| Datenschutz | `web/datenschutz.php` | Text aus `kern_seitentexte` (Schluessel `datenschutz`) |

Alle Seiten nutzen die gemeinsame Vorlage. Eine neue Seite ist ein Eintrag in `VC_MENUE` (`web/basis/vorlage.php`). Schlaegt die Vereinsabfrage fehl, erscheint der Platzhalter "Ihr Verein". Ausgaben laufen ueber `vc_e()` (Maskierung).

Seitentexte werden ueber die Kern-Schnittstelle `web/kern/seitentexte.php` gelesen, Aktuelles ueber `web/kern/aktuelles.php`. Die Seiten selbst fuehren kein SQL aus.

## Adminbereich

Alle Seiten verlangen eine Anmeldung. Schreibende Seiten pruefen zusaetzlich ein CSRF-Token.

| Seite | Datei | Zweck |
|---|---|---|
| Anmeldung | `web/admin/login.php`, `logout.php` | Anmelden und Abmelden |
| Uebersicht | `web/admin/index.php` | Links zu den Bereichen |
| Stammdaten | `web/admin/stammdaten.php` | Name, Kontakt-E-Mail, Kontakt-Telefon der Vereinsangaben |
| Logo | `web/admin/logo.php` | Logo-Upload (PNG, JPG oder WebP, hoechstens 2 MB) |
| Inhalte | `web/admin/inhalte.php` | Impressum, Datenschutz und Kontakt-Einleitung pflegen. Pflichtfelder Titel und Text. Status "gespeichert" bzw. "nicht gespeichert". Aenderungen werden je Feld im Protokoll `kern_seitentexte_protokoll` festgehalten |
| Aktuelles | `web/admin/aktuelles.php` | Eintraege anlegen, aendern, loeschen und veroeffentlichen. Auch unveroeffentlichte Eintraege sind hier sichtbar. Loeschen ohne Bestaetigungsdialog |

Das Aenderungsprotokoll wird geschrieben, im Adminbereich aber noch nicht angezeigt.

## Datenbank (Migration 0005)

`db/migrations/0005_inhalte_aktuelles.sql` legt an:

- `kern_seitentexte`: Impressum, Datenschutz, Kontakt-Einleitung
- `kern_seitentexte_protokoll`: Aenderungsprotokoll je geaendertem Feld
- `kern_aktuelles`: Aktuelles-Eintraege mit Veroeffentlichungs-Status

Die Migration ist wiederholbar und loescht keine Daten. Sie legt Platzhalter-Texte fuer Impressum und Datenschutz an.

### Datenbankrechte (vom Betreiber zu vergeben)

Die Rechte vergibt der Betreiber. Agenten haben keinen Datenbankzugang.

- `vc_web`: `SELECT` auf `kern_seitentexte` und `kern_aktuelles`
- `vc_admin`: `SELECT` und `UPDATE` auf `kern_seitentexte`; `INSERT` auf `kern_seitentexte_protokoll`; `SELECT`, `INSERT`, `UPDATE` und `DELETE` auf `kern_aktuelles`
- Fuer die spaetere Anzeige des Aenderungsprotokolls im Adminbereich zusaetzlich: `vc_admin` `SELECT` auf `kern_seitentexte_protokoll`

## Platzhalter vor der Produktion

Impressum und Datenschutz sind bis zur Ersetzung klar markierte Platzhaltertexte ("PLATZHALTER: Dieser Text ist noch nicht rechtlich geprueft ..."). Vor einer Produktionsfreigabe muessen sie durch geprueften Text ersetzt werden, im Adminbereich unter "Inhalte". Das ist keine Rechtsberatung durch Agenten. Rechtstexte gehoeren nicht in Code oder Dokumentation.

## Offene Punkte

1. **Aufraeumen Bausteine:** `web/basis/seiten.php` und `web/basis/vorlage.php` stehen befristet in `ERLAUBTE_EINSTIEGE` in `tests/sicherheit_test.php`. Grund: Agenten koennen keine Dateien loeschen. Geplant ist, die Bausteine nach `web/kern/basis/` zu verschieben und danach die Eintraege zu entfernen. Offen.
2. **Protokoll-Anzeige:** Das Aenderungsprotokoll ist im Adminbereich noch nicht sichtbar (siehe Datenbankrechte oben).
3. **Konzept:** `docs/KONZEPT.md` nennt in Abschnitt 4 (Eigentuemer) und Abschnitt 9 (Datenbank-Benutzer) die drei neuen Tabellen noch nicht. Das ist eine Konzept-Aenderung und gehoert in einen eigenen Pull Request.
4. **Platzhalter:** Impressum und Datenschutz vor der Produktion ersetzen (siehe oben).

## Projektsteuerung

- Asana-Projekt: [VC] 90-Tage-Plan (Workspace Vereins-Cockpit)
- Technische Aufgaben: GitHub-Issues

## Regeln

- Keine Zugangsdaten im Repository. Geheimnisse liegen in Umgebungsvariablen auf dem Server bzw. in Konfigurationsdateien unter `VC_CONFIG_DIR`.
- Produktive Aenderungen nur nach Freigabe durch den Projektinhaber.
