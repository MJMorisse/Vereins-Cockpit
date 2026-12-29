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

1. **Kern:** Homepage mit Vereinsdaten und Vorlagen (Templates); Designwerte (Vereinsfarben, Schriften, Logo, Abstand) siehe Abschnitt 9, Benutzerverwaltung, Einstellungen, Dashboard, Aktuelles, Galerie, Downloads, Grunddaten (Mannschaften, Trainingszeiten, Personenbasis)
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

Sponsoren sind erlaubt: Das Template "Klubhaus" darf ein Sponsorenfeld als festen Baustein enthalten. Das gilt nur für dieses Template; für andere Templates ist kein Sponsorenfeld Pflicht (Entscheidung des Projektinhabers, Verweis E-30 in `docs/ENTSCHEIDUNGEN.md`). Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat) (E-30). Sponsoren im Template Klubhaus: bestaetigt (Projektinhaber im Chat). Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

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

**Zuordnung Designwerte (Entscheidung vom 28.12.2026):** Vereinsfarben und die Hauptübersicht „Designwerte pflegen“ sind eine Aufgabe im Arbeitsmodul M3. Die Nummer wird bei der Anlage in Asana vergeben; die Anlage erfolgt nach Bestätigung des Projektinhabers.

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
| Designwerte (Farben, Schriften, Abstände) | Kern | Gestaltungsebene, Adminbereich |
| Design-Feld `design` und Overrides (Abweichungen von den Grundfarben) | Kern | Schreibweg: Kern-Schnittstelle `web/kern/gestaltung/`. Die Admin-Seite `web/admin/designwerte.php` ist nur die Oberfläche. Besitzer: Kern. |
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
3. **Auswirkungsanzeige vor dem Speichern:** Der Benutzer sieht, an welchen Stellen eine Änderung erscheint. Beim Wechsel des Templates zeigt die Admin-Seite vorher an, welche öffentlichen Seiten sich ändern (Layout und Design), und verlangt eine Bestätigung. Grundfarben-Regel (Variante a, E-34, bestaetigt, Projektinhaber im Chat): Overrides und Vereinswerte bleiben erhalten; Felder ohne Override folgen dem neuen Template.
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

**Umschalten des Templates (E-34, Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)):** Beim Wechsel des Templates zeigt die Admin-Seite vorher an, welche öffentlichen Seiten sich ändern, und verlangt eine Bestätigung. Grundfarben-Regel (Variante a, E-34, bestaetigt, Projektinhaber im Chat): Overrides und Vereinswerte bleiben erhalten; Felder ohne Override folgen dem neuen Template. Der Wechsel wird im Änderungsprotokoll (Punkt 4) festgehalten. Der Stand-Schutz (Punkt 5) gilt wie bisher.

## 6. Frontend-Steuerung (Technik: PHP-Templates)

1. **Designwerte pro Verein (siehe Abschnitt 9, Entscheidung vom 28.12.2026):** Farben, Schriften, Logo, Abstände. Werden als Werte in der Datenbank gespeichert und als CSS-Variablen ausgegeben. Eingabe im Adminbereich mit Vorschau. Vereinsfarben: bis zu drei Farben, im Adminbereich unter Design ausgewählt. Primär-, Sekundär- und Akzentfarbe werden aus den Vereinsfarben abgeleitet; Text und Hintergrund haben feste Standardwerte (E-37); die Kontrastprüfung aus M3-04 gilt für die abgeleiteten Kombinationen. Die Akzentfarbe bleibt als Detailwert erhalten; ihr Standardwert wird aus den Vereinsfarben abgeleitet (Entscheidung vom 28.12.2026, E-36). Ableitung (E-37): Vereinsfarbe 1 ist Primärfarbe, Vereinsfarbe 2 Sekundärfarbe, Vereinsfarbe 3 der Standard der Akzentfarbe; Text und Hintergrund sind Designwerte mit festem Standardwert; Abweichungen nur als Override im Detailbereich (E-34). Standardwerte: Hintergrund #FFFFFF, Text #1A1A1A (E-37). Fehlt Vereinsfarbe 2 oder 3, übernimmt die fehlende Rolle die Vereinsfarbe 1 (Empfehlung des Koordinators, Festlegung für die Umsetzung). Ist Vereinsfarbe 1 nicht gesetzt, gilt für Primär-, Sekundär- und Akzentfarbe der vollständige Startwert der Vorlage (Sport, Klubhaus, Schlicht; E-38). Ohne Vorlage gelten die heutigen Standardwerte aus dem Code. Text-Startwerte je Vorlage: Sport und Klubhaus #000000, Schlicht #1A1A1A (E-38); Hintergrund bleibt #FFFFFF (E-37). Auswahl über einen Farbwähler mit Hex-Prüfung (E-15). **Wirksamkeit auf den öffentlichen Seiten (Entscheidung vom 25.12.2026, E-20):** Die öffentlichen Seiten lesen die gespeicherten Designwerte bei jedem Aufruf über die Lese-Verbindung `vc_web` (nur SELECT auf `vc_design_werte`) und geben sie als `<style id="vc-designwerte">` mit `--vc-*`-Variablen aus. Ein Speichern im Adminbereich wirkt auf den öffentlichen Seiten beim nächsten Aufruf, ohne Cache und ohne Veröffentlichungsschritt. Ist der Stand nicht lesbar, gelten die Standardwerte; die Seite fällt nicht aus. Rückfall ist die heutige Darstellung, wenn kein design gesetzt oder ungültig ist (leer oder ungültig = heutige Darstellung; bestaetigt, Projektinhaber im Chat; Änderung laut Freigabe des Projektinhabers vom 27.12.2026, Punkt 1 „Rückfall und Schrift“, Variante c); Verweis E-30 und E-34 in `docs/ENTSCHEIDUNGEN.md`; Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026. „Schlicht“ ist ein wählbares Template mit Serif-Überschriften, kein Rückfall. `web/basis/style.css` ist die gemeinsame Grundlage aller Templates (globale Stile); ihre festen Werte entsprechen den Standardwerten. In dieser Stufe wirken auf den öffentlichen Seiten Primärfarbe, Textfarbe, Hintergrundfarbe und Abstand; Schriften und Logo-Ausrichtung wirken seit M3-06 (E-22, E-24). Sekundärfarbe wird ausgegeben (E-23). Zuordnung der Farben in den Templates (Entscheidung des Projektinhabers, 27.12.2026): Rahmen und Trennlinien: Sekundärfarbe, Akzente: Akzentfarbe. **Hinweis (E-30, E-34 in `docs/ENTSCHEIDUNGEN.md`, Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)):** Neben den Designwerten werden Abweichungen vom Template (Overrides) und ein Template-Feld (`design`) gespeichert. Gespeichert werden nur Abweichungen vom Template.
2. **Bausteine:** Feste PHP-Vorlagen (z. B. Termine, Mannschaften, News, Umfragen). Der Verein wählt Reihenfolge und Sichtbarkeit, nicht den Code. Ein Design-Template darf die Layout-Bausteine variieren (Kartenform, Kopfstil, Mobilmenü). Das Layout ist je Template fest und nicht pro Verein frei konfigurierbar (E-30). Die Template-Layouts dürfen das HTML-Markup verändern (z. B. Kopfstil, Mobilmenü), nicht nur das CSS (Verweis E-30 in `docs/ENTSCHEIDUNGEN.md`). Vorschau und Live-Seite nutzen pro Template dieselbe Quelle für CSS und HTML-Markup. Ausnahme (Zusatz, bestaetigt, Projektinhaber im Chat): Platzhalterinhalte erscheinen nur in der Vorschau, nicht auf der Live-Seite. Das Login-Feld im Fußbereich erscheint ebenfalls nur in der Vorschau, bis es eine Anmeldung gibt. Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026. Begrenzung: Die Live-Seite zeigt nur Kopf, Menü, Fuß und Seiteninhalt. Inhaltsblöcke (Teaser, Kachelreihe, Nachrichten, Zahlenband, Spielliste, Sponsoren, Aufrufbereich) erscheinen nur in der Vorschau. Die Ausnahme ist akzeptiert (Festlegung für die letzte Textrunde). Der Code der Bausteine bleibt fest; die Inhalte bleiben beim jeweiligen Besitzer (Abschnitt 4). Begründung: Templates sind fertige Code-Presets mit eigenem Layout (Entscheidung E-30 in `docs/ENTSCHEIDUNGEN.md`, Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)).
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
- **Entschieden (15.12.2026):** Adminbereich: Designwerte (Farben, Schriften, Abstände) kommen in Phase 2, nicht in Phase 1. *Überholt durch den Eintrag vom 28.12.2026 (Abschnitt 9, Designwerte vor M5).*
- **Entschieden:** Designwerte sind Phase 2. Der Gestaltungs-Code auf `staging` (`core/Gestaltung/`) wird nicht weiterentwickelt und ist in Phase 1 nicht in Benutzung, bis Phase 2 beginnt. Die Schema-Datei kommt bei Wiederaufnahme nach `db/migrations/`. Der Eigentümer der Designwerte (Abschnitt 4) wird bei Phase 2 festgelegt, sofern nicht schon erledigt. *Überholt durch den Eintrag vom 28.12.2026 (Abschnitt 9, Designwerte vor M5).*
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
- **Klarstellung (20.12.2026):** „Phase“ hat im Dokument zwei Bedeutungen. In Abschnitt 3, 4, 6 und 9 (Gestaltungsebene) meint „Phase 1“ und „Phase 2“ die Produktstufe der Gestaltung; das bleibt so. Für den Plan gibt es keine Phasen mehr. Ist die Planeinteilung gemeint, heißt sie „Arbeitsmodul“. *Überholt durch den Eintrag vom 28.12.2026 (Abschnitt 9, Designwerte vor M5).*
- **Entschieden (20.12.2026), Ablageort der Designwerte (M3-01):** Variante A. Ergänzt den Eintrag „Designwerte sind Phase 2“: Der Ablageort ist entschieden, die Entwicklung der Designwerte bleibt Phase 2. Der Gestaltungs-Code wandert von `core/Gestaltung/` nach `web/kern/gestaltung/`. Begründung: Beide Deploy-Workflows lösen bei Änderungen unter `web/` aus (Abschnitt 8), `core/` dagegen nicht; der Code kommt damit in den Bereich, den die Deployments umfassen, ohne dass `deploy.yml` oder `deploy-staging.yml` geändert werden müssen. Ausgeliefert heißt nicht aufrufbar: Nach Abschnitt 5.8 ist Code des Kerns über den Webserver nicht direkt aufrufbar. Eine eigene Nginx-Regel für `web/kern/` ist dort noch nicht benannt; sie bleibt beim Betreiber. Variante B (Ausliefern von `core/`) entfällt. Folge: Der Umzug ist Teil von M3-01; erst danach starten M3-02 bis M3-04 und M4-03. Eigentümer der Designwerte bleibt der Kern (Abschnitt 4); damit ist der im Eintrag „Designwerte sind Phase 2“ offen gelassene Punkt geklärt. *Überholt durch den Eintrag vom 28.12.2026 (Abschnitt 9, Designwerte vor M5).*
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
  - Die Vorschau ist eine statische Beispielkomponente mit einem Seitenausschnitt (Kopf mit Logo-Platzhalter, Navigation, Überschrift, Fließtext, Akzent, Schaltfläche). Sie wird aus `CssVariablen::ausgeben()` erzeugt, also aus denselben Listen wie der Schreibweg (`web/kern/gestaltung/vorschau.php`, Funktion `vc_designvorschau_html()`). **Ersetzt durch E-16 und E-31 (27.12.2026):** Der Satz zu `CssVariablen::ausgeben()` oben gilt nicht mehr. Pro Template nutzen Vorschau und Live-Seite dieselbe Quelle für CSS und HTML-Markup (E-31).
  - Die Vorschau erscheint auf `web/admin/designwerte.php` mit den eingegebenen Werten, vor dem Speichern. Sie ist nur Darstellung: kein Speichern, keine Bilder, keine externen Schriften oder Quellen. Die Datenquelle regelt E-40 (Vorschau und Live-Seite nutzen dieselbe Datenquelle; die Vorschau darf aus der Datenbank lesen).
  - Bei ungültigen Eingaben gibt es keine Vorschau, sondern einen Hinweis. Die Fehlermeldungen der Prüfung bleiben maßgeblich.
  - Keine Kontrastwarnung (M3-04). Schreibweg, Rechte und Datenbank bleiben unverändert (M3-02); keine Migration, keine Rechte-Vergabe.
  - Auswahlfelder, Radien und Farbliste: Entscheidungen E-14 und E-15 in `docs/ENTSCHEIDUNGEN.md`. Umfang und Platzierung der Vorschau: E-16.
  - Umsetzungsdetail gemäß Regel vom 23.12.2026, widerrufbar durch den Projektinhaber.
