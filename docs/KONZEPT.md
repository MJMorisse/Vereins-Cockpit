# Konzept Vereins-Cockpit (Entwurf)

Status: Entwurf. Änderungen an diesem Dokument laufen über Pull Request und Freigabe durch den Betreiber.

## 1. Ziel

Eine modulare Plattform für Sportvereine. Ein Verein pflegt seine Daten einmal und sieht sie an allen Stellen, an denen er sie braucht. Die Homepage des Vereins wird aus diesen Daten gespeist und über eine Gestaltungsebene gesteuert. Erster Mandant ist die TSG Seckenhausen-Fahrenhorst e.V. Die Live-Seite der TSG wird durch dieses Projekt nicht verändert.

## 2. Grundprinzipien

1. **Ein Besitzer, viele Sichten.** Jeder Datentyp hat genau ein Modul, das ihn speichert und ändert. Andere Module zeigen ihn an und bearbeiten ihn über dieselbe Schnittstelle. Daten werden nie kopiert.
2. **Grunddaten gehören zum Kern.** Ein Verein kann Grunddaten (z. B. Mannschaften, Trainingszeiten, Personenbasis) auch ohne gebuchtes Fachmodul speichern. Fachmodule ergänzen Funktionen, nicht den Zugriff auf Daten.
3. **Module sind Funktionen, keine Datensilos.** Ein Fachmodul bietet Planung, Auswertung und Automatik auf den gemeinsamen Daten.
4. **Eine Person, ein Datensatz.** Jede Person existiert nur einmal. Module ergänzen ihre eigenen Angaben zu dieser Person.
5. **Kontrollinstanzen sind Pflicht.** Siehe Abschnitt 5.
6. **Die Gestaltung ist steuerbar, die Daten kommen aus dem Backend.** Siehe Abschnitt 6.
7. **Entscheiden der Mensch, Ausführen die Agenten.** Der Betreiber trifft Entscheidungen und bewertet Ergebnisse. Agenten setzen um, prüfen und dokumentieren. Siehe Abschnitt 8.

## 3. Module

Die Reihenfolge ist die Entwicklungsreihenfolge.

1. **Kern:** Homepage-Gestaltung, Benutzerverwaltung, Einstellungen, Dashboard, News, Galerie, Downloads, Grunddaten (Mannschaften, Trainingszeiten, Personenbasis)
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

Sponsoren entfallen.

## 4. Besitzer der Datentypen

| Datentyp | Besitzer | Sichten und Bearbeitung in anderen Modulen |
|---|---|---|
| Benutzer (Login) | Kern | alle Module (Rechte), verweist auf Personenbasis |
| Personenbasis (Name, Kontakt, Mitgliedsstatus) | Kern | alle Module, die Personen brauchen |
| Rolle/Funktion einer Person (Ehrenamt, Schiedsrichter) | Ehrenamtsverwaltung | Events, Schiedsrichter-Organisation, Aufgaben |
| Spielerangaben (Kader, Trikotnummer) | Mannschaftsverwaltung | Trainingsverwaltung, Spielplan-Import |
| Mannschaft | Mannschaftsverwaltung (Grunddaten im Kern) | Trainingsverwaltung, Spielplan-Import, Platzverwaltung |
| Trainingszeit (Wochentag, Uhrzeit, Ort) | Kern | Mannschaften, Platzverwaltung, Trainingsverwaltung |
| Trainingsplanung (Serien, Trainer, Anwesenheit) | Trainingsverwaltung | Mannschaften, Dashboard |
| Platz/Halle und Belegung | Platzverwaltung | Trainingsverwaltung, Events |
| Spiel | Platzverwaltung (Spielplan-Import) | Mannschaften, Schiedsrichter-Organisation |
| Termin/Event | Eventorganisation | Dashboard, News, Aufgaben |
| Datei | Medienbibliothek | Galerie, Downloads, News |
| Buchung | Finanzverwaltung | Events (Kosten) |
| News, Umfrage, Aufgabe, Inventargegenstand, Chatbot-Anfrage | jeweiliges Modul | Dashboard |

Die Trainingszeit gehört dem Kern. Die Trainingsverwaltung besitzt die Planungsobjekte, die auf die Trainingszeit verweisen.

## 5. Kontrollinstanzen

