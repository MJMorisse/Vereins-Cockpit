# Konzept Vereins-Cockpit (Entwurf)

Status: Entwurf. Änderungen an diesem Dokument laufen über Pull Request und Freigabe durch den Betreiber.

## 1. Ziel

Eine modulare Plattform für Sportvereine. Ein Verein pflegt seine Daten einmal und sieht sie an allen Stellen, an denen er sie braucht. Die Homepage des Vereins wird aus diesen Daten gespeist und über eine Gestaltungsebene gesteuert. Erster Mandant ist die TSG Seckenhausen-Fahrenhorst e.V. Die Live-Seite der TSG wird durch dieses Projekt nicht verändert.

## 2. Grundprinzipien

1. **Ein Besitzer, viele Sichten.** Jeder Datentyp hat genau ein Modul, das ihn speichert und ändert. Andere Module zeigen ihn an und bearbeiten ihn über dieselbe Schnittstelle. Daten werden nie kopiert. Ausnahme: Protokollwerte (Änderungsprotokoll, Abschnitt 5, Punkt 4) dürfen den Wert zum Zeitpunkt der Änderung enthalten; die Anzeige liest weiterhin die Quelle.
2. **Grunddaten gehören zum Kern.** Ein Verein kann Grunddaten (z. B. Mannschaften, Trainingszeiten, Personenbasis) auch ohne gebuchtes Fachmodul speichern. Fachmodule ergänzen Funktionen, nicht den Zugriff auf Daten.
3. **Module sind Funktionen, keine Datensilos.** Ein Fachmodul bietet Planung, Auswertung und Automatik auf den gemeinsamen Daten.
4. **Eine Person, ein Datensatz.** Jede Person existiert nur einmal. Module ergänzen ihre eigenen Angaben zu dieser Person.
5. **Kontrollinstanzen sind Pflicht.** Siehe Abschnitt 5.
6. **Die Gestaltung ist steuerbar, die Daten kommen aus dem Backend.** Siehe Abschnitt 6.
7. **Entscheiden der Mensch, Ausführen die Agenten.** Der Betreiber trifft Entscheidungen und bewertet Ergebnisse. Agenten setzen um, prüfen und dokumentieren. Siehe Abschnitt 8.

## 3. Module

Die Reihenfolge ist die Entwicklungsreihenfolge.

1. **Kern:** Homepage (Phase 1: nur Vereinsdaten auf der Startseite; Gestaltung und Designwerte in Phase 2, siehe Abschnitt 9), Benutzerverwaltung, Einstellungen, Dashboard, Aktuelles, Galerie, Downloads, Grunddaten (Mannschaften, Trainingszeiten, Personenbasis)
2. **Ehrenamtsverwaltung** (Rollen, Funktionen, Einsätze zu einer Person, dazu weitere Funktionen)
3. **Mannschaftsverwaltung** (Kader, Spielerangaben zu einer Person)
4. **Platzverwaltung** inkl. Spielplan-Import
5. **Medienbibliothek** (speichert Dateien, Galerie und Downloads sind Ansichten darauf)
6. **Finanzverwaltung**
7. **Trainingsverwaltung** (Planung, Serien, Trainer, Anwesenheit)
8. **Eventorganisation**
9. **Schiedsrichter-Organisation**
10. **Umfragen**
11. **Aufgabenverwaltung** (bisher ToDos)
12. **Inventarverwaltung**
13. **Chatbot**

Sponsoren sind erlaubt: Das Template "Vereinsseite" darf ein Sponsorenfeld als festen Baustein enthalten. Das gilt nur für dieses Template; für andere Templates ist kein Sponsorenfeld Pflicht (Entscheidung des Projektinhabers, Verweis E-30 in `docs/ENTSCHEIDUNGEN.md`).

**Modulschnittstelle (Status: freigegeben 23.12.2026):** Ein Modul wird an einer Stelle registriert (Menüpunkt, Rechte, Tabellen, Einstellungen). Navigation und Adminbereich lesen diese Registrierung. Einzelheiten: Abschnitt 9.

### 3a. Arbeitsmodule des 90-Tage-Plans

Abschnitt 3 beschreibt die **Produktmodule** der Plattform. Für die Abarbeitung ist der Plan in **Arbeitsmodule** gegliedert. Beides ist nicht dasselbe: Ein Arbeitsmodul kann mehrere Produktmodule enthalten.

| Achse | Bezeichnung | Beispiel |
|---|---|---|
| Produkt | Modul nach Abschnitt 3 | "Medienbibliothek" |
| Arbeit | Arbeitsmodul M1 bis M8 | "M5 - Erweiterte Module" |
| Aufgabe | Arbeitsmodul + laufende Nummer | "M5-04 Medienbibliothek" |

**Reihenfolge der Arbeitsmodule:**

| Nr. | Arbeitsmodul | Inhalt | Asana-GID |
|---|---|---|---|
| M1 | Technik (abgeschlossen) | Server, Domain, Absicherung, Backup, Staging, Deployment, Pipeline | `1221684847097432` |
| M2 | Kern | Interne Werkzeuge herauslösen, Benutzerverwaltung, Grunddaten, Dashboard, Modulschnittstelle | `1221684835437462` |
| M3 | Design-Konfigurator | Entscheidung Ablageort, Tabelle der Designwerte, Adminseite mit Vorschau, Kontrastprüfung | `1221684954673310` |
| M4 | Basis-Modul | Startseite, Aktuelles, Kontakt, Impressum, Datenschutz; Modulliste je Verein, Setup-Assistent | `1221684835438259` |
| M5 | Erweiterte Module | Die Produktmodule 2 bis 13 aus Abschnitt 3 als M5-01 bis M5-12 | `1221684847097368` |
| M6 | Verkauf und Automatisierung | Registrierung, Stripe, Rechnungen, Kündigung, Provisioning, Willkommens-Mails | `1221684835455175` |
| M7 | Markt und Recht | Pilotvereine, Gewerbe und Steuer, AVV, Rechtstexte, Preise, Verkaufsseite, erste Kunden, Kennzahlen | `1221684847026319` |
| M8 | Betrieb | Deploy-Härtung, externe Sicherung, Monitoring, Backups je Verein, Hilfecenter, Ticketsystem | `1221684835475460` |

**Zuordnung M5 zu Abschnitt 3:** M5-01 Ehrenamt, M5-02 Mannschaft, M5-03 Platz einschließlich Spielplan-Import, M5-04 Medienbibliothek, M5-05 Finanzen, M5-06 Training, M5-07 Events, M5-08 Schiedsrichter, M5-09 Umfragen, M5-10 Aufgaben, M5-11 Inventar, M5-12 Chatbot. Die Reihenfolge ist die Entwicklungsreihenfolge aus Abschnitt 3.

**Zuordnung M4 (Aufgaben):** M4-05 „Mannschaften auf den öffentlichen Seiten anzeigen“ (Asana `1221718197571272`). Die Zuordnung bestätigt die Nummer; eine neue Regel entsteht daraus nicht.

**Zuordnung Design-Templates:** Design-Templates liegen in M4 (Basis-Modul), Verweis E-30 in `docs/ENTSCHEIDUNGEN.md`.

**Was die Ordnung nicht aussagt:**
- Ein Arbeitsmodul ist kein Termin. Es gibt keine Fristen (Abschnitt 8, Entscheidung 20.12.2026).
- Ein Meilenstein ist ein Prüfpunkt am Ende eines Arbeitsmoduls, kein Datum.
- Die Reihenfolge ist bindend, die Nummern sind stabil. Wird eine Aufgabe gestrichen, bleibt ihre Nummer frei.
- **Keine Aufgabe darf eine höhere Nummer als Voraussetzung nennen.** Eine Aufgabe darf nur Aufgaben mit kleinerer Nummer voraussetzen; sie darf spätere blockieren, aber nicht von ihnen abhängen. Querverweise ("siehe M6-07", "Übergabe an M6-05") sind erlaubt, solange sie keine Bedingung sind. Höher heißt: später in der Reihenfolge der Tabelle oben, erst nach Modulnummer, dann nach laufender Nummer. Der Koordinator prüft das vor jedem Start und meldet Verstöße.
- Aufgaben werden als Unteraufgabe ihres Arbeitsmoduls geführt. Erledigte Aufgaben aus der Zeit vor dem 20.12.2026 bleiben ohne Arbeitsmodul.
- P-Nummern (zum Beispiel P1-03, P1-08) in Abschnitt 4, 8 und 9 sind historische Bezeichnungen aus der Zeit vor dem 20.12.2026. Sie bleiben als Beleg stehen und werden nicht auf M-Nummern umgeschrieben.

**Blockaden (Stand 20.12.2026):**
- M3-01 (Ablageort des DesignSpeichers) ist entschieden (Variante A, Abschnitt 9). Der Gestaltungs-Code wandert von `core/Gestaltung/` nach `web/kern/gestaltung/`; der Umzug ist Teil von M3-01. Die Sperre für M3-02 bis M3-04 und M4-03 endet mit diesem Umzug.
- M8 steht in der Reihenfolge hinten. Getragene Lücke: Solange M8 offen ist, fehlt der Sicherungs-Wächter im Produktions-Deploy und es gibt keine externe Sicherung.

## 4. Besitzer der Datentypen