- **Entschieden (25.12.2026), Ausnahme Branch-Basis, Stapel M3:** Die Umsetzungs-PRs M3-03 und M3-04 setzen auf dem jeweils vorherigen Branch auf, nicht auf `staging` (Abweichung von Abschnitt 8, Ablauf Punkt 2). Nach Merge von #125 wird die Basis von #126 auf `staging` gestellt, nach Merge von #126 die Basis von #127. Details: `docs/ENTSCHEIDUNGEN.md`, Abschnitt „Ausnahmen zum Ablauf“.
- **Kontrastregel (M3-04, E-17, 25.12.2026):** Text auf Hintergrundfarbe und auf Hauptfarbe wird gegen WCAG 2.1 AA geprüft: 4,5:1 für Text, 3:1 für großen Text. Eine Unterschreitung ist eine nicht blockierende Warnung mit Wert und Mindestwert; Speichern bleibt möglich. Standardfarben ändern sich nicht. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-17. Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026 (siehe `docs/ENTSCHEIDUNGEN.md`, E-17). Die Regel pro Template in E-17 ist davon ausgenommen und offen zur Bestätigung; aus ihr wird hier nichts abgeleitet.
- **Entschieden (25.12.2026), Logo-Zuordnung (E-18):** Die Logo-Zuordnung ist ein eigener Auftrag und nicht Teil von M3. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-18. Status: entschieden (Empfehlung), 25.12.2026: eigener Auftrag außerhalb M3.
- **Entschieden (25.12.2026), Umfang der öffentlichen Wirkung M3-05 (E-21):** Auf den öffentlichen Seiten wirken in M3-05 vier Werte: Hauptfarbe (Designwert `primaer`, `--vc-farbe-primaer`), Textfarbe (`--vc-farbe-text`), Hintergrundfarbe (`--vc-farbe-hintergrund`) und Abstand (`--vc-abstand`). Schrift, Sekundärfarbe und Logo-Ausrichtung sind nicht Teil von M3-05. Die Schrift würde den Standard verändern und braucht eine eigene Entscheidung. Der Rest wird als eigene Aufgabe M3-06 „Schrift, Sekundärfarbe und Logo auf öffentlichen Seiten“ vorgeschlagen (nur Notiz, nicht in Asana angelegt). Begrenzung nach Empfehlung, Freigabe des Projektinhabers vom 25.12.2026. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-20 und E-21.
- Eintrag 25.12.2026, M3-06: Schrift (E-22), Logo-Ausrichtung (E-24) wirken auf den öffentlichen Seiten; Sekundärfarbe (E-23) wird ausgegeben und wirkt auf Rahmen und Trennlinien; Akzente nutzen die Akzentfarbe. Hauptfarbe, Textfarbe, Hintergrund und Abstand wirken seit M3-05. Verweis auf docs/ENTSCHEIDUNGEN.md, E-22 bis E-24.
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber 25.12.2026 (alle Empfehlungen angenommen), E-25 (M4-02):** Jede Änderung einer Modul-Freischaltung wird mit Zeitpunkt, Benutzer, Modul sowie altem und neuem Wert in derselben Transaktion protokolliert; der Name der Protokolltabelle ist noch `kern_module_protokoll` in M4-02 (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-25).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber 25.12.2026 (alle Empfehlungen angenommen), E-26 (M4-02):** Die Tarif-Sperre gehört nicht zu M4-02, dort gibt es nur einen manuellen Sperr-Hinweis am Modul, die Tarif-Logik bleibt als Querverweis bei M6; die Rolle Redakteur entfällt, nur der Admin hat Zugriff, und nicht angemeldete Nutzer erhalten 403 (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-26).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber 25.12.2026 (alle Empfehlungen angenommen), E-27 (M4-03):** Jeder Schritt des Setup-Assistenten speichert über den Schreibweg seines Besitzers, ohne Abschluss-Flag und ohne Abbruch-Zustand; das Logo geht über den bestehenden Upload (PNG, JPG, WebP, kein SVG), die Vorschau über `web/kern/gestaltung/vorschau.php` (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-27).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber 25.12.2026 (alle Empfehlungen angenommen), E-28 (M4-05):** Auf den öffentlichen Seiten zeigen Mannschaften nur Mannschaftsname, Reihenfolge und Aktiv-Flag; Personen werden dort nicht ausgegeben, die Zuordnung Person zu Mannschaft (Abschnitt 4) bleibt intern, und gelesen wird nur über `web/kern/mannschaften.php` mit SELECT für `vc_web` nur auf `kern_mannschaften` (Verweis: `docs/ENTSCHEIDUNGEN.md`, E-28).
- **Koordinator-Entscheidung nach Empfehlung, Freigabe Projektinhaber 25.12.2026 (alle Empfehlungen angenommen), E-29 (M4-01):** Der Restpunkt „Protokollanzeige für Seitentexte“ entfällt, weil das Dashboard die Seitentexte-Protokolle bereits anzeigt, sobald das SELECT-Recht für `vc_admin` vergeben ist (Betreiberschritt; Verweis: `docs/ENTSCHEIDUNGEN.md`, E-29).

