# Konzept Vereins-Cockpit (Entwurf)

Status: Entwurf, noch nicht freigegeben. Änderungen an diesem Dokument laufen über Pull Request und Freigabe durch den Betreiber.

## 1. Ziel

Eine modulare Plattform für Sportvereine. Ein Verein pflegt seine Daten einmal und sieht sie an allen Stellen, an denen er sie braucht. Die Homepage des Vereins wird aus diesen Daten gespeist und über eine Gestaltungsebene gesteuert. Erster Mandant ist die TSG Seckenhausen-Fahrenhorst e.V. Die Live-Seite der TSG wird durch dieses Projekt nicht verändert.

## 2. Grundprinzipien

1. **Ein Besitzer, viele Sichten.** Jeder Datentyp hat genau ein Modul, das ihn speichert und ändert. Andere Module zeigen ihn an und bearbeiten ihn über dieselbe Schnittstelle. Daten werden nie kopiert.
2. **Grunddaten gehören zum Kern.** Ein Verein kann Grunddaten (z. B. Mannschaften, Trainingszeiten, einfache Personendaten) auch ohne gebuchtes Fachmodul speichern. Fachmodule ergänzen Funktionen, nicht den Zugriff auf Daten.
3. **Module sind Funktionen, keine Datensilos.** Ein Fachmodul bietet Planung, Auswertung und Automatik auf den gemeinsamen Daten.
4. **Kontrollinstanzen sind Pflicht.** Siehe Abschnitt 5.
5. **Die Gestaltung ist steuerbar, die Daten kommen aus dem Backend.** Siehe Abschnitt 4.

## 3. Module

Die Reihenfolge ist die Entwicklungsreihenfolge.

1. **Kern:** Homepage-Gestaltung, Benutzerverwaltung, Einstellungen, Dashboard, News, Galerie, Downloads, Grunddaten (Mannschaften, Trainingszeiten, Personen)
2. **Ehrenamtsverwaltung**
3. **Mannschaftsverwaltung**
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
| Benutzer (Login) | Kern | alle Module (Rechte) |
| Person | Ehrenamtsverwaltung (Grunddaten im Kern) | Mannschaften, Events, Schiedsrichter-Organisation, Aufgaben |
| Mannschaft | Mannschaftsverwaltung (Grunddaten im Kern) | Trainingsverwaltung, Spielplan-Import, Platzverwaltung |
| Trainingszeit | Kern (Grunddaten), Trainingsverwaltung (Planung) | Mannschaften, Platzverwaltung |
| Platz/Halle und Belegung | Platzverwaltung | Trainingsverwaltung, Events |
| Spiel | Platzverwaltung (Spielplan-Import) | Mannschaften, Schiedsrichter-Organisation |
| Termin/Event | Eventorganisation | Dashboard, News, Aufgaben |
| Datei | Medienbibliothek | Galerie, Downloads, News |
| Buchung | Finanzverwaltung | Events (Kosten) |
| News, Umfrage, Aufgabe, Inventargegenstand, Chatbot-Anfrage | jeweiliges Modul | Dashboard |

Die Zuordnung bei Trainingszeiten (Kern und Trainingsverwaltung) muss in der Umsetzung genau festgelegt werden: Der Kern besitzt die Zeit, die Trainingsverwaltung besitzt die Planungsobjekte, die auf sie verweisen.

## 5. Kontrollinstanzen

1. **Eigentümer-Register:** Die Tabelle in Abschnitt 4 ist verbindlich. Ein automatischer Test prüft, dass kein Modul direkt auf Daten eines anderen schreibt.
2. **Ein Schreibweg pro Datentyp:** Änderungen laufen über die Schnittstelle des Besitzers.
3. **Auswirkungsanzeige vor dem Speichern:** Der Benutzer sieht, an welchen Stellen eine Änderung erscheint.
4. **Änderungsprotokoll:** Wer hat wann was geändert. Pflicht bei Finanzen und Personendaten.
5. **Schutz vor gleichzeitigem Ändern:** Die zweite Speicherung eines Datensatzes wird abgelehnt, wenn sich der Stand inzwischen geändert hat.
6. **Freigabe für sensible Bereiche:** Finanzen und Personendaten haben eigene Rechte und eine Bestätigung.
7. **Prüfagent:** Liest dieses Konzept und jede Änderung, meldet Abweichungen und ändert nichts selbst.

## 6. Frontend-Steuerung

1. **Designwerte pro Verein:** Farben, Schriften, Logo, Abstände. Werden im Adminbereich gesetzt, mit Vorschau.
2. **Bausteine:** Die Seite besteht aus Blöcken (z. B. Termine, Mannschaften, Sponsoren-Ersatz Partner, News). Der Verein wählt Reihenfolge und Sichtbarkeit, nicht den Code.
3. **Daten aus dem Backend:** Die Bausteine lesen über eine Schnittstelle, sie enthalten keine Inhalte.

## 7. Offene Entscheidungen

- Abgrenzung Grunddaten im Kern und Planung im Fachmodul (Trainingszeit, Person, Mannschaft)
- Technische Umsetzung der Gestaltungsebene
- Mailversand (Port 25 ist gesperrt, Dienst noch nicht gewählt)
- Quelle der Wahrheit für Aufgaben (Asana oder GitHub-Issues)
- Befragung von drei bis fünf Vereinen vor dem Bau der Fachmodule