1. **Eigentümer-Register:** Die Tabelle in Abschnitt 4 ist verbindlich. Ein automatischer Test prüft, dass kein Modul direkt auf Daten eines anderen schreibt.
2. **Ein Schreibweg pro Datentyp:** Änderungen laufen über die Schnittstelle des Besitzers.
3. **Auswirkungsanzeige vor dem Speichern:** Der Benutzer sieht, an welchen Stellen eine Änderung erscheint.
4. **Änderungsprotokoll:** Wer hat wann was geändert. Pflicht bei Finanzen und Personendaten.
5. **Schutz vor gleichzeitigem Ändern:** Die zweite Speicherung eines Datensatzes wird abgelehnt, wenn sich der Stand inzwischen geändert hat.
6. **Freigabe für sensible Bereiche:** Finanzen und Personendaten haben eigene Rechte und eine Bestätigung.
7. **Prüfagent (Kontrolleur):** Liest dieses Konzept und jeden Pull Request, meldet Abweichungen als Kommentar und ändert nichts selbst.

## 6. Frontend-Steuerung (Technik: PHP-Templates)

1. **Designwerte pro Verein:** Farben, Schriften, Logo, Abstände. Werden als Werte in der Datenbank gespeichert und als CSS-Variablen ausgegeben. Eingabe im Adminbereich mit Vorschau.
2. **Bausteine:** Feste PHP-Vorlagen (z. B. Termine, Mannschaften, News, Umfragen). Der Verein wählt Reihenfolge und Sichtbarkeit, nicht den Code.
3. **Keine Freiform:** Vereine geben nur Werte ein, keinen HTML- oder CSS-Code. Freitext wird vor der Ausgabe bereinigt.
4. **Daten aus der Datenbank:** Die Bausteine lesen ihre Inhalte über die Schnittstelle des jeweiligen Besitzers.
5. **Vorschau auf Staging:** Änderungen werden auf `test.vereinscockpit.app` geprüft, bevor sie live gehen.
6. **Offen für später:** Dieselben Daten sollen über eine JSON-Schnittstelle auch für App und Chatbot nutzbar sein.

## 7. Transaktionsmails

- **Dienst:** Lettermint (Niederlande, EU-Eigentümer). Vor Vertragsabschluss Preis auf der Anbieterseite prüfen, Angabe bisher aus Vergleichsportal.
- **Umfang:** Nur Transaktionsmails (Benachrichtigungen, Passwort-Reset, Einladungen), keine Newsletter. Newsletter laufen über das Modul News.
- **Versand:** SMTP über Port 587 oder HTTPS-API, da Port 25 bei IONOS gesperrt ist.
- **Vor Inbetriebnahme:** AV-Vertrag mit dem Anbieter, DNS-Einträge SPF, DKIM und DMARC für `vereinscockpit.app`, Testversand auf ein eigenes Postfach.

## 8. Arbeitsweise und Pipeline

**Aufgaben:** Asana (Projekt „[VC] 90-Tage-Plan“) ist die führende Aufgabenliste. Entscheidungen stehen in diesem Dokument und im Betriebsprotokoll `docs/BETRIEB.md`. Eine Entscheidung gilt erst, wenn sie hier steht.

**Branches und Umgebungen:**

| Branch | Umgebung | Deploy | Wer mergt |
|---|---|---|---|
| `main` | Produktion (Live) | `deploy.yml` bei Push | nur der Betreiber |
| `staging` | Test (`test.vereinscockpit.app`) | `deploy.yml` bei Push auf `staging`, eigene Datenbank | Agenten, nach grünen Prüfungen |
| `feature/*`, `docs/*` | keine | keine | Umsetzungs-Agent erstellt Branch und Pull Request |

Jede Änderung geht als Pull Request auf `staging`. Danach wird `staging` in `main` als Pull Request geöffnet und vom Betreiber gemergt. Eine Umsetzung landet damit nie ohne Prüfung auf Produktion.

**Ablauf einer Umsetzung:**

1. Der Betreiber legt eine Asana-Aufgabe an und beschreibt das Ergebnis.
2. Der Umsetzungs-Agent arbeitet in einem eigenen Branch von `staging`, schreibt Code und Tests und öffnet einen Pull Request auf `staging`. Er setzt die Asana-Aufgabe auf „Review“ und verweist auf den Pull Request.
3. GitHub Actions prüft automatisch: Tests, Eigentümer-Regel aus Abschnitt 4, Sicherheitscheck, Screenshots der betroffenen Seiten.
4. Der Prüfagent (Kontrolleur) liest den Pull Request gegen dieses Konzept und schreibt einen Bericht als Kommentar. Er ändert nichts.
5. Nach dem Merge auf `staging` läuft die Änderung auf der Testseite.
6. Der Betreiber prüft Testseite und Berichte und entscheidet über den Pull Request von `staging` auf `main`.

Der Ablauf wird vom Projekt-Koordinator gestartet (siehe „Agenten untereinander“). Schritt 2 bis 5 laufen nach Start automatisch, Schritt 6 bleibt beim Betreiber.