- **Änderung zu E-14 und E-17 (27.12.2026, Asana M4-09), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026, ausgenommen die Regel pro Template (offen zur Bestätigung):** E-14 (keine Radien in M3) bleibt als Entscheidung erhalten und gilt für Templates in M4 nicht mehr pauschal: Radien sind je Template festgelegt. Begründung: Templates sind bewusst unterschiedlich (Template „Sport“ kantig). E-17 (Kontrastregel) wird ergänzt: Die Prüfpaare werden um Buttons (Text auf Button-Hintergrund) und Links (Link auf Hintergrund) erweitert. Die Warnung bleibt; keine Sperre. Regel: Die Kontrastprüfung gilt pro Template für die tatsächlich gerenderten Paare (ausformuliert in docs/ENTSCHEIDUNGEN.md, E-17; offen zur Bestätigung). Für das Template Schlicht entfällt die Prüfung Text auf Hauptfarbe, weil dieses Paar dort nicht ausgegeben wird; bei leer oder ungültig (heutige Darstellung) bleibt sie bestehen. Status dieser Aussage: offen zur Bestätigung durch den Projektinhaber (Regel pro Template, E-17). Verweis: `docs/ENTSCHEIDUNGEN.md`, E-14, E-17, E-30.
- **Designs: drei Templates (27.12.2026, E-30, M4-09), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026:** „Sport“ (modern, sportlich; Layout fest), „Klubhaus“ (Kachel-Layout; Layout fest) und „Schlicht“ (ruhige Textseite, schmale Spalte, Serif-Überschriften; Layout fest). Ein Template ist festes Layout plus Design; die Grundfarben kommen aus den Einstellungen. Der Verein wählt das Template im Backend über das Feld `design`. Templates sind Code-Presets. Sie dürfen Layout-Bausteine variieren (Kartenform, Kopfstil, Mobilmenü). Rückfall ist die heutige Darstellung, wenn kein design gesetzt oder ungültig ist (bestaetigt, Projektinhaber im Chat); „Schlicht“ ist ein wählbares Template, kein Rückfall (Änderung laut Freigabe des Projektinhabers vom 27.12.2026, Punkt 1 „Rückfall und Schrift“, Variante c). Verweis: `docs/ENTSCHEIDUNGEN.md`, E-30.
- **Vorschau und Live-Seite (27.12.2026, E-31), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); die Ausnahme für Platzhalterinhalte und Login-Feld ist bestaetigt (Projektinhaber im Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026:** Vorschau und Live-Seite nutzen pro Template dieselbe Quelle für CSS und HTML-Markup. Abweichungen sind nicht zulässig, mit einer Ausnahme: Platzhalterinhalte (Muster-Daten wie „Muster SV e. V.“, Beispiel-Spiele, Sponsor 1 bis 3) erscheinen nur in der Vorschau, nicht auf der Live-Seite. Das Login-Feld im Fußbereich erscheint ebenfalls nur in der Vorschau, bis es eine Anmeldung gibt. Begrenzung: Die Live-Seite zeigt nur Kopf, Menü, Fuß und Seiteninhalt; Inhaltsblöcke (Teaser, Kachelreihe, Nachrichten, Zahlenband, Spielliste, Sponsoren, Aufrufbereich) erscheinen nur in der Vorschau. Ziel für später (kein Stand): Vorschau und Live rendern den Inhaltsbereich aus einer gemeinsamen Funktion. Die Ausnahme ist akzeptiert (Festlegung für die letzte Textrunde). Begründung der Ausnahme: Die Vorschau zeigt mit Beispielen, wie die Seite mit Inhalten aussieht. Die Live-Seite zeigt Besuchern des Vereins keine Muster-Daten. Quelle des Wortlauts: dieser Eintrag. Der Status der Ausnahme ist bestaetigt (Projektinhaber im Chat).
- **Kontrastregel für Templates (27.12.2026, E-32), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026:** Die Kontrastregel (WCAG 2.1 AA, E-17) gilt für jedes Template, einschließlich Buttons und Links. Ein Verstoß erzeugt eine Warnung, keine Sperre. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-32.
- **Schriftenliste (27.12.2026, E-33), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026:** Erlaubt sind nur Arial und Serif aus der festen Liste im Code. Der Standardwert ist Arial (E-22). Webfonts sind ausgeschlossen. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-33.
- **Speicherform und Umschalten (27.12.2026, E-34), Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026:** Gespeichert werden nur Abweichungen vom Template (Overrides). Umschalten ändert nur das Template; Abweichungen bleiben erhalten. Grundfarben-Regel (Variante a, bestaetigt, Projektinhaber im Chat): Overrides und Vereinswerte bleiben erhalten; Felder ohne Override folgen dem neuen Template. Rückfall ist die heutige Darstellung, wenn kein design gesetzt oder ungültig ist (leer oder ungültig = heutige Darstellung; bestaetigt, Projektinhaber im Chat; Änderung laut Freigabe des Projektinhabers vom 27.12.2026, Punkt 1 „Rückfall und Schrift“, Variante c). Layout-Varianten (Kartenform, Kopfstil, Mobilmenü) sind Teil des Templates. Verweis: `docs/ENTSCHEIDUNGEN.md`, E-34.
- **Hinweis nach Abschnitt 8 (27.12.2026):** Eine Entscheidung gilt erst, wenn sie im Konzept steht. Die Änderungen zu E-14 und E-17 sowie E-30 bis E-34 sind bestaetigt durch Projektinhaber, 27.12.2026 (Chat), ausgenommen die Regel pro Template in E-17 (offen zur Bestätigung); auf `main` gelten sie mit dem nächsten Live-Promote. Die Ausnahme in E-31 (Platzhalterinhalte und Login-Feld nur in der Vorschau) ist bestaetigt (Projektinhaber im Chat).

- **Entschieden (28.12.2026), Designvorgaben und Meilenstein M4 (Freigabe durch den Projektinhaber im Chat: „konzept ist freigegeben“):**
  - Designwerte werden vor Beginn von M5 umgesetzt. Die Festlegung „Designwerte sind Phase 2“ wird für alle Designwerte aufgehoben (Umfang: Farben, Schriften, Logo, Abstand).
  - Die Hauptübersicht „Designwerte pflegen“ im Adminbereich zeigt nur drei Bereiche: **Template**, **Vereinsfarben**, **Schriften, Logo und Abstand**.
  - **Vereinsfarben:** bis zu drei Farben werden ausgewählt und eingetragen. Die öffentlichen Seiten werden farblich aus ihnen gestaltet.
  - **Weitere Designwerte** (z. B. Akzentfarben) sind nur im Detailbereich einstellbar und änderbar.
  - **Meilenstein M4 (Basis-Modul):** Er ist erst erreicht, wenn die Plattform verkaufsfähig ist: Aussehen (Vorlagen, Navigation, Schriften, Footer fehlerfrei auf Desktop und Mobil) und Technik (Tests, Rechte, Sicherung). Die Prüfung erfolgt mit Screenshots, nicht nur durch Tests.
  - **Name des Templates „Vereinsseite“:** ab 28.12.2026 „Klubhaus“. Die Templates heißen damit „Sport“, „Klubhaus“ und „Schlicht“. Der Name ist ein Vorschlag des Koordinators, den der Projektinhaber mit der Freigabe übernommen hat.
- **Entschieden (28.12.2026), E-37 und E-38 (Ableitung der Seitenfarben, Startwerte der Vorlagen, Protokollregel):** Quelle: docs/ENTSCHEIDUNGEN.md, E-37 und E-38. Verweis aus Abschnitt 6, Punkt 1.
- **Entschieden (29.12.2026), Primärfarbe und Vereinsfarbe 1 (E-39):** Ist Vereinsfarbe 1 gesetzt, gilt sie für die Primärfarbe. Ein Primär-Override wird ignoriert und bleibt in der DB erhalten. Ist Vereinsfarbe 1 nicht gesetzt, gilt Override, sonst Vorlagen-Startwert. Quelle: docs/ENTSCHEIDUNGEN.md, E-39; Entscheidung des Projektinhabers (Variante 2).
  - **E-36:** Die Akzentfarbe bleibt ein eigener Detailwert mit abgeleitetem Standard aus Vereinsfarbe 3. Sie ist nur im Detailbereich änderbar; Abweichungen werden als Override gespeichert (E-34). Quelle: docs/ENTSCHEIDUNGEN.md, E-36; Entscheidung des Projektinhabers im Chat, 28.12.2026.
  - **E-37:** Vereinsfarbe 1 ist die Primärfarbe, Vereinsfarbe 2 die Sekundärfarbe, Vereinsfarbe 3 der Standardwert der Akzentfarbe (E-36). Text und Hintergrund sind Designwerte mit festem Standardwert: Hintergrund #FFFFFF, Text #1A1A1A. Abweichende Werte sind nur im Detailbereich als Override möglich (E-34). Fehlt Vereinsfarbe 2 oder 3, übernimmt die fehlende Rolle die Vereinsfarbe 1. Ist Vereinsfarbe 1 leer, gilt der vollständige Startwert der Vorlage.
  - **E-38, Startwert bei leerer Vereinsfarbe 1:** Sport, Klubhaus und Schlicht übernehmen den vollständigen Startwert ihrer Vorlage. Ohne Vorlage (kein design gesetzt) gelten die Code-Standardwerte.
  - **E-38, Text:** Sport und Klubhaus #000000 (Kontrast 4,59:1 zu #1576d6). Schlicht #1A1A1A (Fließtext auf Weiß lesbar). Kontrastwarnung für Überschriften auf #1f4e79 (2,01:1) ist bekannt und akzeptiert. Der Text ist Startwert der Vorlage und nicht Teil der Ableitung nach E-37. Die Schlicht-Angabe ist eine Entscheidung des Projektinhabers (Korrektur) und wird in PR #142 umgesetzt.
  - **E-38, Protokollregel:** Gespeicherte Werte farbe_primaer und farbe_sekundaer werden beim Speichern mit Änderung nach vereinsfarbe_1 bzw. vereinsfarbe_2 übernommen, wenn diese leer sind. Je Übernahme entsteht eine Protokollzeile auf dem Zielfeld (alter Wert leer, neuer Wert). Die alte Spalte wird geleert; das wird nicht zusätzlich protokolliert. Eine leere Vereinsfarbe gilt als nicht gesetzt, nicht als #000000. Die Übernahme läuft beim Speichern mit Änderung, nicht beim Lesen und nicht bei einem reinen Templatewechsel.

### Übernahme der Entscheidungen aus docs/ENTSCHEIDUNGEN.md (Stand 29.12.2026)

Wortlaut der Einträge E-01 bis E-40 aus `docs/ENTSCHEIDUNGEN.md` (Stand 29.12.2026), unverändert übernommen. Nicht übernommen: E-17 (offen zur Bestätigung). Ältere Absätze oben in Abschnitt 9 bleiben unverändert; Doppelungen und abweichende Status-Angaben stehen in der Beschreibung des Pull Requests.

### E-01 Kontaktregel für Personen
- Datum: 25.12.2026 (bestätigt die Regel vom 21.12.2026)
- Frage: Welche Kontaktangaben sind für eine Person Pflicht?
- Entscheidung: Vorname und Nachname sind Pflicht. Dazu mindestens E-Mail oder Telefon.
- Begründung: Bestätigung der Regel vom 21.12.2026 (Konzept Abschnitt 9, Personenbasis).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (1); PR #123.
- Status: entschieden durch Projektinhaber, 25.12.2026

### E-02 Doppelte Namen
- Datum: 25.12.2026 (bestätigt die Regel vom 21.12.2026)
- Frage: Gilt eine Person mit gleichem Namen als Dublette?
- Entscheidung: Gleicher Vor- und Nachname, ohne Beachtung von Groß- und Kleinschreibung, gilt als dieselbe Person. Dass zwei verschiedene Personen mit gleichem Namen nicht angelegt werden können, wird bewusst akzeptiert.
- Begründung: Bewusst akzeptierte Grenze laut Entscheidung vom 21.12.2026.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (2); PR #123.
- Status: entschieden durch Projektinhaber, 25.12.2026

### E-03 Status "ausgetreten" und Austrittsdatum (Variante C)
- Datum: 25.12.2026
- Frage: Wie werden Austrittsdatum und Status zueinander behandelt?
- Entscheidung: Der Status "ausgetreten" verlangt ein Austrittsdatum. Ausgetretene Personen werden in Auswahllisten anderer Module nicht mehr angeboten; der Datensatz bleibt erhalten. Das Austrittsdatum bleibt erhalten, auch wenn der Status später auf einen anderen Wert gesetzt wird.
- Zurückgenommen: Die Koordinator-Regel vom 23.12.2026 (Leeren des Austrittsdatums bei anderem Status) ist zurückgenommen. Der Eintrag im Konzept ist als zurückgenommen markiert, nicht gelöscht.
- Begründung: Variante C laut Eintrag vom 25.12.2026, Punkt (3).
- Umsetzungsstand: In PR #123 umgesetzt (web/kern/personen.php, web/admin/personen.php, tests/personen_austritt_test.php). Keine Migration nötig. Die Tests sind laut PR #123 noch nicht ausgeführt.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (3); PR #123.
- Status: entschieden durch Projektinhaber, 25.12.2026

### E-04 Akzeptanzkriterien M2-03
- Datum: 25.12.2026
- Frage: Sind die Akzeptanzkriterien für M2-03 (Personenbasis, Mannschaften, Trainingszeiten) bestätigt?
- Entscheidung: Bestätigt. Grundlage ist der Vorschlag in der Asana-Aufgabe M2-03 vom 20.12.2026.
- Begründung: Eintrag vom 25.12.2026, Punkt (4).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (4); PR #123.
- Status: entschieden durch Projektinhaber, 25.12.2026

### E-05 Stand-Prüfung bei gleichzeitigem Ändern (Konzept 5.5)
- Datum: 17.12.2026
- Frage: Woran wird erkannt, dass ein Datensatz inzwischen geändert wurde?
- Entscheidung: "Stand" ist der Vergleich der Werte, die der Benutzer beim Öffnen gesehen hat, nicht ein Zeitstempel. Der Vergleich erfolgt je Feld. Gespeichert wird nur, wenn sich mindestens ein Feld geändert hat; jedes geänderte Feld wird gegen den gesehenen Wert geprüft. Die Grenze A, B, A durch einen Dritten wird vom Änderungsprotokoll (Konzept 5.4) aufgedeckt.
- Begründung: Kein Migrationsbedarf; für den Anwendungsfall ausreichend. Eine Versionsspalte bleibt möglich.
- Quelle: Konzept Abschnitt 5, Punkt 5, und Abschnitt 9, Eintrag vom 17.12.2026.
- Status: entschieden (Empfehlung), 25.12.2026: akzeptiert, Protokoll deckt A-B-A auf

### E-06 Formatregeln E-Mail und Telefon (Umsetzungsstand)
- Datum: 17.12.2026
- Frage: Welche Formatregeln gelten für die Kontaktfelder der Vereinsangaben?
- Entscheidung: Beide Werte werden vor der Prüfung getrimmt; ein Wert aus reinen Leerzeichen gilt als leer. E-Mail: gültige Adresse nach filter_var(..., FILTER_VALIDATE_EMAIL), höchstens 254 Zeichen. Telefon: nur Ziffern, Leerzeichen, +, /, - und Klammern; mindestens 6 Ziffern. Leer ist bei beiden erlaubt. Name ist Pflicht; mindestens eines von E-Mail und Telefon muss gefüllt sein.
- Umsetzungsstand: Laut Konzept folgt die Anpassung der Validierung im Formular als eigener Pull Request nach Merge des Eintrags. Ob sie umgesetzt ist, wurde für diese Datei nicht geprüft.
- Quelle: Konzept Abschnitt 9, Eintrag vom 17.12.2026, Kontaktdaten der Vereinsangaben.
- Status: entschieden (Empfehlung): als Umsetzungsstand bestätigt, Konzept wird ergänzt

### E-07 Zeichenregel
- Datum: nicht angegeben
- Frage: Welche Zeichenregel gilt?
- Entscheidung: Der Wortlaut aus dem Code wird übernommen (Umsetzungsstand, docs/PERSONEN.md Abschnitt 1): Die Werte werden vor der Prüfung am Rand getrimmt. Abgelehnt werden die Zeichen < und >, Steuerzeichen (Unicode-Kategorie Cc) und Text, der kein gültiges UTF-8 ist. Leere Werte sind davon nicht betroffen.
- Begründung: Empfehlung, am 25.12.2026 angenommen. Die Regel steht bisher im Umsetzungsstand, nicht im Konzept (PERSONEN.md, Abschnitt 1).
- Quelle: docs/PERSONEN.md, Abschnitt 1 (Zeichenregel), Stand PR #123.
- Status: entschieden (Empfehlung): Wortlaut aus dem Code übernommen (<, >, Steuerzeichen, ungültiges UTF-8)

### E-08 Migrationsnummer Designwerte
- Datum: 25.12.2026
- Frage: Welche Nummer bekommt die Migration für `vc_design_werte`?
- Entscheidung: `0016`. Die Asana-Notiz zu M3-02 nennt `0015`; diese Nummer ist durch `0015_admin_benutzer_rolle.sql` (M2-06) belegt.
- Begründung: Keine Doppelnummer im Migrationsordner.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-02).
- Status: entschieden (Empfehlung), 25.12.2026