| Datentyp | Besitzer | Sichten und Bearbeitung in anderen Modulen |
|---|---|---|
| Benutzer (Login) | Kern | alle Module (Rechte), verweist auf Personenbasis. Verwaltung im Adminbereich über `web/kern/benutzer.php`, Seite `web/admin/benutzer.php`. Ausnahme beim Anlegen von Admin-Konten per `deploy/admin_anlegen.php` (direkter INSERT über `vc_anlegen`): **beendet** (Entscheidung vom 23.12.2026, Abschnitt 9; Skript entfernt) |
| Anmeldeversuche (Ratenbremse Adminbereich) | Kern | Der Adminbereich schreibt Anmeldeversuche nicht mehr direkt. Schreibweg: `web/kern/anmeldeversuche.php`. Die befristete Ausnahme zu Abschnitt 5.1 und 5.2 ist mit P1-03 beendet (Entscheidung vom 20.12.2026, Abschnitt 9). `vc_admin` behält SELECT und INSERT auf `kern_admin_anmeldeversuche`, weil die Prüfung vor der Anmeldung greifen muss; die Rechte sind Werkzeug der Kern-Schnittstelle, kein eigener Schreibweg. |
| Personenbasis (Name, Kontakt, Mitgliedsstatus; Tabellen `kern_personen`, `kern_personen_protokoll`) | Kern | alle Module, die Personen brauchen. Schreibweg: `web/kern/personen.php` (Adminbereich). **Bestätigt durch den Projektinhaber am 21.12.2026** (Ergänzung der Zeile; nicht als Agenten-Änderung). Regeln zu Kontakt, Dubletten und Austritt: Abschnitt 9, Eintrag vom 21.12.2026 (Personenbasis). |
| Vereinsangaben (Name, Logo, Kontakt) | Kern | Startseite. Der Adminbereich schreibt über die Kern-Schnittstelle `kern_vereinsdaten_speichern()`; die Datenbankrechte aus Abschnitt 9 sind nur das Werkzeug dieser Schnittstelle und kein Verstoß gegen 5.1. Name ist Pflicht, von E-Mail und Telefon mindestens eines (Abschnitt 9, 17.12.2026). |
| Designwerte (Farben, Schriften, Abstände) | Kern | Gestaltungsebene, Adminbereich (Stand: Phase 2) |
| Design-Feld `design` und Overrides (Abweichungen von den Grundfarben) | Projektinhaber | Ort: Designwerte-Speicherung |
| Seitentexte (Inhalte der öffentlichen Seiten, Tabellen `kern_seitentexte`, `kern_seitentexte_protokoll`) | Kern | Schreibweg: `web/kern/seitentexte.php` (Adminbereich). Rechte nach Abschnitt 9: auf `vc_staging` am 20.12.2026 vergeben. Offen: SELECT auf `kern_seitentexte_protokoll` für `vc_admin` (Anzeige des Änderungsprotokolls). |
| Aktuelles (Meldungen, Tabelle `kern_aktuelles`) | Kern | Schreibweg: `web/kern/aktuelles.php` (Adminbereich). Rechte nach Abschnitt 9: auf `vc_staging` am 20.12.2026 vergeben. |
| Herkunft "Basis-Modul" (`web/basis/`) | Basis-Modul | keine eigenen Daten, keine Schreibwege. Schreiben erfolgt nur über die Kern-Schnittstellen `web/kern/seitentexte.php` und `web/kern/aktuelles.php` Status: Vorgeschlagen (Name offen). |
| Migrationsstand (angewendete Migrationen) | Betrieb/Pipeline (nicht Produktcode) | keine; wird nur von `deploy/migrate.sh` gelesen und geschrieben. Pipeline-Betriebsdaten stehen außerhalb des Eigentümer-Registers, weil sie keinem Modul gehören. |
| Rolle/Funktion einer Person (Ehrenamt, Schiedsrichter) | Ehrenamtsverwaltung | Events, Schiedsrichter-Organisation, Aufgaben |
| Spielerangaben (Kader, Trikotnummer) | Mannschaftsverwaltung | Trainingsverwaltung, Spielplan-Import |
| Mannschaft | Kern (Entscheidung 21.12.2026) | Trainingsverwaltung, Spielplan-Import, Platzverwaltung, Mannschaftsverwaltung (ergänzt Kader und Spielerangaben in eigenen Tabellen), öffentliche Seiten (M4-05). Lesen und Schreiben nur über `web/kern/mannschaften.php`. |
| Zuordnung Person zu Mannschaft (Tabelle `kern_mannschaften_personen`) | Kern (Entscheidung 21.12.2026) | Trainingsverwaltung, Spielplan-Import, Platzverwaltung, Mannschaftsverwaltung, öffentliche Seiten (M4-05). Lesen und Schreiben nur über `web/kern/mannschaften.php`. |
| Mannschaften-Protokoll (Tabelle `kern_mannschaften_protokoll`) | Kern | Schreibweg wie Mannschaft: `web/kern/mannschaften.php`. Eine Zeile je geändertem Feld, in derselben Transaktion wie die Änderung (Migration 0012, Entscheidung 23.12.2026: Protokoll für Mannschaften wird nachgezogen). |
| Trainingszeit (Wochentag, Uhrzeit, Ort, optional Mannschaft; Tabelle `kern_trainingszeiten`) | Kern | Mannschaften, Platzverwaltung, Trainingsverwaltung. Schreibweg: `web/kern/trainingszeiten.php`. Kein Löschen: Zeiten werden archiviert (`archiviert_am`) und bleiben im Archiv lesbar (Entscheidung 21.12.2026, Abschnitt 9). |
| Trainingszeit-Protokoll (Tabelle `kern_trainingszeiten_protokoll`) | Kern | Schreibweg wie Trainingszeit: `web/kern/trainingszeiten.php`. Eine Zeile je geändertem Feld, in derselben Transaktion wie die Änderung (Migration 0011, Entscheidung 21.12.2026: Protokoll ist Pflicht). |
| Freischaltung je Modul (Tabelle `kern_module_freischaltung`, Migration 0013) | Kern | Navigation und Adminbereich lesen über `web/kern/module.php` (Konto `vc_web`, nur SELECT). Schreibweg: `web/kern/module.php`, Funktion `vc_modul_freischaltung_setzen()`, aufgerufen aus `web/admin/index.php` (Konto `vc_admin`). Änderungsprotokoll eingeführt (Entscheidung vom 25.12.2026, E-25 in docs/ENTSCHEIDUNGEN.md): Zeitpunkt, Admin, Modul, alter und neuer Wert. |
| Trainingsplanung (Serien, Trainer, Anwesenheit) | Trainingsverwaltung | Mannschaften, Dashboard |
| Platz/Halle und Belegung | Platzverwaltung | Trainingsverwaltung, Events |
| Spiel | Platzverwaltung (Spielplan-Import) | Mannschaften, Schiedsrichter-Organisation |
| Termin/Event | Eventorganisation | Dashboard, News, Aufgaben |
| Datei | Medienbibliothek | Galerie, Downloads, News |
| Buchung | Finanzverwaltung | Events (Kosten) |
| News, Umfrage, Aufgabe, Inventargegenstand, Chatbot-Anfrage | jeweiliges Modul | Dashboard |

Die Trainingszeit gehört dem Kern. Die Trainingsverwaltung besitzt die Planungsobjekte, die auf die Trainingszeit verweisen.

## 5. Kontrollinstanzen