**Agenten untereinander:** Agenten arbeiten über gemeinsame Artefakte (Asana-Aufgabe, Pull Request, Kommentare). Der Projekt-Koordinator ist der einzige Agent, der andere Agenten startet. Er übergibt Aufgaben an die Unteragenten Umsetzung, Test, Kontrolleur und Dokumentation. Jeder Aufruf wird in der Asana-Aufgabe dokumentiert.

**Kette nach einem Start durch den Betreiber:**
1. Der Koordinator prüft die Aufgabe gegen dieses Konzept und startet sie nur nach ausdrücklicher Bestätigung des Betreibers.
2. Umsetzung: Branch von `staging` und Pull Request auf `staging`.
3. Test-Agent: prüft GitHub Actions und die Testseite, kommentiert am Pull Request.
4. Kontrolleur: prüft den Pull Request gegen dieses Konzept, kommentiert am Pull Request.
5. Dokumentation: zieht die Dokumentation auf dem Branch nach.
6. Koordinator meldet dem Betreiber Pull Request, Prüfergebnisse und offene Punkte.

**Rechte der Agenten:**
- Agenten arbeiten unter dem eigenen Dienst-Account „VC Automation“ mit eingeschränkten Rechten. Begründung: Pull Requests und Kommentare sind eindeutig dem Agenten zuzuordnen, und der Betreiber bleibt für Freigaben ein eigenes Konto. GitHub erlaubt niemandem, den eigenen Pull Request freizugeben.
- Agenten erstellen Branches und Pull Requests. Sie dürfen nicht in `main` schreiben.
- Merge auf `staging`: automatisch, wenn GitHub Actions, Test-Agent und Kontrolleur keine Fehler melden.
- Merge auf `main` (Produktion) bleibt beim Betreiber.
- Schreibende Aktionen in Asana bleiben freigabepflichtig.
- Agenten sehen keine Geheimnisse (Deploy-Schlüssel, Passwörter).

**Testumgebung:** Subdomain `test.vereinscockpit.app` auf demselben Server, eigene Datenbank. Produktion und Staging sind getrennt.

## 9. Entscheidungen

- **Entschieden:** Grunddaten im Kern, Fachmodule bieten Funktionen (Weg A).
- **Entschieden:** Gemeinsame Personenbasis im Kern, Ehrenamt und Mannschaft ergänzen nur ihre eigenen Angaben.
- **Entschieden:** Trainingszeit (Wochentag, Uhrzeit, Ort) gehört dem Kern, Trainingsplanung der Trainingsverwaltung.
- **Entschieden:** Gestaltungsebene als PHP-Templates mit Designwerten (Weg A), kein getrenntes Frontend.
- **Entschieden:** Transaktionsmails über Lettermint.
- **Entschieden:** Asana als führende Aufgabenliste, Entscheidungen in `docs/` (Weg B).
- **Entschieden:** Agenten laufen unter dem Dienst-Account „VC Automation“ mit eingeschränkten Rechten. Sie erstellen Branches und Pull Requests. Der Merge auf `main` bleibt beim Betreiber.
- **Entschieden:** Testumgebung als Subdomain `test.vereinscockpit.app` auf demselben Server.
- **Entschieden (korrigiert):** Es gibt einen Branch `staging` als Testumgebung. Agenten mergen nur dorthin. Die frühere Regel „Merge auf Test automatisch“ bezog sich auf keinen Branch und war nicht umsetzbar, weil `main` direkt nach Produktion deployt.
- **Erledigt:** Branch-Schutz für `main` per Ruleset aktiv. Pull Request ist erforderlich, Force-Push und Löschen sind gesperrt. Wirksamkeit durch direkten Commit-Versuch bestätigt.
- **Offen:** Anlage des Branches `staging` und Umbau von `deploy.yml`, damit `staging` auf die Testseite und `main` auf Produktion deployt. Bis dahin sind Agenten-Merges gesperrt.
- **Entschieden:** Erster Kern-Baustein ist die Gestaltung (Designwerte pro Verein mit Vorschau).
- **Zurückgestellt:** Vereinsbefragung. Erfolgt nach Fertigstellung des Produkts, zur Optimierung.
- **Entschieden:** Projekt-Koordinator startet die Agentenkette. Unteragenten arbeiten nur über Artefakte und die Aufrufe des Koordinators.
- **Offen:** Dokumentations-Agent. Rolle und Schreibrecht für GitHub sind noch nicht festgelegt.
- **Offen:** Dienst-Account „VC Automation“. Alle Agenten sollen darunter laufen. Aktuell laufen Koordinator und Controlling noch unter dem persönlichen Konto.