### E-09 Name der Rechte-Datei Designwerte
- Datum: 25.12.2026
- Frage: Wie heißt die Rechte-Datei für M3-02?
- Entscheidung: `deploy/rechte/2026-12-25_gestaltung.sql`. Der Platzhalter in der Asana-Notiz (`JJJJ-MM-TT_designwerte.sql`) entfällt.
- Begründung: Festlegung durch den Projektinhaber im Auftrag vom 25.12.2026.
- Status: entschieden (Empfehlung), 25.12.2026

### E-10 Verein-ID der Designwerte
- Datum: 25.12.2026
- Frage: Welche Verein-ID wird für die Designwerte verwendet?
- Entscheidung: Fest `DW_VEREIN_ID = 1` in `web/kern/gestaltung/designwerte_schnittstelle.php`, bis es eine Mandantentabelle gibt.
- Begründung: Der Start ist ein Einzelmandant.
- Status: entschieden (Empfehlung), 25.12.2026

### E-11 Stand-Schutz beim Speichern der Designwerte
- Datum: 25.12.2026
- Frage: Wie wird bei gleichzeitigem Ändern verfahren (Konzept 5.5)? 
- Entscheidung: Jedes geänderte Feld wird gegen den Datenbankwert geprüft. Weicht eines ab, wird nichts geschrieben (alles oder nichts). Die Meldung lautet: Der Zustand wurde inzwischen geändert, bitte Seite neu laden. Die Rückkehr von A über B nach A wird vom Stand nicht erkannt; das Protokoll macht sie nachvollziehbar.
- Begründung: Konzept 5.5 verlangt die Prüfung des angezeigten Zustands; die Alles-oder-nichts-Regel verhindert Teilspeicherungen.
- Quelle: Konzept Abschnitt 5, Punkt 5 und Abschnitt 9, Eintrag vom 25.12.2026 (M3-02).
- Status: entschieden (Empfehlung), 25.12.2026

