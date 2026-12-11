# Konzept Vereins-Cockpit (Entwurf)

Status: Entwurf, noch nicht freigegeben. Änderungen an diesem Dokument laufen über Pull Request und Freigabe durch den Betreiber.

## 1. Ziel

Eine modulare Plattform für Sportvereine. Ein Verein pflegt seine Daten einmal und sieht sie an allen Stellen, an denen er sie braucht. Die Homepage des Vereins wird aus diesen Daten gespeist und über eine Gestaltungsebene gesteuert. Erster Mandant ist die TSG Seckenhausen-Fahrenhorst e.V. Die Live-Seite der TSG wird durch dieses Projekt nicht verändert.

## 2. Grundprinzipien

1. **Ein Besitzer, viele Sichten.** Jeder Datentyp hat genau ein Modul, das ihn speichert und ändert. Andere Module zeigen ihn an und bearbeiten ihn über dieselbe Schnittstelle. Daten werden nie kopiert.
2. **Grunddaten gehören zum Kern.** Ein Verein kann Grunddaten (z. B. Mannschaften, Trainingszeiten, Personenbasis) auch ohne gebuchtes Fachmodul speichern. Fachmodule ergänzen Funktionen, nicht den Zugriff auf Daten.
3. **Module sind Funktionen, keine Datensilos.** Ein Fachmodul bietet Planung, Auswertung und Automatik auf den gemeinsamen Daten.
4. **Eine Person, ein Datensatz.** Jede Person existiert nur einmal. Module ergänzen ihre eigenen Angaben zu dieser Person.
5. **Kontrollinstanzen sind Pflicht.** Siehe Abschnitt 5.
6. **Die Gestaltung ist steuerbar, die Daten kommen aus dem Backend.** Siehe Abschnitt 6.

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


| Datentyp                                                    | Besitzer                                   | Sichten und Bearbeitung in anderen Modulen             |
| ----------------------------------------------------------- | ------------------------------------------ | ------------------------------------------------------ |
| Benutzer (Login)                                            | Kern                                       | alle Module (Rechte), verweist auf Personenbasis       |
| Personenbasis (Name, Kontakt, Mitgliedsstatus)              | Kern                                       | alle Module, die Personen brauchen                     |
| Rolle/Funktion einer Person (Ehrenamt, Schiedsrichter)      | Ehrenamtsverwaltung                        | Events, Schiedsrichter-Organisation, Aufgaben          |
| Spielerangaben (Kader, Trikotnummer)                        | Mannschaftsverwaltung                      | Trainingsverwaltung, Spielplan-Import                  |
| Mannschaft                                                  | Mannschaftsverwaltung (Grunddaten im Kern) | Trainingsverwaltung, Spielplan-Import, Platzverwaltung |
| Trainingszeit (Wochentag, Uhrzeit, Ort)                     | Kern                                       | Mannschaften, Platzverwaltung, Trainingsverwaltung     |
| Trainingsplanung (Serien, Trainer, Anwesenheit)             | Trainingsverwaltung                        | Mannschaften, Dashboard                                |
| Platz/Halle und Belegung                                    | Platzverwaltung                            | Trainingsverwaltung, Events                            |
| Spiel                                                       | Platzverwaltung (Spielplan-Import)         | Mannschaften, Schiedsrichter-Organisation              |
| Termin/Event                                                | Eventorganisation                          | Dashboard, News, Aufgaben                              |
| Datei                                                       | Medienbibliothek                           | Galerie, Downloads, News                               |
| Buchung                                                     | Finanzverwaltung                           | Events (Kosten)                                        |
| News, Umfrage, Aufgabe, Inventargegenstand, Chatbot-Anfrage | jeweiliges Modul                           | Dashboard                                              |


Die Trainingszeit gehört dem Kern. Die Trainingsverwaltung besitzt die Planungsobjekte, die auf die Trainingszeit verweisen.

## 5. Kontrollinstanzen

1. **Eigentümer-Register:** Die Tabelle in Abschnitt 4 ist verbindlich. Ein automatischer Test prüft, dass kein Modul direkt auf Daten eines anderen schreibt.
2. **Ein Schreibweg pro Datentyp:** Änderungen laufen über die Schnittstelle des Besitzers.
3. **Auswirkungsanzeige vor dem Speichern:** Der Benutzer sieht, an welchen Stellen eine Änderung erscheint.
4. **Änderungsprotokoll:** Wer hat wann was geändert. Pflicht bei Finanzen und Personendaten.
5. **Schutz vor gleichzeitigem Ändern:** Die zweite Speicherung eines Datensatzes wird abgelehnt, wenn sich der Stand inzwischen geändert hat.
6. **Freigabe für sensible Bereiche:** Finanzen und Personendaten haben eigene Rechte und eine Bestätigung.
7. **Prüfagent:** Liest dieses Konzept und jede Änderung, meldet Abweichungen und ändert nichts selbst.

## 6. Frontend-Steuerung (Technik: PHP-Templates)

1. **Designwerte pro Verein:** Farben, Schriften, Logo, Abstände. Werden als Werte in der Datenbank gespeichert und als CSS-Variablen ausgegeben. Eingabe im Adminbereich mit Vorschau.
2. **Bausteine:** Feste PHP-Vorlagen (z. B. Termine, Mannschaften, News, Umfragen). Der Verein wählt Reihenfolge und Sichtbarkeit, nicht den Code.
3. **Keine Freiform:** Vereine geben nur Werte ein, keinen HTML- oder CSS-Code. Freitext wird vor der Ausgabe bereinigt.
4. **Daten aus der Datenbank:** Die Bausteine lesen ihre Inhalte über die Schnittstelle des jeweiligen Besitzers.
5. **Vorschau auf Staging:** Änderungen werden dort geprüft, bevor sie live gehen.
6. **Offen für später:** Dieselben Daten sollen über eine JSON-Schnittstelle auch für App und Chatbot nutzbar sein.

## 7. Entscheidungen

- **Entschieden:** Grunddaten im Kern, Fachmodule bieten Funktionen (Weg A).
- **Entschieden:** Gemeinsame Personenbasis im Kern, Ehrenamt und Mannschaft ergänzen nur ihre eigenen Angaben.
- **Entschieden:** Trainingszeit (Wochentag, Uhrzeit, Ort) gehört dem Kern, Trainingsplanung der Trainingsverwaltung.
- **Entschieden:** Gestaltungsebene als PHP-Templates mit Designwerten (Weg A), kein getrenntes Frontend.
- **Offen:** Mailversand (Port 25 ist gesperrt, Dienst noch nicht gewählt)
- **Offen:** Quelle der Wahrheit für Aufgaben (Asana oder GitHub-Issues)
- **Offen:** Befragung von drei bis fünf Vereinen vor dem Bau der Fachmodule