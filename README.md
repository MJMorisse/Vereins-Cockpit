# Vereins-Cockpit (VC)

Modulare Homepage- und Verwaltungsplattform fuer Vereine. Erster Mandant: TSG Seckenhausen-Fahrenhorst e.V. Die TSG-Live-Website ist nicht Teil dieses Repositories.

Dieser README beschreibt den Stand des Basis-Moduls (Pull Request #70, Branch `umsetzung/1221371281974180-basis-modul`) und die Personenbasis im Adminbereich (Pull Request #92, Branch `umsetzung/1221700413540613-personenbasis`, noch nicht in `main`). Verbindlich ist `docs/KONZEPT.md`.

## Ordnerstruktur

- `web/`: Webroot-Inhalt. Oeffentliche Seiten, Adminbereich, Bausteine und Kern-Schnittstellen (siehe unten).
- `web/basis/`: Gemeinsame Bausteine der oeffentlichen Seiten: `vorlage.php` (Kopf, Fusszeile, Hauptmenue `VC_MENUE`), `seiten.php` (Seiteninhalte als Funktionen), `style.css` (Farben und Schriften als CSS-Variablen).
- `web/kern/`: Kern-Schnittstellen (Datenzugriff und Logik): `vereinsdaten.php`, `seitentexte.php`, `aktuelles.php`, `logo.php`, `admin_passwort.php`, `personen.php` (Personenbasis, PR #92). Nach Konzept 5.8 sind sie nicht direkt aufrufbar; die Sperre in `deploy/nginx/` prueft `tests/sicherheit_test.php`.
- `web/admin/`: Adminbereich (Anmeldung, Stammdaten, Logo, Inhalte, Aktuelles, Personen). Die Dateien `*_lib.php` sind interne Logik.
- `web/kern/gestaltung/`: Gestaltungs-Code (Designwerte, Dateien `CssVariablen.php`, `DesignSpeicher.php`, `DesignWerte.php`, `templates/stil.php`). Das ist Phase 2 und in Phase 1 nicht in Benutzung (Konzept 9).
- `base-modul/` und `module/`: Leer (nur `.gitkeep`). Dort liegen keine Bausteine. Die Bausteine des Basis-Moduls liegen in `web/`.
- `db/migrations/`: Migrationen `0001` bis `0008`. Die Migrationen laufen ueber `deploy/migrate.sh`.
- `deploy/`: Deploy- und Provisionierungs-Skripte, Backup (`backup/`), Nginx-Konfiguration (`nginx/`).
- `tests/`: PHP-Tests. `php-lint.yml` fuehrt alle `tests/*.php` aus.
- `docs/`: `KONZEPT.md` (verbindlich), `BETRIEB.md` (Betriebsprotokoll), `CODE-AUDIT.md`, `gestaltung/kontrastpruefung.md`, `PERSONEN.md` (Personenverwaltung: Seitenbeschreibung und Anleitung), `README.md` (Verweis auf den 90-Tage-Plan in Asana). Rechtstexte (AGB, AVV, Loeschkonzept) sind in diesem Repository nicht vorhanden.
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
| Personen | `web/admin/personen.php` | Personen anlegen, bearbeiten und Mitgliedsstatus setzen (Pull Request #92, noch nicht in `main`). Doppelte Personen werden abgelehnt. Beschreibung und Anleitung: `docs/PERSONEN.md` |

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

### Personenbasis (Migrationen 0007 und 0008, PR #92)

- `db/migrations/0007_personen.sql` legt `kern_personen` an (Name, Kontakt, Mitgliedsstatus; Dublettenschluessel mit UNIQUE).
- `db/migrations/0008_personen_protokoll.sql` legt `kern_personen_protokoll` an (eine Zeile je geaendertem Feld).
- Benoetigte Rechte, vom Projektinhaber zu vergeben (kein Agent vergibt Rechte): `vc_admin` `SELECT`, `INSERT` und `UPDATE` auf `kern_personen`; `vc_admin` `INSERT` auf `kern_personen_protokoll`. Ein Leserecht auf das Personenprotokoll ist nicht Teil dieses Pull Requests.
- Ruecknahme: Die Migrationen enthalten kein Zuruecksetzen. Bei Bedarf entfernt der Betreiber manuell zuerst `kern_personen_protokoll`, danach `kern_personen`. Das ist kein Teil der Migrationen und wird nur durch den Projektinhaber ausgefuehrt.

## Platzhalter vor der Produktion

Impressum und Datenschutz sind bis zur Ersetzung klar markierte Platzhaltertexte ("PLATZHALTER: Dieser Text ist noch nicht rechtlich geprueft ..."). Vor einer Produktionsfreigabe muessen sie durch geprueften Text ersetzt werden, im Adminbereich unter "Inhalte". Das ist keine Rechtsberatung durch Agenten. Rechtstexte gehoeren nicht in Code oder Dokumentation.

## Offene Punkte

1. **Aufraeumen Bausteine:** `web/basis/seiten.php` und `web/basis/vorlage.php` stehen befristet in `ERLAUBTE_EINSTIEGE` in `tests/sicherheit_test.php`. Grund: Agenten koennen keine Dateien loeschen. Geplant ist, die Bausteine nach `web/kern/basis/` zu verschieben und danach die Eintraege zu entfernen. Offen.
2. **Protokoll-Anzeige:** Das Aenderungsprotokoll (Seitentexte und Personen) ist im Adminbereich noch nicht sichtbar (siehe Datenbankrechte oben).
3. **Konzept (Aufnahme erledigt):** Die Aufnahme der Seite `web/admin/personen.php` in Abschnitt 5.8 ist am 21.12.2026 entschieden: nur nach Anmeldung erreichbar. Die Personenbasis ist in `docs/KONZEPT.md` (Abschnitt 4, 5.8) eingetragen. Die Tabellenrechte fuer `vc_admin` sind im Konzept (Abschnitt 9) festgelegt: SELECT, INSERT und UPDATE auf `kern_personen`, INSERT auf `kern_personen_protokoll`. Die Vergabe durch den Projektinhaber steht noch aus (offen).
4. **Personenbasis (PR #92):** Mitgliedsstatus-Werte und Dublettenregel sind am 21.12.2026 bestaetigt. Offen ist nur noch die Kontaktregel (vorlaeufig, Entscheidung des Projektinhabers fehlt; siehe `docs/PERSONEN.md`). Unabhaengig davon offen: Die Adminseite ist noch nicht im Browser geprueft (Mobile 360 px, Tastatur, Fehlerzustaende), und Datenbanktests fuer Anlegen, Bearbeiten, Dublettenablehnung und Protokoll fehlen.
5. **Platzhalter:** Impressum und Datenschutz vor der Produktion ersetzen (siehe oben).

## Projektsteuerung

- Asana-Projekt: [VC] 90-Tage-Plan (Workspace Vereins-Cockpit)
- Technische Aufgaben: GitHub-Issues

## Regeln

- Keine Zugangsdaten im Repository. Geheimnisse liegen in Umgebungsvariablen auf dem Server bzw. in Konfigurationsdateien unter `VC_CONFIG_DIR`.
- Produktive Aenderungen nur nach Freigabe durch den Projektinhaber.