### E-12 Auswirkungsanzeige und Umfang M3-02
- Datum: 25.12.2026
- Frage: Was zeigt die Auswirkungsanzeige, und was gehört nicht zu M3-02?
- Entscheidung: Ein Text je betroffenem Bereich (Farben, Schriften, Logo-Ausrichtung, Abstände). Keine Vorschau (M3-03). Kontrastwarnungen werden von der Prüfung zurückgegeben, in M3-02 aber nicht angezeigt (M3-04).
- Begründung: Abgrenzung der Arbeitsmodule M3-02, M3-03 und M3-04.
- Status: entschieden (Empfehlung), 25.12.2026

### E-13 Altablage core/Gestaltung/schema.sql
- Datum: 25.12.2026
- Frage: Bleibt `core/Gestaltung/schema.sql` nach M3-02 liegen?
- Entscheidung: Ja, vorerst. Die Löschung ist eine eigene Entscheidung.
- Begründung: Die Migration 0016 übernimmt die Spalten; die Löschung ist nicht Teil des Auftrags.
- Status: entschieden (Empfehlung), 25.12.2026

### E-14 Radien für Designwerte
- Datum: 25.12.2026
- Frage: Sollen Radien (Eckenrundung) in M3-03 als Auswahlfeld kommen?
- Entscheidung: Nein, in M3-03 nicht umgesetzt. Empfehlung: Radien erst als eigene Entscheidung aufnehmen.
- Begründung: M3-02 legt keinen Radius-Schlüssel fest (Schlüssel: Farben, Schriften, Logo-Ausrichtung, Abstand). Ein Radius-Schlüssel würde die Liste in `DesignWerte.php`, die CSS-Ausgabe und die Beschreibung in Konzept Abschnitt 6 Punkt 1 ändern. Das geht über den Auftrag „wie in M3-02 festgelegt“ hinaus.
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); Konzept Abschnitt 9, Eintrag M3-02.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); ursprünglich entschieden (Empfehlung): keine Radien in M3
- Änderung (27.12.2026, Verweis E-30 und M4-09): Der Eintrag bleibt als Entscheidung erhalten. Zusatz: gilt für Templates in M4 nicht mehr pauschal, Radien sind je Template festgelegt. Begründung: Templates sind bewusst unterschiedlich (Template „Sport“ kantig).
- Status der Änderung: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

### E-15 Farben: Auswahl aus Liste oder Farbwähler
- Datum: 25.12.2026
- Frage: Sind Farben in M3-03 als Auswahl aus einer Liste zu wählen?
- Entscheidung: Nein. Die Farbfelder bleiben wie in M3-02: Farbwähler, der Wert wird als #RRGGBB geprüft. Kein Freitext, keine Farbnamen, keine CSS-Ausdrücke. Empfehlung: Eine Farbliste nur als eigene Entscheidung einführen.
- Begründung: Der Auftrag verlangt „wie in M3-02 festgelegt“. M3-02 kennt keine Farbliste. Eine Liste würde die Farbwahl einschränken; welche Farben erlaubt sind, ist eine fachliche Festlegung des Projektinhabers.
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); `web/admin/designwerte.php` und `DesignWerte::pruefe()` aus M3-02.
- Status: entschieden (Empfehlung): Farbwähler mit Hex-Prüfung

### E-16 Umfang und Platzierung der Vorschau
- Datum: 25.12.2026
- Frage: Was zeigt die Vorschau, wo steht sie, und was gehört nicht zu M3-03?
- Entscheidung: Statische Beispielkomponente `vc_designvorschau_html()` in `web/kern/gestaltung/vorschau.php`, erzeugt aus `CssVariablen::ausgeben()`. Sie erscheint auf `web/admin/designwerte.php` mit den eingegebenen Werten, vor dem Speichern. Bei ungültigen Eingaben gibt es einen Hinweis statt einer Vorschau. Kein Speichern, keine Datenbankverbindung, keine Kontrastwarnung (M3-04). Der Schreibweg aus M3-02 bleibt unverändert.
- Begründung: Die Vorschau kommt ohne Netz, ohne Bilder und ohne Datenbank aus. Stil und Listen stammen aus einer Quelle, damit Vorschau und gespeicherte Ausgabe nicht auseinanderlaufen. Die CSS-Variablen stehen wie in M3-02 auf `:root`; die Adminseite nutzt keine `--vc-`-Variablen.
- Hinweis: Die Prüfung auf `test.vereinscockpit.app` ist erst nach dem Deploy möglich (Konzept Abschnitt 8).
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); Konzept Abschnitt 6.1 und 6.5.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat); ursprünglich entschieden (Empfehlung)
- Änderung (Verweis E-31, 27.12.2026): Vorschau nutzt dieselbe Quelle wie die Live-Seite, pro Template CSS und Markup. Der bisherige Text (nur CssVariablen::ausgeben()) wird durch E-31 ersetzt. Status der Änderung: bestaetigt durch Projektinhaber, 27.12.2026 (Chat).
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

Hinweis zur Übernahme (Auflösung des Widerspruchs zu E-40): Der Satz „keine Datenbankverbindung“ in der Entscheidung E-16 gilt nicht mehr. Die Datenquelle der Vorschau regelt E-40. Im Übrigen bleibt E-16 gültig.

### E-18 Logo-Zuordnung zur Kontrastprüfung
- Datum: 25.12.2026
- Frage: Wird das Vereinslogo in die Kontrastprüfung einbezogen (Zuordnung zu Farbpaaren)?
- Entscheidung: Nicht Teil von M3-04. Die Logo-Zuordnung ist ein eigener Auftrag außerhalb M3.
- Begründung: Die Logo-Zuordnung ist im Auftrag M3-04 ausgeklammert (Auftrag des Projektinhabers vom 25.12.2026). Empfehlung: „eigener Auftrag, nicht in M3“.
- Status: entschieden (Empfehlung): eigener Auftrag außerhalb M3

### E-19 Leerzeichen am Rand bei der Dublettenprüfung
- Datum: 25.12.2026
- Frage: Wie werden Leerzeichen am Rand bei der Dublettenprüfung (Vor- und Nachname) behandelt?
- Entscheidung: Wie im Code: Die Werte werden vor dem Vergleich getrimmt.
- Begründung: Empfehlung, am 25.12.2026 angenommen. Der Code trimmt die Werte bereits. Die offene Frage aus docs/PERSONEN.md (Abschnitt 5, Punkt 12) ist damit entschieden. PERSONEN.md wird in diesem Schritt nicht geändert.
- Quelle: docs/PERSONEN.md, Abschnitt 1 (Dublettenmeldung) und Abschnitt 5, Punkt 12.
- Status: entschieden (Empfehlung), 25.12.2026