1. **Eigentümer-Register:** Die Tabelle in Abschnitt 4 ist verbindlich. Ein automatischer Test prüft, dass kein Modul direkt auf Daten eines anderen schreibt. Ausnahmen von dieser Regel sind im Eigentümer-Register in Abschnitt 4 bei der betroffenen Datenzeile benannt und befristet.
2. **Ein Schreibweg pro Datentyp:** Änderungen laufen über die Schnittstelle des Besitzers.
3. **Auswirkungsanzeige vor dem Speichern:** Der Benutzer sieht, an welchen Stellen eine Änderung erscheint.
4. **Änderungsprotokoll:** Wer hat wann was geändert. Pflicht bei Finanzen und Personendaten sowie bei allen Vereinsangaben und Trainingszeiten (Abschnitt 9).
5. **Schutz vor gleichzeitigem Ändern:** Die zweite Speicherung eines Datensatzes wird abgelehnt, wenn sich der Stand inzwischen geändert hat. Stand ist der Vergleich der Werte, die der Benutzer beim Öffnen gesehen hat, nicht ein Zeitstempel (Entscheidung vom 17.12.2026, Abschnitt 9). Der Vergleich erfolgt je Feld: Gespeichert wird nur, wenn sich mindestens ein Feld geändert hat, und jedes geänderte Feld wird gegen den Wert geprüft, den der Benutzer gesehen hat. Der Fall A → B → A durch einen Dritten wird vom Änderungsprotokoll (Abschnitt 5.4) aufgedeckt, weil dort jede Änderung mit Benutzer und Werten steht.
6. **Freigabe für sensible Bereiche:** Finanzen und Personendaten haben eigene Rechte und eine Bestätigung.
7. **Prüfagent (Kontrolleur):** Liest dieses Konzept und jeden Pull Request, meldet Abweichungen als Kommentar und ändert keinen Code. Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8.
8. **Öffentliche Erreichbarkeit:** Code des Kerns und anderer Module ist über den Webserver nicht direkt aufrufbar. Dateien unter `web/kern/` liefert der Webserver nicht aus: Nginx antwortet für `/kern/` mit 404 (Block in `deploy/nginx/vc-staging.conf` und `deploy/nginx/vereins-cockpit.conf`). Nur Bausteine der Startseite und der öffentlichen Seiten sind erreichbar. Das prüft der Kontrolleur bei jeder Änderung an deploy/nginx/. Vorschlag (Entscheidung beim Projektinhaber):
   - Ohne Anmeldung erreichbar: `web/index.php` (Startseite), `web/aktuelles.php`, `web/kontakt.php`, `web/impressum.php`, `web/datenschutz.php`.
   - **Generelle Regel (Entscheidung vom 21.12.2026):** Alle Seiten unter `web/admin/` sind nur nach Anmeldung erreichbar. Die folgenden Aufzählungen nennen Beispiele. Öffentliche Seiten bleiben ausdrücklich ohne Anmeldung (Liste oben).
   - Beispiele, nur nach Anmeldung erreichbar (Zugriffsschutz: Anmeldung im Adminbereich): `web/admin/inhalte.php`, `web/admin/aktuelles.php`, `web/admin/benutzer.php` (durch die generelle Regel vom 21.12.2026 entschieden, siehe Abschnitt 9). `web/admin/personen.php` ist **entschieden am 21.12.2026**: nur nach Anmeldung erreichbar. `web/admin/mannschaften.php` ist **entschieden am 21.12.2026**: nur nach Anmeldung erreichbar. `web/admin/trainingszeiten.php` ist **entschieden am 21.12.2026**: nur nach Anmeldung erreichbar (Fortschreibung der Entscheidungen zu `personen.php` und `mannschaften.php`).
   - `web/admin/protokoll.php` (Protokollanzeige, M2-03.4) ist **entschieden am 23.12.2026**: nur nach Anmeldung erreichbar (generelle Regel vom 21.12.2026, Koordinator-Entscheidung vom 23.12.2026, Abschnitt 9).
   - Dateien unter `web/basis/` sind Bausteine und keine Einstiegspunkte. PHP-Dateien dort sind über den Webserver nicht aufrufbar (Nginx liefert 404 für `/basis/*.php`). Ausgenommen ist die Gestaltungsdatei `web/basis/style.css`, die öffentlich ist. Diese Ergänzung ist ein Vorschlag (Entscheidung beim Projektinhaber, Folge zu PR #70).
9. **Oberfläche gehört zur Funktion:** Wird eine Funktion, ein Datensatz oder eine Einstellung eingeführt, gehört die Oberfläche zum Pflegen und Anzeigen im selben Umfang dazu. Gilt für Aufgaben, die ab dem 17.12.2026 gestartet werden. Bereits abgeschlossene Aufgaben bleiben unberührt. Benutzer ist der Vereins-Administrator im Adminbereich, nicht der Besucher der öffentlichen Seiten. Fertig ist eine Umsetzung, wenn die Daten im Adminbereich gepflegt und, soweit der Datensatz öffentlich ist, auf den öffentlichen Seiten sichtbar sind und Tests dafür vorliegen. Ausgenommen sind reine Betriebs-, Analyse- und Dokumentationsaufgaben.
10. **Warnung statt Blockade:** Wenn eine Eingabe gültig ist, aber mit bestehenden Daten kollidiert, wird gespeichert und eine Warnung angezeigt. Blockiert wird nur bei echten Fehlern (zum Beispiel fehlendes Pflichtfeld, ungültiges Format). Erster Anwendungsfall: Überschneidungen von Trainingszeiten am selben Ort (Entscheidung vom 21.12.2026, Abschnitt 9).

**Umschalten des Templates (E-34, offen zur Bestätigung):** Beim Wechsel des Templates bleiben die Grundfarben und die Overrides erhalten. Eine Auswirkungsanzeige ist in M4 nicht nötig. Der Wechsel wird im Änderungsprotokoll (Punkt 4) festgehalten. Der Stand-Schutz (Punkt 5) gilt wie bisher.

## 6. Frontend-Steuerung (Technik: PHP-Templates)

1. **Designwerte pro Verein (Phase 2, siehe Abschnitt 9):** Farben, Schriften, Logo, Abstände. Werden als Werte in der Datenbank gespeichert und als CSS-Variablen ausgegeben. Eingabe im Adminbereich mit Vorschau. **Wirksamkeit auf den öffentlichen Seiten (Entscheidung vom 25.12.2026, E-20):** Die öffentlichen Seiten lesen die gespeicherten Designwerte bei jedem Aufruf über die Lese-Verbindung `vc_web` (nur SELECT auf `vc_design_werte`) und geben sie als `<style id="vc-designwerte">` mit `--vc-*`-Variablen aus. Ein Speichern im Adminbereich wirkt auf den öffentlichen Seiten beim nächsten Aufruf, ohne Cache und ohne Veröffentlichungsschritt. Ist der Stand nicht lesbar, gelten die Standardwerte; die Seite fällt nicht aus. Rückfall für das Template ist „Schlicht“ (E-30). `web/basis/style.css` ist dagegen die gemeinsame Grundlage aller Templates (globale Stile) und nicht der Rückfall; ihre festen Werte entsprechen den Standardwerten. In dieser Stufe wirken auf den öffentlichen Seiten Primärfarbe, Textfarbe, Hintergrundfarbe und Abstand; Schriften und Logo-Ausrichtung wirken seit M3-06 (E-22, E-24). Sekundärfarbe wird ausgegeben (E-23), hat aber noch keine sichtbare Wirkung. **Hinweis (E-30, E-34 in `docs/ENTSCHEIDUNGEN.md`, offen zur Bestätigung):** Neben den Designwerten werden Abweichungen vom Template (Overrides) und ein Template-Feld (`design`) gespeichert. Gespeichert werden nur Abweichungen vom Template.
2. **Bausteine:** Feste PHP-Vorlagen (z. B. Termine, Mannschaften, News, Umfragen). Der Verein wählt Reihenfolge und Sichtbarkeit, nicht den Code. Ein Design-Template darf die Layout-Bausteine variieren (Kartenform, Kopfstil, Mobilmenü). Das Layout ist je Template fest und nicht pro Verein frei konfigurierbar (E-30). Die Template-Layouts dürfen das HTML-Markup verändern (z. B. Kopfstil, Mobilmenü), nicht nur das CSS (Verweis E-30 in `docs/ENTSCHEIDUNGEN.md`). Vorschau und Live-Seite nutzen pro Template dieselbe Quelle für CSS und HTML-Markup (E-31 in `docs/ENTSCHEIDUNGEN.md`). Der Code der Bausteine bleibt fest; die Inhalte bleiben beim jeweiligen Besitzer (Abschnitt 4). Begründung: Templates sind fertige Code-Presets mit eigenem Layout (Entscheidung E-30 in `docs/ENTSCHEIDUNGEN.md`, offen zur Bestätigung).
3. **Keine Freiform:** Vereine geben nur Werte ein, keinen HTML- oder CSS-Code. Freitext wird vor der Ausgabe bereinigt.
4. **Daten aus der Datenbank:** Die Bausteine lesen ihre Inhalte über die Schnittstelle des jeweiligen Besitzers.
5. **Vorschau auf Test:** Änderungen werden auf `test.vereinscockpit.app` geprüft, bevor sie live gehen.
6. **Offen für später:** Dieselben Daten sollen über eine JSON-Schnittstelle auch für App und Chatbot nutzbar sein.
7. **Modulschnittstelle (Status: freigegeben 23.12.2026):** Navigation und Adminbereich lesen die Registrierung je Modul (Menüpunkt, Rechte, Tabellen, Einstellungen). Einzelheiten: Abschnitt 9.

## 7. Transaktionsmails

- **Dienst:** Lettermint (Niederlande, EU-Eigentümer). Vor Vertragsabschluss Preis auf der Anbieterseite prüfen, Angabe bisher aus Vergleichsportal.
- **Umfang:** Nur Transaktionsmails (Benachrichtigungen, Passwort-Reset, Einladungen), keine Newsletter. Newsletter laufen über das Modul News.
- **Versand:** SMTP über Port 587 oder HTTPS-API, da Port 25 bei IONOS gesperrt ist.
- **Vor Inbetriebnahme:** AV-Vertrag mit dem Anbieter, DNS-Einträge SPF, DKIM und DMARC für `vereinscockpit.app`, Testversand auf ein eigenes Postfach.

## 8. Arbeitsweise und Pipeline

**Aufgaben:** Asana (Projekt „[VC] 90-Tage-Plan“) ist die führende Aufgabenliste. Entscheidungen stehen in diesem Dokument und im Betriebsprotokoll `docs/BETRIEB.md`. Eine Entscheidung gilt erst, wenn sie hier steht.

**Reihenfolge statt Fristen:** Aufgaben in Asana tragen keine Fristen. Die Reihenfolge der Abarbeitung bestimmt die Numerierung: `M<Modul>-<Nummer>`, zum Beispiel `M2-01` vor `M2-05` vor `M4-01`. Welche Module es gibt und in welcher Reihenfolge sie stehen, regelt Abschnitt 3a. Tag- und Phasenangaben stehen nicht mehr in den Notizen; sie wurden am 20.12.2026 entfernt, weil sie nach der Umstellung falsch waren. Überfällige Aufgaben gibt es deshalb nicht; als Nächstes dran ist die niedrigste noch offene Nummer.

**Umgebungen (Ist-Stand Staging, Stand 17.12.2026; Produktion wie beschlossen):**

| Umgebung | Adresse | Workflow | Freigabe |
|---|---|---|---|
| Test (Staging) | `test.vereinscockpit.app`, Zugangsschutz per htpasswd | `deploy-staging.yml`: Push auf `staging` mit Änderungen unter `web/**`, `deploy/**` oder `db/migrations/**` | automatisch |
| Produktion (Live) | `vereinscockpit.app` | `deploy.yml`: Push auf `main` mit Änderungen unter `web/`, `deploy/` oder `db/migrations/` | keine zweite Freigabe: der Merge nach `main` durch den Betreiber ist die Freigabe |

Test und Produktion liegen auf demselben Server, mit getrennten Webroots (`/var/www/vc-staging/public`, `/var/www/vereins-cockpit/public`) und getrennten Datenbanken (`vc_staging`, `vc_app`). Die Konfiguration wird über `VC_CONFIG_DIR` gewählt: Test ohne Variable (`/etc/vc`), Produktion `/etc/vc-prod` über `fastcgi_param` im Nginx-Block. Ohne diese Trennung lesen beide Umgebungen dieselben Dateien; das war der Fehler vom 18.12.2026.

Ist-Stand: `deploy-staging.yml` löst bei Push auf `staging` aus (Pfade `web/**`, `deploy/**`, `db/migrations/**`) und enthält die Migrationsstufe (`deploy/migrate.sh` auf `vc_staging`). `deploy.yml` löst nur bei Push auf `main` aus und führt die Migrationen vor dem Code-Austausch aus. Die Migrationsstufe ist vorhanden. Belegt durch den erfolgreichen Lauf „Deploy Staging“ Nr. 23 auf Branch `staging` am 15.12.2026.

Der Test-Server nutzt eine eigene Datenbank (`vc_staging`) und den Pfad `/var/www/vc-staging/public/`. Produktion und Test sind getrennt.

Agenten erstellen Branches und Pull Requests und dürfen nach gesetztem Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8 nach `staging` mergen. Der Merge nach `staging` startet automatisch den Test auf `test.vereinscockpit.app`. `main` ist der Produktionszweig und bleibt für Agenten gesperrt. Die Produktion wird nie durch einen Agenten ausgelöst. Freigabe ist der Merge des Pull Requests nach `main`, den nur der Betreiber auslöst; eine zusätzliche Freigabe in GitHub ist nicht eingerichtet.

**Grün heißt** (maßgebliche Fassung der Label-Regel, Entscheidung vom 21.12.2026): Alle GitHub-Prüfungen sind erfolgreich und das Label `geprüft` ist gesetzt. Das Label setzen Test-Agent und Kontrolleur, jeder nach seiner eigenen Prüfung ohne Befund und ohne Abweichung. Die Prüfung der Testseite macht der Projektinhaber **nach** dem Deploy. Sie ist nicht Voraussetzung für das Label. Begründung (Sachverhalt, keine eigene Entscheidung): Die Testseite ist vor dem Merge nach `staging` nicht erreichbar. Offene Punkte, die nur auf der Testseite oder mit einer echten Datenbank prüfbar sind, nennt der Pull Request ausdrücklich als „nur dort prüfbar“; sie blockieren das Label nicht. Freie Kommentare von Test-Agent und Kontrolleur sind kein maschinelles Kriterium.

**Abweichungen und Hinweise** (Entscheidung vom 21.12.2026): Abweichungen, die das Label blockieren, sind nur solche, die gegen eine Entscheidung des Projektinhabers oder gegen eine Regel dieses Konzepts verstoßen. Stilfragen – Rechtschreibung, Anführungszeichen, Satzstellung, Wortwahl ohne Bedeutungsänderung, Reihenfolge von Absätzen – blockieren das Label nicht. Der Kontrolleur nennt sie als Hinweis im Kommentar und setzt das Label, wenn keine Abweichung anderer Art besteht. Der Kontrolleur gibt bei jeder Meldung an, ob sie eine Abweichung (blockierend) oder ein Hinweis (nicht blockierend) ist.

**Übernahme nach Live (ein Knopf):** Die Produktion wird ausschließlich über `main` aktualisiert. Die Übernahme von Test nach Live läuft über einen eigenen Workflow „Promote“, den nur der Betreiber startet. Der Workflow prüft vor dem Merge: die letzten Prüfläufe auf `staging` sind grün, es gibt keinen offenen Pull Request nach `staging`, und `main` lässt sich ohne Konflikt mit `staging` zusammenführen. Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8. Der Promote-Workflow prüft es nicht, weil er den Pull Request nach `main` selbst erstellt. Danach legt er den Pull Request `staging` → `main` an und endet. Den Merge löst der Betreiber mit einem Klick aus; ein automatischer Merge durch einen Workflow ist nicht eingerichtet, weil GitHub die Actions-App in diesem Repository nicht als Ausnahme im Ruleset zulässt (geprüft am 20.12.2026). Der Merge durch den Betreiber ist die Freigabe und startet `deploy.yml` unmittelbar; der Lauf beginnt ohne weitere Rückfrage (Entscheidung vom 20.12.2026, Abschnitt 9). Ein manueller Start von `deploy.yml` ist nur auf `main` möglich; ein Lauf mit einem anderen Branch bricht ohne Deployment ab.

**Reihenfolge der Deploy-Wege (Ist-Stand, berichtigt am 20.12.2026):** Im Produktions-Weg laufen die Migrationen vor dem Code-Austausch; bricht die Migration ab, bleibt die Produktion auf dem alten Stand. Im Test-Weg wird der Code zuerst ausgetauscht und danach migriert. Die Reihenfolge ist dort umgekehrt; offen als M8-01. Der Test-Weg prüft die Statusdatei der Datenbanksicherung (Alter und Zustand) als letzten Schritt des Laufs und scheitert bei einem Fehler sichtbar. Weil die Prüfung nach Code-Austausch und Migration läuft, verhindert sie den Deploy nicht; sie macht ihn nachträglich als fehlerhaft sichtbar. Der Produktions-Weg prüft die Statusdatei gar nicht; das ist offen und steht als M8-01 in Asana. In Produktion ist eine ausgefallene Sicherung damit unsichtbar. Keine Zugangsdaten und keine Dateninhalte in den Meldungen.

**Datenbank-Migrationen (Vorschlag, Entscheidung offen):**

Status (belegt): Migrationsdateien liegen unter `db/migrations/`. Nach dem Merge auf `staging` führt die Stufe „Migrationen anwenden (nur Test-Datenbank)“ in `deploy-staging.yml` `deploy/migrate.sh` aus. Ein Prüfschritt für Migrationen ist in `deploy-staging.yml` nicht vorhanden; Punkt 2 ist daher nicht als umgesetzt belegt. Vorhanden: `deploy.yml` führt die Migrationen aus, und zwar vor dem Code-Austausch. Der Kommentar zu P1-08 in der Datei betrifft die Sperre des manuellen Starts, nicht die Migrationen. Punkt 5 bleibt unverändert.

1. **Schreiben:** Der Datenbank-Agent schreibt jede Schema-Änderung als Migrationsdatei unter `db/migrations/` (z. B. `0001_design_werte.sql`) in einem Pull Request. Agenten haben keinen Zugang zu den Datenbanken.
2. **Prüfen:** Der Datenbank-Agent prüft die Datei gegen Abschnitt 4 (Eigentümer der Datentypen), auf Wiederholbarkeit und darauf, ob sie Personendaten löscht. Der Kontrolleur prüft ebenfalls.
3. **Test:** Die Migrationen laufen automatisch auf `vc_staging`, sobald der Pull Request auf `staging` gemergt ist. Eine Freigabe pro Migration ist nicht nötig.
4. **Produktion:** Die Migrationen laufen mit dem Produktions-Deployment. Der Betreiber gibt pro Deployment einmal frei, und zwar mit dem Merge nach `main`, nicht pro Migration. Dieselbe Datei, die auf Test gelaufen ist, läuft auf Produktion.
5. **Ausnahmen:** Migrationen, die Personendaten löschen oder Tabellen entfernen (`DROP`, `DELETE`, `TRUNCATE`), brauchen eine ausdrückliche Bestätigung im Pull Request durch den Betreiber.
6. **Gegenrichtung:** Jede Migration nennt im Pull Request, wie sie rückgängig gemacht wird. Die tägliche Sicherung (`vc-backup.sh`) bleibt die letzte Absicherung.
7. **Umsetzung:** Ein Migrations-Skript unter `deploy/` und eine Migrationsstufe in `deploy-staging.yml` und `deploy.yml`. Eigene Aufgabe in Asana.

Der Ablauf wird vom Projekt-Koordinator gestartet (siehe „Agenten untereinander“). Die Punkte 1 bis 3 laufen nach Start automatisch. Punkt 4 (Produktion) und Punkt 5 (Löschungen) bleiben beim Betreiber, Punkt 6 (Gegenrichtung) wird im Pull Request beschrieben.

**Prüfpunkt vor dem Start (Koordinator):** Vor dem Start einer Aufgabe prüft der Koordinator, ob die Aufgabe den Oberflächen-Anteil und Akzeptanzkriterien enthält. Regel: Keine Aufgabe ohne Oberflächen-Anteil und ohne Akzeptanzkriterien starten. Fehlt eines von beidem, ergänzt es zuerst der Projektinhaber. Begründung: Datenschicht und Prüfungen allein machen eine Funktion für den Betreiber nicht nutzbar.

**Ablauf einer Umsetzung:**

1. Der Betreiber legt eine Asana-Aufgabe an und beschreibt das Ergebnis.
2. Der Umsetzungs-Agent arbeitet in einem eigenen Branch, der von `staging` abgezweigt wird, und öffnet einen Pull Request nach `staging`. Er setzt die Asana-Aufgabe auf „Review“ und verweist auf den Pull Request. Die Produktion läuft nur über `main` und nur durch den Betreiber.
3. GitHub Actions prüft automatisch: Tests, Eigentümer-Regel aus Abschnitt 4, Sicherheitscheck, Screenshots der betroffenen Seiten.
4. Der Prüfagent (Kontrolleur) liest den Pull Request gegen dieses Konzept und schreibt einen Bericht als Kommentar. Er ändert nichts.
5. Nach dem Merge auf `staging` läuft die Änderung auf dem Test-Server, sobald `deploy-staging.yml` auf `staging` auslöst.
6. Der Betreiber prüft die Testseite und die Berichte und löst die Übernahme nach Live aus („Promote“, Merge nach `main`; Abschnitt 8).

**Agenten untereinander:** Agenten arbeiten über gemeinsame Artefakte (Asana-Aufgabe, Pull Request, Kommentare). Der Projekt-Koordinator ist der einzige Agent, der andere Agenten startet. Er übergibt Aufgaben an die Unteragenten Umsetzung, Test, Kontrolleur, Dokumentation und Datenbank. Jeder Aufruf wird in der Asana-Aufgabe dokumentiert.

**Kette nach einem Start durch den Betreiber:**
1. Der Koordinator prüft die Aufgabe gegen dieses Konzept und startet sie nur nach ausdrücklicher Bestätigung des Betreibers.
2. Umsetzung: Branch von `staging` abzweigen, Pull Request nach `staging` (Test). Produktion nur über `main` und nur durch den Betreiber.
3. Datenbank-Agent (Vorschlag, siehe Migrationen unten; nur bei Schema-Änderungen): Migrationsdatei im selben Pull Request.
4. Dokumentation: zieht die Dokumentation auf dem Branch nach.
5. Test-Agent: prüft GitHub Actions und meldet den CI-Stand als Kommentar am Pull Request. Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8. Die Testseite prüft der Projektinhaber nach dem Deploy.
6. Kontrolleur: prüft den Pull Request gegen dieses Konzept und kommentiert am Pull Request. Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8.
7. Koordinator meldet dem Betreiber Pull Request, Prüfergebnisse und offene Punkte.

**Rechte der Agenten:**
- Agenten arbeiten unter dem eigenen Dienst-Account „VC Automation“ mit eingeschränkten Rechten. Begründung: Pull Requests und Kommentare sind eindeutig dem Agenten zuzuordnen, und der Betreiber bleibt für Freigaben ein eigenes Konto. GitHub erlaubt niemandem, den eigenen Pull Request freizugeben.
- Agenten erstellen Branches und Pull Requests. Sie dürfen nicht direkt auf `main` schreiben.
- Merge nach `staging`: nur mit gesetztem Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8. Ein Merge nach `staging`, der DROP, DELETE oder TRUNCATE enthält, braucht die ausdrückliche Bestätigung des Betreibers im Pull Request (Vorschlag, Migrations-Punkt 5, Entscheidung offen). `main` ist der Produktionszweig und bleibt für Agenten gesperrt.
- Produktion: Freigabe durch den Betreiber; die Freigabe ist der Merge nach `main`.
- Datenbank-Zugang: Agenten haben keinen Zugang zu Datenbanken. Migrationen laufen nur über die Pipeline.
- Datenbankrechte (Konvention vom 21.12.2026): Jeder Pull Request, der Tabellen anlegt, liefert die nötigen `GRANT`- und `REVOKE`-Zeilen als eigene Datei unter `deploy/rechte/` mit (Name `JJJJ-MM-TT_thema.sql`). Die Datei enthält nur die Zeilen für `vc_staging`; die Zeilen für `vc_app` stehen auskommentiert darin und gelten erst beim Promote nach `main`. Der Projektinhaber prüft die Datei im Pull Request und führt sie mit einem Befehl aus. Agenten vergeben keine Rechte. Die Datei liegt nicht unter `db/migrations/` und wird von `deploy/migrate.sh` und den Workflows nicht ausgeführt.
- Schreibende Aktionen in Asana bleiben freigabepflichtig.
- Agenten sehen keine Geheimnisse (Deploy-Schlüssel, Passwörter).

## 9. Entscheidungen

- **Entschieden:** Grunddaten im Kern, Fachmodule bieten Funktionen (Weg A).
- **Entschieden:** Gemeinsame Personenbasis im Kern, Ehrenamt und Mannschaft ergänzen nur ihre eigenen Angaben.
- **Entschieden:** Trainingszeit (Wochentag, Uhrzeit, Ort) gehört dem Kern, Trainingsplanung der Trainingsverwaltung.
- **Entschieden:** Gestaltungsebene als PHP-Templates mit Designwerten (Weg A), kein getrenntes Frontend.
- **Entschieden:** Transaktionsmails über Lettermint.
- **Entschieden:** Asana als führende Aufgabenliste, Entscheidungen in `docs/` (Weg B).
- **Entschieden:** Agenten laufen unter dem Dienst-Account „VC Automation“ mit eingeschränkten Rechten. Sie erstellen Branches und Pull Requests.
- **Entschieden:** Testumgebung `test.vereinscockpit.app` auf demselben Server, eigene Datenbank. Sie existiert seit 2026-12-12 und wird per `deploy-staging.yml` bei Push auf `staging` mit Änderungen unter `web/`, `deploy/` oder `db/migrations/` befüllt.
- **Entschieden (14.12.2026):** Test läuft über den Branch `staging` mit automatischem Deploy nach grünen Prüfungen von GitHub Actions, Test-Agent und Kontrolleur. `main` ist der Produktionszweig; die Produktion startet nur durch den Betreiber, nie durch einen Agenten. Der bisherige Widerspruch (automatischer Merge auf Test und Freigabe durch den Betreiber vor dem Merge) ist damit aufgelöst.
- **Entschieden:** Umsetzungs-Branches werden von `staging` abgezweigt, nicht von `main`. Begründung: `main` enthält Stände, die auf `staging` noch fehlen (z. B. Deploy-Trigger und Startseite). Ein Branch von `main` würde sie beim Merge zurücksetzen.
- **Erledigt:** Branch-Schutz für `main` per Ruleset aktiv. Pull Request ist erforderlich, Force-Push und Löschen sind gesperrt.
- **Entschieden:** Branch-Schutz für `staging`. Merge nach `staging` nur über Pull Request, nur mit gesetztem Label `geprüft`. Force-Push und Löschen gesperrt, wie für `main`. Die Einrichtung im GitHub-Menü macht der Projektinhaber.
- **Zurückgestellt:** Vereinsbefragung. Erfolgt nach Fertigstellung des Produkts, zur Optimierung.
- **Entschieden:** Projekt-Koordinator startet die Agentenkette. Unteragenten arbeiten nur über Artefakte und die Aufrufe des Koordinators.
- **Entschieden (15.12.2026):** Adminbereich: Anmeldung mit eigenem Passwort, Passwort-Hashing und Sitzungen mit den Standardfunktionen von PHP. Kein Fremddienst.
- **Entschieden (15.12.2026):** Adminbereich: Logo-Upload im Adminbereich (Weg A). Erlaubt sind png, jpg und webp (Groß- und Kleinschreibung egal). Kein SVG. Maximal 2 MB. Der Inhalt der Datei wird geprüft, nicht nur die Endung. Der Upload-Ordner führt keine Skripte aus.
- **Entschieden (15.12.2026):** Adminbereich: zum Start zwei Konten mit der Rolle Admin. Feinere Rollen später.
- **Entschieden (15.12.2026):** Adminbereich: Designwerte (Farben, Schriften, Abstände) kommen in Phase 2, nicht in Phase 1.
- **Entschieden:** Designwerte sind Phase 2. Der Gestaltungs-Code auf `staging` (`core/Gestaltung/`) wird nicht weiterentwickelt und ist in Phase 1 nicht in Benutzung, bis Phase 2 beginnt. Die Schema-Datei kommt bei Wiederaufnahme nach `db/migrations/`. Der Eigentümer der Designwerte (Abschnitt 4) wird bei Phase 2 festgelegt, sofern nicht schon erledigt.
- **Entschieden (15.12.2026):** Adminbereich: Zuerst nur auf dem Test-Server. Die Produktion bekommt ihn erst nach Abnahme durch den Betreiber und nur über `main`.
- **Entschieden (Ergänzung zum Eintrag vom 15.12.2026):** Datenbank-Benutzer (vier):
  - `vc_web`: nur SELECT auf `kern_vereinsdaten` (Startseite).
  - `vc_admin`: SELECT, INSERT und UPDATE auf `kern_vereinsdaten` (Adminbereich), INSERT auf `kern_vereinsdaten_protokoll` (Änderungsprotokoll), SELECT auf `kern_admin_benutzer` (Anmeldeprüfung) sowie SELECT und INSERT auf `kern_admin_anmeldeversuche` (Ratenbremse).
  - `vc_anlegen`: nur INSERT auf `kern_admin_benutzer`, nur für das Anlegen von Admin-Konten per Kommandozeile (`deploy/admin_anlegen.php`). Zugangsdaten in `/etc/vc/anlegen-db.env` (root:root, Rechte 600). In der Produktion liegt die Datei in `/etc/vc-prod/anlegen-db.env`; das Skript wird dort mit `VC_CONFIG_DIR=/etc/vc-prod` aufgerufen. Die Ausnahme ist befristet: Sie wird überprüft, sobald der Kern eine Schnittstelle für Benutzerkonten bereitstellt (Benutzerverwaltung, Abschnitt 3). Bis dahin gilt sie. **Beendet (Entscheidung vom 23.12.2026):** `deploy/admin_anlegen.php` ist entfernt; die Ausnahme `vc_anlegen` gilt nicht mehr (M2-08).
  - `vc_migrate`: nur für Migrationen über die Pipeline.
- **Entschieden (Variante A):** Das Änderungsprotokoll gilt für alle Vereinsangaben (Name, Logo, Kontakt). Es hält Zeitpunkt, Benutzer, alten und neuen Wert fest. Der Protokolleintrag wird in derselben Transaktion geschrieben wie die Änderung.
- **Vorgeschlagen:** Datenbank-Migrationen automatisch auf Test, auf Produktion einmal pro Deployment frei (Abschnitt 8). Umgesetzt auf Test: Migrationsstufe in `deploy-staging.yml`, Skript `deploy/migrate.sh`. Der Prüfschritt fehlt. Berichtigung 20.12.2026: Die Migrationsstufe in `deploy.yml` ist vorhanden.
- **Entschieden (20.12.2026):** Keine zweite Freigabe in der GitHub-Umgebung `production`; der Pflicht-Prüfer entfällt. Der Merge des Pull Requests `staging` → `main` durch den Betreiber ist die Freigabe für Live. Begründung: Der Betreiber arbeitet allein; eine zweite Bestätigung im selben Vorgang ist ein zusätzlicher Handgriff ohne Prüfwert. Folge: `deploy.yml` läuft nach dem Merge unmittelbar, es gibt keine Wartestellung. Grenze: Die Freigabe bleibt beim Betreiber, ein Agent merged nie nach `main`. Die Umgebung `production` bleibt bestehen, weil dort die Deploy-Secrets hinterlegt sind.
- **Entschieden (19.12.2026):** Dokumentations-Agent. Zuständigkeit: schreibt Anleitungen und Seitenbeschreibungen nach jeder Umsetzung, nur auf dem Branch des Pull Requests. Das Betriebsprotokoll `docs/BETRIEB.md` gehoert nicht zur Dokumentationsaufgabe. Schreibrecht: nur auf Umsetzungs-Branches, nicht auf `staging` und `main`, kein Merge.
- **Entschieden (20.12.2026):** Ausnahme beendet (P1-03). Der Adminbereich schreibt Anmeldeversuche nicht mehr direkt; der Schreibweg ist `web/kern/anmeldeversuche.php`. `vc_admin` behält SELECT und INSERT auf `kern_admin_anmeldeversuche`, weil die Ratenbremse vor der Sitzung greifen muss und die Kern-Schnittstelle mit dieser Verbindung arbeitet. Die Rechte sind Werkzeug der Schnittstelle, kein eigener Schreibweg.
- **Adminbereich, Ratenbremse Anmeldung (Option B, Entscheidung des Betreibers vom 15.12.2026):**
  - 5 Fehlversuche pro Benutzername innerhalb von 15 Minuten führen zu einer Sperre.
  - Die Sperre dauert genau 15 Minuten ab dem fünften Fehlversuch. Weitere Versuche während der Sperre verlängern sie nicht.
  - Versuche während der Sperre werden abgewiesen, ohne als Fehlversuch gezählt zu werden. Das richtige Passwort wird während der Sperre ebenfalls abgewiesen.
  - Ein erfolgreicher Login setzt den Zähler zurück. Ein Erfolg hebt eine laufende Sperre nicht auf.
  - Die Sperre gilt pro Benutzername, nicht pro IP-Adresse.
  - Ein nicht lesbarer Zeitstempel im Anmeldeversuch wird wie ein Datenbankfehler behandelt: Die Anmeldung zeigt „Die Anmeldung ist derzeit nicht verfügbar.“ und sperrt nicht.
- **Adminbereich, bekannte Restrisiken Anmeldung:**
  - Ein Dritter kann einen Benutzernamen sperren.
  - Die Prüfung ist nicht atomar. Bei gleichzeitigen Versuchen sind Abweichungen möglich.
- **Entschieden (17.12.2026), Kontaktdaten der Vereinsangaben:** Name ist Pflicht. Von E-Mail und Telefon muss mindestens eines gefüllt sein; beide sind freiwillig. Format der Felder: Beide Werte werden vor der Prüfung getrimmt; ein Wert aus reinen Leerzeichen gilt als leer. E-Mail: gültige Adresse nach `filter_var(..., FILTER_VALIDATE_EMAIL)`, maximal 254 Zeichen. Telefon: nur Ziffern, Leerzeichen, `+`, `/`, `-` und Klammern; mindestens 6 Ziffern. Leer ist bei beiden erlaubt. Regel bleibt: Name Pflicht, mindestens einer der beiden Kontaktwege gefüllt. Begründung: Ein Verein ohne gepflegte E-Mail darf die Stammdaten nicht blockiert bekommen, eine Startseite ohne jeden Kontaktweg ist aber unbrauchbar. Betrifft Abschnitt 4 (Zeile Vereinsangaben) und die Validierung im Adminbereich. Die Anpassung der Validierung im Formular folgt als eigener Pull Request nach Merge dieses Eintrags.
- **Entschieden (17.12.2026), Begriff „Stand“ bei gleichzeitigem Ändern (Abschnitt 5, Punkt 5):** Stand heißt der Vergleich der Werte, die der Benutzer beim Öffnen gesehen hat, nicht ein Zeitstempel. Begründung: kein Migrationsbedarf, und für den Anwendungsfall reicht es. Grenze: Eine Änderung A → B → A durch einen Dritten fällt nicht auf. Der Vergleich erfolgt je Feld: Gespeichert wird nur, wenn sich mindestens ein Feld geändert hat, und jedes geänderte Feld wird gegen den Wert geprüft, den der Benutzer gesehen hat. Der Fall A → B → A wird vom Änderungsprotokoll (Abschnitt 5.4) aufgedeckt, weil dort jede Änderung mit Benutzer und Werten steht. Eine Versionsspalte bleibt möglich, falls das später gebraucht wird.
- **Entschieden (18.12.2026), Konfiguration pro Umgebung:** Test und Produktion liegen auf demselben Server, deshalb wird der Konfigurationsordner über die Umgebungsvariable `VC_CONFIG_DIR` gewählt. Standard ist `/etc/vc` (Test). Die Produktion nutzt `/etc/vc-prod` und setzt die Variable im Nginx-Block über `fastcgi_param`; auf der Kommandozeile wird sie vor dem Aufruf gesetzt. Grund: Der Pfad war fest verdrahtet, dadurch las die Produktion die Testdatenbank. Ist die Variable als Text übergeben, gilt sie verbindlich; eine fehlende, leere oder nicht als Text übergebene Variable bedeutet `/etc/vc`. Ein ungültiger Wert führt nicht zum Rückfall auf `/etc/vc`: Die betroffenen Seiten können ihre Daten dann nicht lesen. Die Anmeldung zeigt „Die Anmeldung ist derzeit nicht verfügbar.“, die Stammdaten melden beim Speichern „Die Vereinsdaten konnten nicht gespeichert werden.“, die Startseite zeigt den Platzhalter. Der aufgelöste Pfad steht im PHP-Fehlerprotokoll; Zugangsdaten stehen nie darin.
- **Entschieden (20.12.2026):** Datenbankrechte für Seitentexte und Aktuelles auf `vc_staging` vergeben (Tabellen `kern_seitentexte`, `kern_seitentexte_protokoll`, `kern_aktuelles`). Rechte wie folgt:
  - `vc_web`: SELECT auf `kern_seitentexte` und `kern_aktuelles` (öffentliche Seiten).
  - `vc_admin`: SELECT und UPDATE auf `kern_seitentexte`; INSERT auf `kern_seitentexte_protokoll`; SELECT, INSERT, UPDATE und DELETE auf `kern_aktuelles`.
  - Offen (ausdrücklich): SELECT auf `kern_seitentexte_protokoll` für `vc_admin` (spätere Protokollanzeige).
  - Die Vergabe erfolgt durch den Betreiber; Agenten vergeben keine Rechte und haben keinen Datenbankzugang (Abschnitt 8). Das gilt auch für weitere Rechte.
- **Entschieden (19.12.2026):** Reihenfolge der Agentenkette: Umsetzung, Dokumentation, Test-Agent, Kontrolleur, Meldung. Begruendung: Test-Agent und Kontrolleur pruefen den endgueltigen Stand, der gemergt wird.
- **Entschieden (20.12.2026):** Keine Fristen in Asana. Die Reihenfolge der Abarbeitung bestimmt die Numerierung der Aufgaben; Tag- und Phasenangaben sind Orientierung, keine Frist. Begründung: Der Projektinhaber arbeitet, wenn er Zeit hat, nicht nach Frist. Der Projekt-Koordinator meldet deshalb keine Fälligkeiten, sondern die nächste offene Nummer, Blocker und Aufgaben ohne Akzeptanzkriterien.
- **Entschieden (20.12.2026):** Übernahme von Test nach Live über den Workflow „Promote“: Der Workflow prüft die Vorbedingungen und legt den Pull Request `staging` → `main` an. Den Merge löst der Betreiber mit einem Klick aus. Ein automatischer Merge durch einen Workflow ist nicht eingerichtet, weil GitHub die Actions-App im Ruleset dieses Repositories nicht als Ausnahme zulässt (geprüft am 20.12.2026). Freigabe für Live bleibt beim Betreiber, nie bei einem Agenten.
- **Entschieden (20.12.2026), Label:** Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8. Für den Merge nach `main` prüft der Promote-Workflow zusätzlich die Prüfläufe auf `staging` und dass kein offener Pull Request nach `staging` besteht.
- **Entschieden (20.12.2026):** Ein manueller Start des Produktions-Deploys ist nur auf `main` möglich. Andere Branches werden abgewiesen.
- **Ist-Stand (Berichtigung 20.12.2026, offen als M8-01):** Migrationen und Code-Austausch laufen in beiden Deploy-Wegen; die Reihenfolge unterscheidet sich. Produktion migriert vor dem Code-Austausch, der Test-Weg tauscht den Code zuerst aus und migriert danach. Die Statusdatei der Datenbanksicherung prüft bisher nur der Test-Weg, und zwar als letzten Schritt des Laufs.
- **Entschieden (20.12.2026), Klarstellung „VC Automation“:** „VC Automation“ ist der Name der Agenten-Laufzeit in Langdock, nicht eine GitHub-Identität. GitHub-Aktionen (Branches, Pull Requests, Kommentare) laufen über das verbundene GitHub-Konto; Merges nach `main` macht der Betreiber mit einem Klick auf „Merge pull request“; der Promote-Workflow erstellt nur den Pull Request. Damit ist der bisher offene Punkt „Dienst-Account“ präzisiert: Ein zweites GitHub-Konto für Agenten-Pull-Requests ist nicht erforderlich.
- **Entschieden (20.12.2026):** Der 90-Tage-Plan ist modular geordnet statt in Phasen. Acht Arbeitsmodule M1 bis M8, Aufgaben mit `M<Modul>-<Nummer>`. Die Produktmodule aus Abschnitt 3 liegen in M5. Aufgaben sind Unteraufgaben ihres Arbeitsmoduls; erledigte Aufgaben bleiben flach. Fristen entfallen vollständig, die Reihenfolge ersetzt sie (Abschnitt 3a und 8). Begründung: Die Phasen P1 bis P4 hatten Tagesspannen in den Notizen, die nach dem Umbau falsch waren und am 20.12.2026 entfernt wurden; außerdem brachte die Phaseneinteilung Arbeitsschritte zusammen, die nichts miteinander zu tun haben.
- **Klarstellung (20.12.2026):** „Phase“ hat im Dokument zwei Bedeutungen. In Abschnitt 3, 4, 6 und 9 (Gestaltungsebene) meint „Phase 1“ und „Phase 2“ die Produktstufe der Gestaltung; das bleibt so. Für den Plan gibt es keine Phasen mehr. Ist die Planeinteilung gemeint, heißt sie „Arbeitsmodul“.
- **Entschieden (20.12.2026), Ablageort der Designwerte (M3-01):** Variante A. Ergänzt den Eintrag „Designwerte sind Phase 2“: Der Ablageort ist entschieden, die Entwicklung der Designwerte bleibt Phase 2. Der Gestaltungs-Code wandert von `core/Gestaltung/` nach `web/kern/gestaltung/`. Begründung: Beide Deploy-Workflows lösen bei Änderungen unter `web/` aus (Abschnitt 8), `core/` dagegen nicht; der Code kommt damit in den Bereich, den die Deployments umfassen, ohne dass `deploy.yml` oder `deploy-staging.yml` geändert werden müssen. Ausgeliefert heißt nicht aufrufbar: Nach Abschnitt 5.8 ist Code des Kerns über den Webserver nicht direkt aufrufbar. Eine eigene Nginx-Regel für `web/kern/` ist dort noch nicht benannt; sie bleibt beim Betreiber. Variante B (Ausliefern von `core/`) entfällt. Folge: Der Umzug ist Teil von M3-01; erst danach starten M3-02 bis M3-04 und M4-03. Eigentümer der Designwerte bleibt der Kern (Abschnitt 4); damit ist der im Eintrag „Designwerte sind Phase 2“ offen gelassene Punkt geklärt.
- **Entschieden (20.12.2026), Benutzerverwaltung im Adminbereich (M2-02):** Eine Rollenspalte gibt es nicht; beide Konten zum Start sind Admin, feinere Rollen folgen bei Bedarf (Eintrag vom 15.12.2026). Für die Verwaltung gelten vier Regeln: ohne Anmeldung kein Zugriff; nur angemeldete Konten sehen die Liste; das letzte aktive Konto lässt sich nicht deaktivieren; ein Konto kann sich nicht selbst deaktivieren. Wird ein Konto deaktiviert, endet seine laufende Sitzung beim nächsten Aufruf. Änderungen an Konten werden protokolliert (angelegt, Passwort gesetzt, deaktiviert, aktiviert), ohne Passwörter und ohne Hashes, in derselben Transaktion wie die Änderung. Schreibweg ist `web/kern/benutzer.php`; `web/admin/benutzer.php` enthält kein SQL. Die Datenbankrechte vergibt der Betreiber (SELECT, INSERT und UPDATE auf `kern_admin_benutzer`, INSERT auf `kern_admin_benutzer_protokoll`). Die Ausnahme `vc_anlegen` bleibt befristet bestehen, bis `deploy/admin_anlegen.php` durch die Seite ersetzt ist.
- **Entschieden (21.12.2026), Personenbasis (M2-03a):**
  - Mitgliedsstatus-Werte: `aktiv`, `passiv`, `ruhend`, `ausgetreten`. Bestätigt durch den Projektinhaber.
  - Die Seite `web/admin/personen.php` steht in der Liste nach Abschnitt 5.8 als entschieden (nur nach Anmeldung).
  - Datenbankrechte für Personendaten: `vc_admin` braucht SELECT, INSERT und UPDATE auf `kern_personen` sowie INSERT auf `kern_personen_protokoll`. Die Vergabe erfolgt durch den Projektinhaber; Agenten vergeben keine Rechte und haben keinen Datenbankzugang (Abschnitt 8).
  - Offen: SELECT auf `kern_personen_protokoll` für `vc_admin` (Protokollanzeige, M2-03c).
- **Entschieden (21.12.2026), Personenbasis, Regeln (Verweis: Abschnitt 4, Zeile Personenbasis):**
  - Kontakt: Vorname und Nachname sind Pflicht; dazu mindestens E-Mail oder Telefon.
  - Dubletten: gleicher Vor- und Nachname, ohne Beachtung von Groß-/Kleinschreibung, gilt als dieselbe Person. Die Grenze, dass zwei verschiedene Personen mit gleichem Namen nicht angelegt werden können, ist am 21.12.2026 bewusst akzeptiert und kein offener Punkt.
  - Status `ausgetreten` (Variante C): Werte siehe oben. „Ausgetreten“ setzt zusätzlich ein Austrittsdatum. In Auswahllisten anderer Module (Kader, Einsätze, Trainingsanwesenheit) wird eine ausgetretene Person nicht mehr angeboten. Der Datensatz bleibt erhalten. In der Mitgliederstatistik bleibt die Person als „ehemalig“ sichtbar; auf die Zahl der aktiven Mitglieder zählt sie nicht.
  - Ausdrücklich ausgeklammert: Löschung oder Aufbewahrungsfristen für Personendaten. Das ist bewusst kein Gegenstand dieser Entscheidung.

- **Entschieden (21.12.2026), Label `geprüft`:** Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8. Begründung (Sachverhalt, keine eigene Entscheidung): Die Testseite ist vor dem Merge nach `staging` nicht erreichbar; ihre Prüfung macht der Projektinhaber nach dem Deploy.

- **Entschieden (21.12.2026), Mannschaften (M2-03b):** Eigentümer der Tabellen `kern_mannschaften` und `kern_mannschaften_personen` ist der Kern (Abschnitt 4, Zeile „Mannschaft“). Schreibweg: `web/kern/mannschaften.php`. Personen werden über Verweise auf `kern_personen` zugeordnet, nie durch Kopie von Namen oder Kontaktdaten. Kader und Spielerangaben bleiben bei der Mannschaftsverwaltung (M5-02).
- **Entschieden (21.12.2026), Trainingszeiten (M2-03c):** Die Seite `web/admin/trainingszeiten.php` ist nur nach Anmeldung erreichbar (Fortschreibung von Abschnitt 5.8, im Muster der Einträge zu `personen.php` und `mannschaften.php`). Eigentümer der Trainingszeit bleibt der Kern (Abschnitt 4), Schreibweg `web/kern/trainingszeiten.php`.
- **Entschieden (21.12.2026), generelle Regel für Adminseiten (Abschnitt 5.8):** Alle Seiten unter `web/admin/` sind nur nach Anmeldung erreichbar. Die Einzelaufzählung in Abschnitt 5.8 nennt Beispiele; öffentliche Seiten bleiben ausdrücklich ohne Anmeldung. Die Einträge zu `personen.php`, `mannschaften.php` und `trainingszeiten.php` sind Anwendungen dieser Regel.
- **Entschieden (21.12.2026), Warnung statt Blockade (Abschnitt 5, Punkt 10):** Wenn eine Eingabe gültig ist, aber mit bestehenden Daten kollidiert, wird gespeichert und eine Warnung angezeigt; blockiert wird nur bei echten Fehlern. Erster Anwendungsfall: Trainingszeiten, die sich am selben Ort überschneiden.
- **Entschieden (21.12.2026), Trainingszeiten: Änderungsprotokoll ist Pflicht.** Tabelle `kern_trainingszeiten_protokoll`, Migration `0011_trainingszeiten_protokoll.sql` (eigene Datei, getrennt von 0010). Eigentümer Kern. Erfasst werden Anlegen, Ändern und Archivieren: je geändertem Feld eine Zeile mit Benutzer, Zeitpunkt, altem und neuem Wert, in derselben Transaktion wie die Änderung. Die frühere Auslegung „kein Protokoll für Trainingszeiten“ ist damit erledigt.
- **Entschieden (21.12.2026), Trainingszeiten: Archivieren statt Löschen.** Kein hartes Löschen. `kern_trainingszeiten` hat die Spalte `archiviert_am` (NULL = aktiv, gesetzt = archiviert). Die Oberfläche bietet „archivieren“ und „wiederherstellen“ statt „löschen“; archivierte Zeiten erscheinen im Filter „archiviert“ und bleiben lesbar. Datenbankrechte für `vc_admin`: SELECT, INSERT und UPDATE auf `kern_trainingszeiten`; SELECT und INSERT auf `kern_trainingszeiten_protokoll`; kein DELETE auf beiden Tabellen. Die Vergabe erfolgt durch den Projektinhaber.
- **Entschieden (21.12.2026), Datenbankrechte: Konvention für Rechte-Dateien.** Wer vergibt: der Projektinhaber. Wer bereitet vor: der Agent des Pull Requests, der Tabellen anlegt, als Datei `deploy/rechte/JJJJ-MM-TT_thema.sql` mit `GRANT`- und `REVOKE`-Zeilen für `vc_staging`; die Zeilen für `vc_app` stehen auskommentiert im selben Dokument und gelten erst beim Promote nach `main`. Wo die Datei liegt: `deploy/rechte/`, nicht unter `db/migrations/`. Wie sie ausgeführt wird: Der Projektinhaber prüft sie im Pull Request und führt sie mit einem Befehl aus, zum Beispiel `ssh <Zugang siehe Betreiber> 'sudo mysql' < deploy/rechte/2026-12-21_personenbasis.sql`. Die Pipeline führt diese Dateien nicht aus (`deploy/migrate.sh` liest nur `db/migrations/`). Bereits vergebene Rechte liegen ab dem 21.12.2026 als Dateien vor: `2026-12-21_personenbasis.sql`, `2026-12-21_mannschaften.sql`, `2026-12-21_trainingszeiten.sql`.
- **Entschieden (23.12.2026), DELETE auf `kern_mannschaften_personen`:** DELETE für `vc_admin` auf `kern_mannschaften_personen` bleibt bestehen, bestätigt durch den Betreiber am 23.12.2026. Begründung: Eine Zuordnung Person zu Mannschaft kann ohne DELETE nicht entfernt werden.
- **Entschieden (23.12.2026), Label `geprüft` bei reinen Dokumentations-PRs:** Bei Pull Requests, die ausschließlich Dokumentation ändern, gilt das Label `geprüft` nach dem Absatz „Grün heißt“ in Abschnitt 8 ohne die Prüfungen „Screenshots“ und „Eigentümer-Regel“, wenn die vorhandenen CI-Tests grün sind und keine Abweichung vom Konzept besteht. Begründung: Reine Dokumentation kann die Screenshot- und Eigentümer-Prüfung nicht auslösen. Quelle: Entscheidung des Betreibers. Die Ausnahme gilt nur für Dokumentations-PRs; alle anderen Pull Requests folgen dem Absatz „Grün heißt“ in Abschnitt 8 vollständig.
- **Entschieden (23.12.2026):** deploy/admin_anlegen.php entfernt; Ausnahme vc_anlegen beendet (M2-08). Entzug der Datenbankrechte und Zugangsdateien auf dem Server: Betreiber.
- **Entschieden (23.12.2026), Dashboard (M2-04, Variante A):** SELECT für `vc_admin` auf `kern_personen_protokoll`, `kern_seitentexte_protokoll` und `kern_vereinsdaten_protokoll` für Dashboard und Protokollanzeige; Vergabe durch den Betreiber (Datei `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql`, drei GRANTs).
- **Entschieden (23.12.2026), Mannschaften-Protokoll (M2-04):** Das Protokoll `kern_mannschaften_protokoll` (Migration 0012) wird geschrieben: je geaendertem Feld eine Zeile mit altem und neuem Wert, Benutzer und Zeitpunkt, in derselben Transaktion wie die Aenderung. Felder: `name` und `aktiv`; beim Anlegen je Feld eine Zeile. Die Schreibfunktionen (Anlegen, Umbenennen, Aktiv setzen) stehen im Pull Request #104 in `web/kern/mannschaften.php`. Zuordnungen Person zu Mannschaft werden weiter im Personenprotokoll geschrieben (Feld `mannschaft`); Konzept Abschnitt 4 und 5.4 nennen dazu nichts Ausdrueckliches, Bestaetigung durch den Projektinhaber steht aus. Lesen fuer das Dashboard erfolgt ueber `kern_mannschaften_protokoll_letzte()` in `web/kern/mannschaften.php`. Das SELECT-Recht fuer `vc_admin` auf `kern_mannschaften_protokoll` vergibt der Betreiber; in `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql` steht der GRANT auskommentiert (NICHT VERGEBEN).
- **Entschieden (23.12.2026), Zuordnungsregel (Entscheidung 1A):** Die Zuordnung Person zu Mannschaft steht im Personenprotokoll (`kern_personen_protokoll`, Feld `mannschaft`; alter und neuer Wert = Name der Mannschaft). Der Schreibweg für diese Protokollzeile ist `web/kern/personen.php` (Funktion `kern_personen_mannschaft_protokollieren()`). `web/kern/mannschaften.php` schreibt die Protokollzeile nicht selbst, sondern ruft diese Funktion innerhalb derselben Transaktion auf. Die Verbindung selbst (`kern_mannschaften_personen`) bleibt bei `web/kern/mannschaften.php` (Abschnitt 4).
- **Entschieden (23.12.2026), Name im Protokoll (Entscheidung 2A):** Der Mannschaftsname bleibt als Protokollwert (alter und neuer Wert) im Personenprotokoll. Protokollwerte dürfen den Wert zum Zeitpunkt der Änderung enthalten (Abschnitt 2, Punkt 1). Die Anzeige liest weiterhin die Quelle (`kern_mannschaften.name`), nicht den Protokollwert.
- **Entschieden (23.12.2026), Datenbankrecht Mannschaften-Protokoll, INSERT (Nachtrag zu M2-04):** Die Schreibfunktionen in `web/kern/mannschaften.php` brauchen für `vc_admin` INSERT auf `kern_mannschaften_protokoll` (Migration 0012). Der GRANT steht in `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql` auskommentiert, für `vc_staging` und `vc_app`. Status: NICHT VERGEBEN. Betreiber-Schritt: der Betreiber vergibt SELECT und INSERT nach Migration 0012. Agenten vergeben keine Rechte.
- **Entschieden (23.12.2026), Koordinator-Entscheidungen (Regel, Auftrag des Projektinhabers):**
  - Der Koordinator (VC) darf Umsetzungsdetails selbst entscheiden, wenn sie im bestehenden Konzept liegen und keine der folgenden Grenzen berühren. Jede solche Entscheidung wird in Abschnitt 9 mit Datum und Kennzeichnung „Koordinator-Entscheidung“ festgehalten und ist widerrufbar.
  - Grenzen (bleiben beim Projektinhaber): Änderungen an Konzept-Grundsätzen, Live (`main`) und Promote, Rechte-Vergabe (Betreiber), Rechtstexte, Preise, Verträge, Kundenkontakt, personenbezogene Daten, neue Asana-Aufgaben (nur nach Freigabe).
- **Freigabe erteilt (Sichtregel Personen-Kontaktdaten, Entscheidungsvorschlag des Koordinators, vom Projektinhaber am 23.12.2026 freigegeben):** Kontaktdaten von Personen sind nur für angemeldete Administratoren im Adminbereich sichtbar, nie öffentlich, nie in Protokollanzeigen außer für Administratoren.
- **Status: freigegeben 23.12.2026, Freischaltung pro Modul für den ganzen Verein (Modulschnittstelle):**
  - Ein Modul wird an einer Stelle registriert (Menüpunkt, Rechte, Tabellen, Einstellungen). Navigation und Adminbereich lesen diese Registrierung.
  - Migrationen liegen in `db/migrations/` wie in Abschnitt 8.
  - Rechte nach Konvention `deploy/rechte/JJJJ-MM-TT_thema.sql`.
  - Keine Änderung an der Kern-Oberfläche.
- **Koordinator-Entscheidung (23.12.2026), Datenbankrechte Modulschnittstelle (M2-05):** Rechte-Datei `deploy/rechte/2026-12-23_modulschnittstelle.sql`, nur für `vc_staging`. `vc_web`: SELECT auf `kern_module_freischaltung` (Navigation und Adminbereich). `vc_admin`: SELECT, INSERT und UPDATE auf `kern_module_freischaltung` (Schreibweg `web/kern/module.php`). Die Zeilen für `vc_app` stehen auskommentiert und gelten erst beim Promote nach `main`. Die Vergabe erfolgt durch den Betreiber; Agenten vergeben keine Rechte. Widerrufbar durch den Projektinhaber.
- **Koordinator-Entscheidung (23.12.2026), Schreibweg Modulfreischaltung (M2-05):** Der Schalter im Adminbereich (`web/admin/index.php`) sendet ein CSRF-geschütztes Formular und ruft die Kern-Funktion `vc_modul_freischaltung_setzen()` in `web/kern/module.php` auf. Umsetzungsdetail gemäß Regel vom 23.12.2026. Die Funktion schreibt nur, wenn der angezeigte Zustand noch gilt (Abschnitt 5, Punkt 5); bei Abweichung erfolgt keine Änderung und die Meldung „Der Zustand wurde inzwischen geändert, bitte Seite neu laden.“ Der Schalter zeigt vorab die Auswirkung (Abschnitt 5, Punkt 3). Widerrufbar durch den Projektinhaber.
- **ZURÜCKGENOMMEN am 25.12.2026 (siehe Eintrag vom 25.12.2026, Punkt 3). Der Eintrag bleibt als Beleg stehen.** **Koordinator-Entscheidung (23.12.2026), Austrittsdatum bei anderem Status (M2-03.3, PR #109):** Bei einem anderen Mitgliedsstatus als `ausgetreten` wird das Austrittsdatum (`kern_personen.austrittsdatum`) geleert. Das Protokoll (`kern_personen_protokoll`) behält den alten Wert als Protokollwert (Abschnitt 2, Punkt 1). Umsetzungsdetail gemäß Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.
- **Koordinator-Entscheidung (23.12.2026), Protokollanzeige ohne Werte, letzte 50 Einträge (M2-03.4):** Die Seite `web/admin/protokoll.php` zeigt je Protokolleintrag Bereich (Personen, Trainingszeiten), Feld, Zeitpunkt und Benutzer. Alte und neue Werte werden nicht angezeigt. Angezeigt werden die letzten 50 Einträge, neueste zuerst, aus beiden Protokollen zusammen. Lesen nur über `web/kern/personen.php` und `web/kern/trainingszeiten.php` (nur SELECT); kein SQL in `web/admin/`. Nur nach Anmeldung, ohne Formular. Rechte für `vc_admin`: SELECT auf `kern_personen_protokoll` (`deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql`) und SELECT auf `kern_trainingszeiten_protokoll` (`deploy/rechte/2026-12-21_trainingszeiten.sql`). Keine neue Rechte-Datei. Umsetzungsdetail gemäß Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.

- **Umzug umgesetzt (24.12.2026), Umzug Gestaltungs-Code (M3-01, Koordinator-Entscheidung, auf Freigabe des Projektinhabers):** Die Dateien `CssVariablen.php`, `DesignSpeicher.php`, `DesignWerte.php` und `templates/stil.php` liegen unter `web/kern/gestaltung/` (Branch `umsetzung/m3-01-gestaltung-umzug`, Pull Request nach `staging`). Der Inhalt ist unverändert; Verweise in `tests/gestaltung_test.php` sind angepasst. `core/Gestaltung/schema.sql` bleibt liegen (gehört zu M3-02). Die Originale `CssVariablen.php`, `DesignSpeicher.php`, `DesignWerte.php` und `templates/stil.php` unter `core/Gestaltung/` sind gelöscht. Widerrufbar durch den Projektinhaber.
- **Entscheidung Projektinhaber (bestaetigt im Chat), 24.12.2026, Reihenfolge-Ausnahme M3-01:** Der Umzug M3-01 (Gestaltungs-Code nach `web/kern/gestaltung/`) wird vor dem Abschluss von M2-05 auf `staging` genommen. Das ist eine Ausnahme zur Reihenfolge der Arbeitsmodule. Bezug: Abschnitt 3a.

- **Koordinator-Entscheidung (24.12.2026), Rollen im Adminbereich (M2-06, Korrekturrunde zu PR #112):**
  - Umfang: zum Start nur die Rolle `admin`. Die Rollen Verwaltung und Nur-Lesen, die Rechte je Rolle und der Schreibweg zum Aendern einer Rolle sind nicht gebaut. Bestehende Konten erhalten per Migration `0015` die Rolle `admin`.
  - 403-Verhalten: Hat ein Konto ein gueltiges Passwort, aber eine ungueltige Rolle, antwortet die Anmeldung mit 403 ohne Inhalt, legt keine Sitzung an und zaehlt den Versuch nicht als erfolgreich. Eine bestehende Sitzung mit ungueltiger Rolle wird beendet; die Antwort ist 403 ohne Inhalt.
  - Rollenabfrage: Das SQL dafuer steht in der Kern-Schnittstelle `web/kern/konto_aktiv.php` (`kern_admin_konto_status()`, `kern_admin_anmeldekonto_lesen()`). In `web/admin/` steht kein SQL.
  - Rechte-Datei `deploy/rechte/2026-12-24_rollen.sql` mit Pruefung durch den Betreiber: keine aktiven GRANTs. Falls `vc_admin` SELECT und UPDATE auf `kern_admin_benutzer` schon hat, ist nichts zu vergeben (Pruefung per `SHOW GRANTS`). Die Zeile fuer `vc_app` steht auskommentiert. Die Vergabe bleibt beim Betreiber.
  - Umsetzungsdetail gemaess Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.
- **Entscheidung Projektinhaber (Protokoll), Koordinator (Umfang Rolle admin) (24.12.2026), Rechteverhalten im Adminbereich (M2-07, Start: Rolle admin):**
  - Umfang zum Start: nur die Rolle `admin`. Rechte-Matrix je Bereich und Aktion sowie Rechte je Verein sind nicht gebaut und bleiben spaeter (Fachentscheidung).
  - Protokoll verweigerter Zugriffe ist aus M2-07 gestrichen (Entscheidung Projektinhaber, 24.12.2026, Personendaten). Eine spaetere Aufnahme braucht eine neue Entscheidung.
  - Zentrale Pruefung in `web/kern/rechte.php` (`kern_recht_seite_pruefen()`). Sie laeuft ueber `vc_admin_angemeldet()`, das jede Adminseite zu Beginn aufruft. Jede Adminseite ist einem Recht zugeordnet; eine nicht eingetragene Seite ist gesperrt.
  - Oberflaeche gehoert zur Funktion (Abschnitt 5, Punkt 9): Menuepunkte und Schaltflaechen werden nur angezeigt, wenn das Recht vorhanden ist.
  - Zugriff ohne Recht: 403 ohne Inhalt, wie bei M2-05 und M2-06.
  - Kein SQL in `web/admin/` (Abschnitt 5.2); keine neue Tabelle, daher keine Rechte-Datei.
  - Herkunft: Entscheidung Projektinhaber (Streichung Protokoll); Umfang Rolle admin nach Konzept (15.12., M2-06).
- **Entscheidung Projektinhaber (24.12.2026):** Die bereits auf vc_app vergebenen Rechte für vc_admin (laut SHOW GRANTS 24.12.2026) bleiben bestehen. Der Promote-Schritt für Rechte entfällt insoweit; vc_app-Rechte für die restlichen Dateien (deploy/rechte) werden beim Promote geprüft.

- **Entschieden (25.12.2026), Projektinhaber, M2-03 Grunddaten (Personenbasis, Mannschaften, Trainingszeiten):**
  - **(1) Kontaktregel für Personen:** Vorname und Nachname sind Pflicht; dazu mindestens E-Mail oder Telefon. Bestätigt die Regel vom 21.12.2026 (Eintrag Personenbasis, Regeln).
  - **(2) Doppelte Namen:** Gleicher Vor- und Nachname, ohne Beachtung von Groß-/Kleinschreibung, gilt als dieselbe Person. Die Grenze, dass zwei verschiedene Personen mit gleichem Namen nicht angelegt werden können, ist bewusst akzeptiert. Bestätigt die Regel vom 21.12.2026.
  - **(3) Status „ausgetreten“, Variante C:** Der Status verlangt ein Austrittsdatum. Die Person verschwindet aus Auswahllisten anderer Module; der Datensatz bleibt erhalten. Das Austrittsdatum bleibt erhalten, auch wenn der Status später auf einen anderen Wert gesetzt wird. Die Koordinator-Regel vom 23.12.2026 (Leeren des Austrittsdatums beim Wechsel auf einen anderen Status) wird zurückgenommen. Der Eintrag vom 23.12.2026 ist als zurückgenommen markiert, nicht gelöscht.
  - **(4) Akzeptanzkriterien M2-03** (Personenbasis, Mannschaften, Trainingszeiten) sind bestätigt. Grundlage ist der Vorschlag in der Asana-Aufgabe M2-03 vom 20.12.2026, mit dieser Entscheidung bestätigt.
  - **Umsetzung (Stand 25.12.2026):** Die Regel vom 23.12.2026 war im Code umgesetzt (Prüfung der Personenangaben in `web/kern/personen.php`, Hinweistext in `web/admin/personen.php`, Tests in `tests/personen_austritt_test.php`). Sie wird auf Variante C umgestellt. Keine Migration nötig; `db/migrations/0014_personen_austritt.sql` bleibt unverändert. Pull Request: „M2-Entscheidungen 25.12.2026 (Konzept und Austrittsdatum)“.

- **Koordinator-Entscheidung (25.12.2026), Designwerte-Tabelle (M3-02). Status: offen zur Bestätigung durch den Projektinhaber.**
  - Migration `db/migrations/0016_design_werte.sql` legt `vc_design_werte` (Primärschlüssel `verein_id`, `schluessel`) und `kern_design_werte_protokoll` an. Die Asana-Notiz nennt 0015; diese Nummer ist seit M2-06 belegt, daher 0016.
  - Rechte-Datei `deploy/rechte/2026-12-25_gestaltung.sql`, nur für `vc_staging`. `vc_web`: SELECT auf `vc_design_werte`. `vc_admin`: SELECT, INSERT und UPDATE auf `vc_design_werte`, INSERT auf `kern_design_werte_protokoll`. Die Zeilen für `vc_app` stehen auskommentiert und gelten erst beim Promote nach `main`. Die Vergabe erfolgt durch den Betreiber; Agenten vergeben keine Rechte.
  - Schreibweg: `web/kern/gestaltung/DesignSpeicher.php` ist die einzige Stelle mit SQL auf diese Tabellen. Die Verbindung läuft über `web/kern/gestaltung/designwerte_schnittstelle.php`. Die Seite `web/admin/designwerte.php` enthält kein SQL.
  - Verein: fest `DW_VEREIN_ID = 1`, bis es eine Mandantentabelle gibt.
  - Stand-Schutz (Abschnitt 5, Punkt 5): Jedes geänderte Feld wird gegen den Datenbankwert geprüft. Weicht eines ab, wird nichts geschrieben (alles oder nichts). Der Stand erkennt keine Rückkehr von A über B nach A; das Protokoll macht sie nachvollziehbar.
  - Protokoll (Abschnitt 5, Punkt 4): je geändertem Feld eine Zeile, in derselben Transaktion wie die Änderung. Schlägt die Protokollzeile fehl, wird auch der Wert zurückgerollt.
  - Auswirkung (Abschnitt 5, Punkt 3): ein Text je betroffenem Bereich (Farben, Schriften, Logo-Ausrichtung, Abstände). Keine Vorschau (M3-03) und keine Kontrastwarnung (M3-04). Die Prüfung liefert Kontrastwarnungen bereits zurück; angezeigt werden sie in M3-02 nicht.
  - Rechte und Navigation: Die Seite `designwerte.php` ist in `web/kern/rechte.php` (`VC_SEITEN_RECHTE`, `'designwerte.php' => 'admin'`) eingetragen; der Navigationspunkt mit Rechteprüfung steht in `web/admin/index.php`. Beide Dateien sind im Pull Request #125 enthalten (Abgleich mit dem Diff gegen `staging`, 25.12.2026). Entschieden nach Empfehlung, Freigabe durch den Projektinhaber am 25.12.2026 (siehe `docs/ENTSCHEIDUNGEN.md`, B-05).
  - `core/Gestaltung/schema.sql` bleibt liegen. Ob die Datei entfernt wird, ist eine eigene Entscheidung.
  - Umsetzungsdetail gemäß Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.

- **Koordinator-Entscheidung (25.12.2026), Vorschau der Designwerte (M3-03). Status: offen zur Bestätigung durch den Projektinhaber.**
  - Die Vorschau ist eine statische Beispielkomponente mit einem Seitenausschnitt (Kopf mit Logo-Platzhalter, Navigation, Überschrift, Fließtext, Akzent, Schaltfläche). Sie wird aus `CssVariablen::ausgeben()` erzeugt, also aus denselben Listen wie der Schreibweg (`web/kern/gestaltung/vorschau.php`, Funktion `vc_designvorschau_html()`).
  - Die Vorschau erscheint auf `web/admin/designwerte.php` mit den eingegebenen Werten, vor dem Speichern. Sie ist nur Darstellung: kein Speichern, kein SQL, keine Datenbankverbindung, keine Bilder, keine externen Schriften oder Quellen.
  - Bei ungültigen Eingaben gibt es keine Vorschau, sondern einen Hinweis. Die Fehlermeldungen der Prüfung bleiben maßgeblich.
  - Keine Kontrastwarnung (M3-04). Schreibweg, Rechte und Datenbank bleiben unverändert (M3-02); keine Migration, keine Rechte-Vergabe.
  - Auswahlfelder, Radien und Farbliste: Entscheidungen E-14 und E-15 in `docs/ENTSCHEIDUNGEN.md`. Umfang und Platzierung der Vorschau: E-16.
  - Umsetzungsdetail gemäß Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.
- **Entschieden (25.12.2026), Ausnahme Branch-Basis, Stapel M3:** Die Umsetzungs-PRs M3-03 und M3-04 setzen auf dem jeweils vorherigen Branch auf, nicht auf `staging` (Abweichung von Abschnitt 8, Ablauf Punkt 2). Nach Merge von #125 wird die Basis von #126 auf `staging` gestellt, nach Merge von #126 die Basis von #127. Details: `docs/ENTSCHEIDUNGEN.md`, Abschnitt „Ausnahmen zum Ablauf“.
- **Offen zur Bestätigung (25.12.2026), Kontrastregel (M3-04, E-17):** Text auf Hintergrundfarbe und auf Hauptfarbe wird gegen WCAG 2.1 AA geprüft: 4,5:1 für Text, 3:1 für großen Text. Eine Unterschreitung ist eine nicht blockierende Warnung mit Wert und Mindestwert; Speichern bleibt möglich. Standardfarben ändern sich nicht. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-17. Status: offen zur Bestätigung.
- **Offen zur Bestätigung (25.12.2026), Logo-Zuordnung (E-18):** Die Logo-Zuordnung ist ein eigener Auftrag und nicht Teil von M3. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-18. Status: offen zur Bestätigung.
- **Entschieden (25.12.2026), Umfang der öffentlichen Wirkung M3-05 (E-21):** Auf den öffentlichen Seiten wirken in M3-05 vier Werte: Akzentfarbe (Designwert `primaer`, `--vc-farbe-primaer`), Textfarbe (`--vc-farbe-text`), Hintergrundfarbe (`--vc-farbe-hintergrund`) und Abstand (`--vc-abstand`). Schrift, Sekundärfarbe und Logo-Ausrichtung sind nicht Teil von M3-05. Die Schrift würde den Standard verändern und braucht eine eigene Entscheidung. Der Rest wird als eigene Aufgabe M3-06 „Schrift, Sekundärfarbe und Logo auf öffentlichen Seiten“ vorgeschlagen (nur Notiz, nicht in Asana angelegt). Begrenzung nach Empfehlung, Freigabe des Projektinhabers vom 25.12.2026. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-20 und E-21.
- Eintrag 25.12.2026, M3-06: Schrift (E-22), Logo-Ausrichtung (E-24) wirken auf den öffentlichen Seiten; Sekundärfarbe (E-23) wird ausgegeben, ohne sichtbare Wirkung. Akzentfarbe, Textfarbe, Hintergrund und Abstand wirken seit M3-05. Verweis auf docs/ENTSCHEIDUNGEN.md, E-22 bis E-24.
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber ausstehend (25.12.2026), E-25 (M4-02):** Jede Änderung einer Modul-Freischaltung wird mit Zeitpunkt, Benutzer, Modul sowie altem und neuem Wert in derselben Transaktion protokolliert; der Name der Protokolltabelle ist noch festzulegen in M4-02 (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-25).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber ausstehend (25.12.2026), E-26 (M4-02):** Die Tarif-Sperre gehört nicht zu M4-02, dort gibt es nur einen manuellen Sperr-Hinweis am Modul, die Tarif-Logik bleibt als Querverweis bei M6; die Rolle Redakteur entfällt, nur der Admin hat Zugriff, und nicht angemeldete Nutzer erhalten 403 (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-26).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber ausstehend (25.12.2026), E-27 (M4-03):** Jeder Schritt des Setup-Assistenten speichert über den Schreibweg seines Besitzers, ohne Abschluss-Flag und ohne Abbruch-Zustand; das Logo geht über den bestehenden Upload (PNG, JPG, WebP, kein SVG), die Vorschau über `web/kern/gestaltung/vorschau.php` (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-27).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber ausstehend (25.12.2026), E-28 (M4-05):** Auf den öffentlichen Seiten zeigen Mannschaften nur Mannschaftsname, Reihenfolge und Aktiv-Flag; Personen werden dort nicht ausgegeben, die Zuordnung Person zu Mannschaft (Abschnitt 4) bleibt intern, und gelesen wird nur über `web/kern/mannschaften.php` mit SELECT für `vc_web` nur auf `kern_mannschaften` (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-28).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber ausstehend (25.12.2026), E-29 (M4-01):** Der Restpunkt „Protokollanzeige für Seitentexte“ entfällt, weil das Dashboard die Seitentexte-Protokolle bereits anzeigt, sobald das SELECT-Recht für `vc_admin` vergeben ist (Betreiberschritt; Verweis: `docs/ENTSCHEIDUNGEN.md`, E-29).

- **Offen zur Bestätigung (27.12.2026), Änderung zu E-14 und E-17 (Asana M-4-09):** E-14 (keine Radien in M3) bleibt als Entscheidung erhalten und gilt für Templates in M4 nicht mehr pauschal: Radien sind je Template festgelegt. Begründung: Templates sind bewusst unterschiedlich (Template „Sport“ kantig). E-17 (Kontrastregel) wird ergänzt: Die Prüfpaare werden um Buttons (Text auf Button-Hintergrund) und Links (Link auf Hintergrund) erweitert. Die Warnung bleibt; keine Sperre. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-14, E-17, E-30.
- **Offen zur Bestätigung (27.12.2026), Designs: drei Templates (E-30, M4-09):** „Sport“ (modern, sportlich; Layout fest), „Vereinsseite“ (Kachel-Layout; Layout fest) und „Schlicht“ (ruhige Textseite, schmale Spalte, Serif-Überschriften; Layout fest). Ein Template ist festes Layout plus Design; die Grundfarben kommen aus den Einstellungen. Der Verein wählt das Template im Backend über das Feld `design`. Templates sind Code-Presets. Sie dürfen Layout-Bausteine variieren (Kartenform, Kopfstil, Mobilmenü). Rückfall ist „Schlicht“. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-30.
- **Offen zur Bestätigung (27.12.2026), Vorschau und Live-Seite (E-31):** Vorschau und Live-Seite nutzen pro Template dieselbe Quelle für CSS und HTML-Markup. Abweichungen sind nicht zulässig. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-31.
- **Offen zur Bestätigung (27.12.2026), Kontrastregel für Templates (E-32):** Die Kontrastregel (WCAG 2.1 AA, E-17) gilt für jedes Template, einschließlich Buttons und Links. Ein Verstoß erzeugt eine Warnung, keine Sperre. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-32.
- **Offen zur Bestätigung (27.12.2026), Schriftenliste (E-33):** Erlaubt sind nur Arial und Serif aus der festen Liste im Code. Der Standardwert ist Arial (E-22). Webfonts sind ausgeschlossen. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-33.
- **Offen zur Bestätigung (27.12.2026), Speicherform und Umschalten (E-34):** Gespeichert werden nur Abweichungen vom Template (Overrides). Umschalten ändert nur das Template; Abweichungen bleiben erhalten. Rückfall ist Schlicht. Layout-Varianten (Kartenform, Kopfstil, Mobilmenü) sind Teil des Templates. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-34.
- **Hinweis nach Abschnitt 8 (27.12.2026):** Eine Entscheidung gilt erst, wenn sie im Konzept steht. Das gilt für die Änderungen zu E-14 und E-17 sowie für E-30 bis E-34 nach dem Merge dieses Eintrags; auf `main` gelten sie mit dem nächsten Live-Promote. Bis zur Bestätigung durch den Projektinhaber bleiben sie offen.