### E-20 Wirksamkeit der Designwerte auf den öffentlichen Seiten (M3-05)
- Datum: 25.12.2026
- Frage: Wann und wie wirken gespeicherte Designwerte auf den öffentlichen Seiten?
- Entscheidung: Die öffentlichen Seiten lesen die Designwerte bei jedem Aufruf über die Lese-Verbindung vc_web (nur SELECT auf vc_design_werte) und geben sie als CSS-Variablen aus. Die Werte wirken nach dem Speichern, ohne Cache. Bei Lesefehler gelten die Standardwerte; die Seite fällt nicht aus. Die festen Werte in web/basis/style.css entsprechen den Standardwerten.
- Begründung: Ausdrückliche Freigabe des Projektinhabers vom 25.12.2026 (Umsetzung M3-05, Asana 1221839688875162). Entschieden nach Empfehlung.
- Umsetzung: Pull Request nach staging (Branch umsetzung/m3-05-oeffentlich). Keine Migration.
- Rechte: vc_web benötigt SELECT auf vc_design_werte auf Live (vc_app) und Staging (vc_staging). Vergabe durch den Betreiber. Bis dahin gelten auf den öffentlichen Seiten die Standardwerte.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-21 Umfang der öffentlichen Wirkung M3-05: vier Werte, Rest als M3-06
- Datum: 25.12.2026
- Frage: Welche Designwerte wirken in M3-05 auf den öffentlichen Seiten, und was gehört zu einer eigenen Aufgabe?
- Entscheidung: Vier Werte wirken: Hauptfarbe (Designwert `primaer`, `--vc-farbe-primaer`), Textfarbe (`--vc-farbe-text`), Hintergrundfarbe (`--vc-farbe-hintergrund`) und Abstand (`--vc-abstand`). Schrift, Sekundärfarbe und Logo-Ausrichtung bleiben in M3-05 ohne Wirkung auf den öffentlichen Seiten. Der Rest wird als eigene Aufgabe M3-06 „Schrift, Sekundärfarbe und Logo auf öffentlichen Seiten“ vorgeschlagen (nur Notiz, nicht in Asana angelegt).
- Begründung: Die Schrift würde den Standard verändern (Standard `systemsans` ist ein anderer Stapel als der Arial-Stapel in `web/basis/style.css`) und braucht eine eigene Entscheidung.
- Verweis: E-20; Konzept Abschnitt 9, Eintrag vom 25.12.2026.
- Status: entschieden nach Empfehlung, 25.12.2026
- Änderung (28.12.2026, Projektinhaber im Chat): Die Seitenfarben (Primär-, Sekundär- und Akzentfarbe) werden aus den Vereinsfarben abgeleitet; Text und Hintergrund haben feste Standardwerte (E-37) (Konzept Abschnitt 6, Punkt 1). Abweichungen davon werden nur als Overrides gespeichert (E-34). Die Akzentfarbe bleibt als Detailwert mit abgeleitetem Standard (E-36). Status der Änderung: bestaetigt durch Projektinhaber, 28.12.2026 (Chat).

### E-22 Schrift auf öffentlichen Seiten (M3-06)
- Datum: 25.12.2026
- Frage: Welche Schrift gilt auf den öffentlichen Seiten, und welcher Standardwert gilt?
- Entscheidung: Entschieden nach Empfehlung, 25.12.2026. Standardwert ist der bisherige Stapel (Arial, Helvetica, sans-serif), damit das Aussehen unverändert bleibt. Designwerte dürfen nur Schriften aus der festen Liste wählen. Der Altwert `systemsans` fällt auf den Standard zurück (CssVariablen); er wird nicht mehr als eigener Stapel ausgegeben. Seit M3-06 ist `systemsans` nicht mehr wählbar (weder in `DesignWerte::SCHRIFTEN` noch in der Auswahl der Adminseite); gespeicherte Altwerte bleiben gültig und werden als Standard (Arial-Stapel) ausgegeben. Beim Lesen (dw_lesen) wird der Altwert systemsans auf arial abgebildet, damit Formular, Vorschau und Ausgabe uebereinstimmen (Korrektur PR #130). Der Stand-Vergleich beim Speichern (DesignSpeicher::vollstaendig) bildet den Datenbankwert ebenfalls auf arial ab, sonst meldet das Speichern einen falschen Konflikt.
- Begründung: Das Aussehen bleibt beim Standardwert unverändert; Abweichungen nur durch bewusste Auswahl aus der Liste.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-06); PR #130.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-23 Sekundärfarbe (M3-06)
- Datum: 25.12.2026
- Frage: Wie wirkt die Sekundärfarbe auf den öffentlichen Seiten?
- Entscheidung: Entschieden nach Empfehlung, 25.12.2026. Die Sekundärfarbe wird als CSS-Variable ausgegeben. Sie wirkt in den Templates (Sport, Klubhaus, Schlicht; bis 27.12.2026 unter dem Namen Vereinsseite, vgl. E-35) so: Rahmen und Trennlinien: Sekundärfarbe, Akzente: Akzentfarbe. Akzente sind Leisten, Hinweise und Akzentflächen.
- Begründung: Die Templates brauchen die Sekundärfarbe für Rahmen und Trennlinien; Akzente nutzen die Akzentfarbe. Die frühere Begründung (keine Regel verwendet die Variable) entfällt. Änderung vom 27.12.2026, Status des Eintrags unverändert.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-06); PR #130.
- Status: entschieden nach Empfehlung, 25.12.2026
- Vermerk: bestaetigt durch Projektinhaber, 27.12.2026 (Chat). Gilt für die Zuordnung: Rahmen und Trennlinien: Sekundärfarbe; Akzente: Akzentfarbe.

### E-24 Logo-Ausrichtung (M3-06)
- Datum: 25.12.2026
- Frage: Wie wirkt die Logo-Ausrichtung auf den öffentlichen Seiten, und welcher Standard gilt?
- Entscheidung: Entschieden nach Empfehlung, 25.12.2026. Die Logo-Ausrichtung wirkt auf den Kopfbereich (links, Mitte, rechts). Standard ist links wie bisher.
- Begründung: Der Standardwert entspricht dem bisherigen Aussehen.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-06); PR #130.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-25 Modul-Freischaltung: Änderungsprotokoll (M4-02)
- Datum: 25.12.2026
- Frage: Wird die Freischaltung je Modul protokolliert?
- Entscheidung: Ja. Das Änderungsprotokoll wird eingeführt. Jede Änderung einer Modul-Freischaltung hält Zeitpunkt, Admin (Benutzer), Modul sowie alten und neuen Wert fest, in derselben Transaktion wie die Änderung. Konzept Abschnitt 4 wird angepasst: Der Hinweis „kein Änderungsprotokoll“ für die Modul-Freischaltung entfällt.
- Tabelle: kern_module_protokoll (Migration 0017, db/migrations/0017_kern_module_protokoll.sql; Umsetzung in PR #133 (Branch umsetzung/m4-02-module, gemergt 27.12.2026)).
- Begründung: Abschnitt 5, Punkt 4 des Konzepts verlangt, dass nachvollziehbar ist, wer wann was geändert hat. Die Freischaltung wirkt auf Navigation und Adminbereich.
- Quelle: Konzept Abschnitt 4 (Zeile Freischaltung je Modul), Abschnitt 5, Punkt 4.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-26 Tarif-Sperre nicht in M4-02; Rolle Redakteur entfällt (M4-02)
- Datum: 25.12.2026
- Frage: Gehört die Tarif-Sperre zu M4-02, und wer hat Zugriff auf die Modulfreischaltung?
- Entscheidung: Die Tarif-Sperre gehört nicht zu M4-02. Stattdessen gibt es einen manuellen Sperr-Hinweis am Modul. Die Tarif-Logik bleibt bei M6 (Verkauf und Automatisierung) als Querverweis. Die Rolle Redakteur wird gestrichen; nur der Admin hat Zugriff. Nicht angemeldet: Weiterleitung auf die Anmeldung (bestehender Weg). Angemeldet ohne Recht: 403.
- Begründung: Die Tarif-Logik gehört zum Verkauf (M6). M4-02 braucht nur den manuellen Hinweis am Modul.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-27 Setup-Assistent: Speichern, Logo, Vorschau (M4-03)
- Datum: 25.12.2026
- Frage: Wie speichert der Setup-Assistent, und wie wirkt er auf die öffentliche Seite?
- Entscheidung: Jeder Schritt speichert über den Schreibweg seines Besitzers. Es gibt kein Abschluss-Flag und keinen Abbruch-Zustand. Die öffentliche Seite ändert sich nur durch gespeicherte Werte. Das Logo wird über den bestehenden Upload hochgeladen; erlaubte Formate nach Konzept Abschnitt 9 sind PNG, JPG und WebP, kein SVG. Die Vorschau erfolgt über die bestehende web/kern/gestaltung/vorschau.php (E-16), nicht über die Datenbank.
- Begründung: Ein Abschluss-Flag oder ein Abbruch-Zustand würde einen zweiten Zustand neben den Daten schaffen. Die Daten bleiben bei ihren Besitzern (Konzept Abschnitt 2, Punkt 1).
- Quelle: Konzept Abschnitt 9 (Logo-Upload, 15.12.2026); E-16.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-28 Mannschaften auf den öffentlichen Seiten (M4-05)
- Datum: 25.12.2026
- Frage: Welche Angaben zu Mannschaften sind öffentlich, und wie werden sie gelesen?
- Entscheidung: Öffentlich sind nur Mannschaftsname, Reihenfolge und Aktiv-Flag. Keine Personen und keine Kontaktdaten. Lesen nur über `web/kern/mannschaften.php`. Die Lese-Verbindung `vc_web` bekommt SELECT nur auf `kern_mannschaften`, nicht auf die Zuordnungstabelle `kern_mannschaften_personen`. Trainingszeiten gehören nicht zu M4-05.
- Begründung: Der Schreibweg und der Lesezugriff bleiben beim Besitzer Kern (Konzept Abschnitt 4). Personen und Kontaktdaten sind nur für angemeldete Administratoren sichtbar (Freigabe vom 23.12.2026).
- Quelle: Konzept Abschnitt 4 (Zeilen Mannschaft und Zuordnung Person zu Mannschaft); Abschnitt 9, Sichtregel Personen-Kontaktdaten.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-29 Restpunkt Protokollanzeige Seitentexte (M4-01)
- Datum: 25.12.2026
- Frage: Bleibt der Restpunkt „Protokollanzeige für Seitentexte“ in M4-01 offen?
- Entscheidung: Der Restpunkt entfällt. Das Dashboard deckt die Seitentexte ab.
- Vorab-Prüfung: Im Stand `staging` (Datei `web/admin/dashboard_lib.php`) liest `vc_dashboard_daten()` die Seitentexte-Protokolle über `kern_seitentexte_protokoll_letzte()` und zeigt sie im Bereich „Seitentexte“ an (Feld, Zeitpunkt, Benutzer). Ein eigener Punkt ist daher nicht nötig.
- Voraussetzung: Das SELECT-Recht für `vc_admin` auf `kern_seitentexte_protokoll` muss vergeben sein (Betreiber, `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql`). Diesen Stand auf der Datenbank prüft der Agent nicht.
- Akzeptanzkriterien: Die Vorschlags-Akzeptanzkriterien von M4-02, M4-03 und M4-05 gelten in der Fassung nach E-25 bis E-29.
- Status: entschieden nach Empfehlung, 25.12.2026

### E-30 Designs: Templates
- Datum: 27.12.2026
- Frage: Welche Designs gibt es, wie wählt der Verein eines, und was wird gespeichert?
- Entscheidung: Es gibt drei Templates. Jedes Template ist ein festes Layout plus Design. 1. „Sport“ (modern, sportlich; Layout fest). 2. „Vereinsseite“ (ab 28.12.2026: „Klubhaus“; Kachel-Layout mit Topbar, Menü, Einstiegsteaser, Kachelreihe, Nachrichtenkarten, Zahlenband, Spielliste, Sponsorenfeld, Aufruf und Footer mit Login-Feld; Layout fest). 3. „Schlicht“ (ruhige Textseite, schmale Spalte, Serif-Überschriften; Layout fest). Die Grundfarben kommen aus den Einstellungen. Der Verein wählt das Template im Backend über das Feld `design`. Die Templates sind fertige Code-Presets mit Startwerten. Gespeichert werden nur Abweichungen vom Template (Overrides). Das Layout ist je Template fest und nicht pro Verein frei konfigurierbar. Die Template-Layouts dürfen das HTML-Markup unterscheiden, nicht nur das CSS. Umschalten ist jederzeit möglich. Rückfall ist die heutige Darstellung, wenn kein design gesetzt oder ungültig ist (leer oder ungültig = heutige Darstellung; bestaetigt, Projektinhaber im Chat). „Schlicht“ ist ein wählbares Template mit Serif-Überschriften, kein Rückfall. (Änderung laut Freigabe des Projektinhabers vom 27.12.2026, Punkt 1 „Rückfall und Schrift“, Variante c).
- Hinweis: Die Layout-Unterschiede (Kartenform) berühren E-14 (keine Radien in M3). E-14 wird für Template-Layouts angepasst. Das ist mit E-14 (Änderung vom 27.12.2026) bestaetigt durch Projektinhaber, 27.12.2026 (Chat).
- Begründung: Auftrag des Projektinhabers (M4-09, GID 1221848936514073). Konzept Abschnitt 6, Punkt 2, wird entsprechend angepasst.
- Quelle: Asana 1221848936514073; Konzept Abschnitt 6, Punkt 2.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

### E-31 Vorschau und Live-Seite nutzen dieselbe Quelle
- Datum: 27.12.2026
- Frage: Woher bezieht die Vorschau ihre Ausgabe, und darf sie von der Live-Seite abweichen?
- Entscheidung: Vorschau und Live-Seite nutzen pro Template dieselbe Quelle: dasselbe CSS und dasselbe HTML-Markup des Templates. Der Vorschau-Mechanismus (E-16) gibt daher das Template-Markup aus, nicht nur die CSS-Variablen. Abweichungen zwischen Vorschau und Live sind nicht zulässig.
- Begründung: Auftrag des Projektinhabers (M4-09). Erweitert E-16 (Vorschau bisher nur aus `CssVariablen::ausgeben()`, also nur CSS) und baut auf E-20 (Live-Ausgabe) auf.
- Quelle: Asana 1221848936514073; E-16; E-20.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Zusatz, Ausnahme (Platzhalter nur in der Vorschau): Platzhalterinhalte (Muster-Daten wie „Muster SV e. V.“, Beispiel-Spiele, Sponsor 1 bis 3) erscheinen nur in der Vorschau, nicht auf der Live-Seite. Das Login-Feld im Fußbereich (Footer) erscheint ebenfalls nur in der Vorschau, bis es eine Anmeldung gibt. Begrenzung: Die Live-Seite zeigt nur Kopf, Menü, Fuß und Seiteninhalt; Inhaltsblöcke (Teaser, Kachelreihe, Nachrichten, Zahlenband, Spielliste, Sponsoren, Aufrufbereich) erscheinen nur in der Vorschau. Ziel für später (kein Stand): Vorschau und Live rendern den Inhaltsbereich aus einer gemeinsamen Funktion. Die Ausnahme ist akzeptiert (Festlegung für die letzte Textrunde). Begründung der Ausnahme: Die Vorschau zeigt mit Beispielen, wie die Seite mit Inhalten aussieht; Besucher der Live-Seite sehen keine Muster-Daten. Quelle: docs/KONZEPT.md, Abschnitt 9, Eintrag vom 27.12.2026 (E-31).
- Status der Ausnahme: bestaetigt (Projektinhaber im Chat). Der Status des Grundsatzes oben bleibt unverändert (bestaetigt durch Projektinhaber, 27.12.2026 (Chat)).
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

### E-32 Kontrastregel gilt für jedes Template
- Datum: 27.12.2026
- Frage: Gilt die Kontrastregel auch für Templates, und was geschieht bei einem Verstoß?
- Entscheidung: Die Kontrastregel (WCAG 2.1 AA, E-17) gilt für jedes Template einschließlich Buttons und Links. Ein Verstoß erzeugt eine Warnung, keine Sperre.
- Begründung: Auftrag des Projektinhabers (M4-09). Entspricht E-17 (Warnung statt Sperre).
- Quelle: Asana 1221848936514073; E-17.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

### E-33 Schriftenliste aus dem Code
- Datum: 27.12.2026
- Frage: Welche Schriften dürfen Designs verwenden, und dürfen Templates Webfonts einbinden?
- Entscheidung: Es gilt die feste Schriftenliste aus dem Code: Arial und Serif. Templates dürfen die Schrift nur aus dieser Liste wählen. Webfonts sind ausgeschlossen. Der Standardwert ist Arial (Stapel Arial, Helvetica, sans-serif), wie in E-22 festgelegt.
- Begründung: Auftrag des Projektinhabers (M4-09). Die Liste steht im Code (vgl. `DesignWerte::SCHRIFTEN`). E-22 wird hier nur für den Standardwert zitiert.
- Quelle: Asana 1221848936514073; Code `DesignWerte::SCHRIFTEN`; E-22.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.

### E-34 Speicherform und Umschalten von Templates
- Datum: 27.12.2026
- Frage: Was wird für ein Design gespeichert, und was geschieht beim Umschalten des Templates?
- Entscheidung: Gespeichert werden nur Abweichungen vom Template (Overrides). Umschalten ändert nur das Template; Abweichungen bleiben erhalten. Beim Wechsel zeigt die Admin-Seite vorher an, welche öffentlichen Seiten sich ändern (Layout und Design), und verlangt eine Bestätigung. Grundfarben-Regel (Variante a, bestaetigt, Projektinhaber im Chat): Overrides und Vereinswerte bleiben erhalten; Felder ohne Override folgen dem neuen Template. Rückfall ist die heutige Darstellung, wenn kein design gesetzt oder ungültig ist (leer oder ungültig = heutige Darstellung; bestaetigt, Projektinhaber im Chat; Änderung laut Freigabe des Projektinhabers vom 27.12.2026, Punkt 1 „Rückfall und Schrift“, Variante c). Layout-Varianten (Kartenform, Kopfstil, Mobilmenü) sind Teil des Templates und werden nicht als Abweichung gespeichert.
- Begründung: Auftrag des Projektinhabers (M4-09). Ergänzt E-30 (Templates sind Code-Presets, Auswahl über das Feld `design`).
- Quelle: Asana 1221848936514073; E-30.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026.
- Verweis E-39: Bei gesetzter Vereinsfarbe 1 regelt E-39 die Priorität bei Primär (Vereinsfarbe 1 gewinnt, Primär-Override bleibt erhalten).

### E-35 Name des Templates „Vereinsseite“ und Designvorgaben
- Datum: 28.12.2026
- Frage: Wie heißt das Template „Vereinsseite“, und was ändert sich an den Designvorgaben?
- Entscheidung: Das Template heißt ab 28.12.2026 „Klubhaus“. Die Templates heißen damit „Sport“, „Klubhaus“ und „Schlicht“. Designwerte werden vor M5 umgesetzt: Vereinsfarben bis zu drei, Hauptübersicht „Designwerte pflegen“ mit drei Bereichen (Template, Vereinsfarben, Schriften, Logo und Abstand), weitere Werte nur im Detailbereich. Meilenstein M4 gilt erst mit einer verkaufsfähigen Plattform (Aussehen und Technik).
- Begründung: Der Name „Vereinsseite“ war nicht tragfähig. Der Projektinhaber hat die Namensvorlage des Koordinators übernommen.
- Quelle: Konzept Abschnitt 9, Eintrag vom 28.12.2026; Pull Request #140.
- Status: bestaetigt durch Projektinhaber, 28.12.2026 (Chat: „konzept ist freigegeben“)

### E-36 Akzentfarbe als Detailwert bei abgeleiteten Seitenfarben
- Datum: 28.12.2026
- Frage: Bleibt die Akzentfarbe ein eigener Wert, obwohl die Seitenfarben aus den Vereinsfarben abgeleitet werden?
- Entscheidung: Ja. Die Akzentfarbe bleibt als Detailwert mit abgeleitetem Standard aus den Vereinsfarben. Sie ist nur im Detailbereich änderbar, nicht in der Hauptübersicht. Abweichungen davon werden als Overrides gespeichert (E-34).
- Begründung: Entscheidung des Projektinhabers im Chat (28.12.2026). Ergänzt E-21 (Seitenfarben aus Vereinsfarben abgeleitet) und E-35.
- Quelle: Konzept Abschnitt 6, Punkt 1 und Abschnitt 9, Eintrag vom 28.12.2026; E-21; Pull Request #140.
- Status: bestaetigt durch Projektinhaber, 28.12.2026 (Chat)

### E-37 Ableitung der Seitenfarben aus den Vereinsfarben
- Datum: 28.12.2026
- Frage: Welche Vereinsfarbe wirkt auf welche Seitenfarbe, und sind Text und Hintergrund einzeln einstellbar?
- Entscheidung: Vereinsfarbe 1 ist die Primärfarbe, Vereinsfarbe 2 die Sekundärfarbe, Vereinsfarbe 3 der Standardwert der Akzentfarbe (E-36). Text- und Hintergrundfarbe sind Designwerte mit festem Standardwert. Abweichende Werte sind nur im Detailbereich als Override möglich (E-34). Die Kontrastprüfung (E-17) warnt bei Unterschreitung. Standardwerte: Hintergrund #FFFFFF, Text #1A1A1A (Entscheidung des Projektinhabers, 28.12.2026, Empfehlung übernommen). Fehlt Vereinsfarbe 2 oder 3, übernimmt die fehlende Rolle die Vereinsfarbe 1 (Empfehlung des Koordinators, Festlegung für die Umsetzung). Ist Vereinsfarbe 1 nicht gesetzt, gilt für Primär-, Sekundär- und Akzentfarbe der vollständige Startwert der Vorlage (Sport, Klubhaus, Schlicht; Ersatz des Code-Standards durch E-38; ohne Vorlage gelten die heutigen Standardwerte aus dem Code) (Entscheidung des Projektinhabers, 28.12.2026, Empfehlung übernommen). Text und Hintergrund bleiben bei #1A1A1A und #FFFFFF; Text der Vorlagen Sport und Klubhaus nach E-38 (#000000). Bei gesetzter Vereinsfarbe 1 gilt für die Primärfarbe E-39. Die Auswahl der Vereinsfarben erfolgt über den Farbwähler mit Hex-Prüfung (E-15).
- Begründung: Empfehlung des Koordinators, vom Projektinhaber übernommen (Chat, 28.12.2026). Hält die Zahl der Felder klein; die Kontrastprüfung bleibt verbindlich.
- Quelle: Konzept Abschnitt 6, Punkt 1 und Abschnitt 3a; E-15, E-17, E-21, E-36; Pull Request #140.
- Status: bestaetigt durch Projektinhaber, 28.12.2026 (Chat, Empfehlung übernommen)
- Verweis: E-38 (Uebernahme gespeicherter Farben in die Vereinsfarben, Umsetzung M3-07.1).
- Verweis E-39: E-39 regelt die Priorität bei Primär (Vereinsfarbe 1 gewinnt).

### E-38 Uebernahme gespeicherter Farben in die Vereinsfarben
- Datum: 28.12.2026
- Frage: Was geschieht mit bereits gespeicherten Werten farbe_primaer und farbe_sekundaer, wenn die Vereinsfarben eingefuehrt werden?
- Entscheidung: Ist vereinsfarbe_1 leer, wird der gespeicherte Wert von farbe_primaer nach vereinsfarbe_1 uebernommen. Entsprechend wird farbe_sekundaer nach vereinsfarbe_2 uebernommen, wenn vereinsfarbe_2 leer ist. Die alte Spalte wird danach geleert. Eine leere Vereinsfarbe gilt als nicht gesetzt, nicht als #000000. Die Uebernahme laeuft beim Speichern mit Aenderung von Einzelwerten, nicht beim Lesen und nicht bei einem reinen Templatewechsel.
- Protokoll: Je Uebernahme entsteht eine Protokollzeile auf dem Zielfeld (vereinsfarbe_1 bzw. vereinsfarbe_2), mit altem Wert leer und neuem Wert. Das Leeren der alten Spalte wird nicht zusaetzlich protokolliert.
- Text-Ausnahme (Korrektur Runde 2, Entscheidung des Projektinhabers): Text ist Startwert der Vorlage und nicht Teil der Ableitung nach E-37. Sport und Klubhaus: #000000 (Kontrast 4,59:1 zu der Hauptfarbe #1576d6). Der Text-Standard #1A1A1A nach E-37 gilt weiter fuer den Designwerte-Standard ohne Vorlage.
- Schlicht: Text bleibt #1A1A1A (Fließtext auf Weiß lesbar). Kontrastwarnung für Überschriften auf #1f4e79 (2,01:1) ist bekannt und akzeptiert.
- Aenderung von E-37 (Korrektur Runde 2): E-38 ersetzt in E-37 ausdruecklich den Satz "die heutigen Standardwerte aus dem Code" durch "der vollstaendige Startwert der Vorlage (Sport, Klubhaus, Schlicht)". Ist Vereinsfarbe 1 leer, uebernehmen Sport, Klubhaus und Schlicht damit den vollstaendigen Startwert der Vorlage. Ohne Vorlage (kein design gesetzt) gelten weiterhin die heutigen Standardwerte aus dem Code. E-37 bleibt sonst unveraendert.
- Begruendung: Nach E-37 sind die Vereinsfarben die Quelle der Seitenfarben. Bereits gespeicherte Werte sollen dabei nicht verloren gehen.
- Quelle: Asana 1221874753574692 (M3-07.1), Notiz mit Entscheidungen; E-37.
- Umsetzung: web/kern/gestaltung/DesignSpeicher.php, web/kern/gestaltung/DesignWerte.php, web/kern/gestaltung/templates/Templates.php. Tests: tests/vereinsfarben_test.php, tests/db/designwerte_db_test.php (Fall 10 und 11), tests/kontrast_test.php (Fall 18). Die Tests laufen in der CI; lokal nicht ausgefuehrt.
- Status: bestaetigt durch Projektinhaber (Korrektur Runde 2, Chat).

### E-39 Vereinsfarbe 1 und Primärfarbe
- Datum: 29.12.2026
- Frage: Welche Quelle gilt für die Primärfarbe, wenn Vereinsfarbe 1 gesetzt ist und ein Primär-Override gespeichert ist?
- Entscheidung: Ist Vereinsfarbe 1 gesetzt, gilt sie für die Primärfarbe. Ein Primär-Override wird ignoriert und bleibt in der DB erhalten. Ist Vereinsfarbe 1 nicht gesetzt, gilt Override, sonst Vorlagen-Startwert.
- Begründung: Entscheidung des Projektinhabers (Variante 2, Auftrag im Chat, 29.12.2026). Sekundär- und Akzentfarbe bleiben unverändert (E-36, E-37).
- Umsetzung: `web/kern/gestaltung/templates/Templates.php` (vollstaendig()), Hinweis in `web/admin/designwerte.php`, Tests in `tests/designwerte_primaer_test.php`.
- Status: bestaetigt durch Projektinhaber (Variante 2, Chat, 29.12.2026)

### E-40 Vorschau und Live-Seite: gemeinsame Datenquelle
- Datum: 29.12.2026
- Frage: Woher bezieht die Vorschau ihre Werte, und darf sie aus der Datenbank lesen?
- Entscheidung: Vorschau und Live-Seite nutzen dieselbe Datenquelle: die Datenbank, also die gespeicherten Werte. Die Vorschau darf aus der Datenbank lesen. E-16 Satz „keine Datenbankverbindung“ wird durch E-40 ersetzt; E-16 bleibt sonst gültig.
- Begründung: Entscheidung des Projektinhabers, 29.12.2026, Empfehlung übernommen.
- Verweis: E-16 (Umfang und Platzierung der Vorschau), E-31 (Vorschau und Live-Seite nutzen dieselbe Quelle).
- Quelle: Entscheidung des Projektinhabers, 29.12.2026.
- Status: entschieden durch Projektinhaber, 29.12.2026 (Empfehlung übernommen)
