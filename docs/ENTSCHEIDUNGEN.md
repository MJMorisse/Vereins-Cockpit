# Entscheidungs-Sammelliste

Stand: 29.12.2026

Diese Datei sammelt alle Entscheidungen, die der Projektinhaber am Ende gesammelt bestätigt. Sie ergänzt Abschnitt 9 des Konzepts (docs/KONZEPT.md) und ersetzt ihn nicht. Eine Entscheidung gilt erst, wenn sie im Konzept steht (Abschnitt 8).

## Regel

- Der Koordinator entscheidet Umsetzungsdetails nach Empfehlung (Regel vom 23.12.2026, Abschnitt 9 des Konzepts) und trägt jede Entscheidung in dieser Datei ein.
- Jeder Eintrag nennt: Datum, Frage, Entscheidung, Begründung, Status.
- Neue Einträge haben den Status "offen zur Bestätigung". Mit der gesammelten Bestätigung durch den Projektinhaber wird der Status geändert.
- Die Grenzen der Koordinator-Regel bleiben beim Projektinhaber: Grundsätze des Konzepts, Live (main) und Promote, Vergabe von Datenbankrechten, Rechtstexte, Preise, Verträge, Kundenkontakt, personenbezogene Daten, neue Asana-Aufgaben.
- Diese Datei enthält keine Passwörter, keine Hashes, keine Zugangsdaten und keine personenbezogenen Daten.
- Stand 25.12.2026: Der Projektinhaber hat alle Empfehlungen angenommen. Konzept-Einträge gelten mit dem nächsten Live-Promote auf main.

## Entscheidungen (Stand 27.12.2026)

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

### E-17 Kontrastregel für Farbkombinationen (M3-04)
- Datum: 25.12.2026
- Frage: Welcher Mindestkontrast gilt für Farbkombinationen, und was geschieht bei Unterschreitung?
- Entscheidung: WCAG 2.1 AA. Text mindestens 4,5:1, großer Text mindestens 3:1. Unterschreitung ist eine Warnung, kein Fehler: Speichern bleibt möglich, der Hinweis nennt den gemessenen Wert und den Mindestwert. Geprüft werden Textfarbe gegen Hintergrundfarbe und Textfarbe gegen Hauptfarbe (Konzept 6 Punkt 1). Standardfarben, die die Prüfung nicht bestehen (Standard: Text auf Hauptfarbe 2,01:1), werden als Warnung angezeigt und nicht geändert.
- Begründung: Empfehlung, nach Auftrag des Projektinhabers vom 25.12.2026 entschieden. Großer Text (3:1) ist in der Funktion hinterlegt, wird in M3-04 aber nicht angewendet, weil es keine Schriftgrößen-Designwerte gibt.
- Umsetzung: `web/kern/gestaltung/kontrast.php` (reine Funktion, ohne Datenbank), Anzeige in `web/admin/designwerte.php`, Tests in `tests/kontrast_test.php`. Keine Migration, keine Rechte.
- Status: bestaetigt durch Projektinhaber, 27.12.2026 (Chat) für die Grundregel (WCAG 2.1 AA, Warnung statt Sperre, Standardfarben unverändert); ursprünglich entschieden (Empfehlung). Die Regel pro Template ist nicht bestätigt und steht offen zur Bestätigung (siehe unten).
- Änderung (27.12.2026, Verweis E-30 und M4-09): Ergänzung, nicht Ersatz. Die Prüfpaare werden um Buttons (Text auf Button-Hintergrund) und Links (Link auf Hintergrund) erweitert. Die Warnung bleibt; keine Sperre.
- Status der Änderung: bestaetigt durch Projektinhaber, 27.12.2026 (Chat)
- Regel pro Template (Ausformulierung, Auftrag des Projektinhabers vom 27.12.2026): Die Kontrastprüfung gilt für jedes Template für die Farbpaare, die dieses Template tatsächlich rendert: Text auf Hintergrund, Text auf Hauptfarbe, Text auf Button-Hintergrund und Link auf Hintergrund. Maßgeblich ist die Ausgabe des gewählten Templates, nicht eine feste Liste. Ein Paar, das ein Template nicht rendert, wird für dieses Template nicht geprüft; ein Paar, das es rendert, wird geprüft, auch wenn es in anderen Templates fehlt. Ohne Template (leer oder ungültig = heutige Darstellung) gelten die Paare der heutigen Darstellung. Ein Verstoß bleibt eine Warnung, keine Sperre (E-32).
- Status der Regel: offen zur Bestätigung durch den Projektinhaber.
- Vermerk: bestaetigt durch Projektinhaber im Chat, 27.12.2026. Ausgenommen: Regel pro Template (Status oben, offen zur Bestätigung).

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

## Offene Betreiberschritte

Diese Schritte führt der Betreiber aus. Agenten vergeben keine Rechte und haben keinen Datenbankzugang.

### B-01 M2-03.6: Rechte-SQL prüfen auf vc_staging
- Schritt: Rechte-SQL zu M2-03 unter deploy/rechte/ prüfen und auf vc_staging vergeben.
- Hinweis: Die Zuordnung der Datei zu M2-03.6 hat der Koordinator aus dem Konzept abgeleitet; bitte bestätigen.
- Status: erledigt durch Projektinhaber, 25.12.2026

### B-02 M2-05: Rechte prüfen
- Schritt: deploy/rechte/2026-12-23_modulschnittstelle.sql prüfen und auf vc_staging vergeben. Die Zeilen für vc_app bleiben auskommentiert, bis zum Promote nach main.
- Quelle: Koordinator-Entscheidung vom 23.12.2026, Datenbankrechte Modulschnittstelle (M2-05).
- Status: erledigt durch Projektinhaber, 25.12.2026

### B-03 M2-08: vc_anlegen entziehen und Zugangsdateien löschen
- Schritt: Das Datenbankrecht von vc_anlegen entziehen und die Zugangsdatei für vc_anlegen auf dem Server löschen. Nach Konzept liegt sie unter /etc/vc/anlegen-db.env (Test) und /etc/vc-prod/anlegen-db.env (Produktion).
- Begründung: Die Ausnahme ist beendet; deploy/admin_anlegen.php ist entfernt (Entscheidung vom 23.12.2026, M2-08).
- Status: erledigt durch Projektinhaber, 25.12.2026

### B-04 M3-02: Rechte-Datei Designwerte prüfen
- Schritt: `deploy/rechte/2026-12-25_gestaltung.sql` prüfen (Host `localhost` bestätigen) und auf vc_staging vergeben. Die Zeilen für vc_app bleiben auskommentiert, bis zum Promote nach main. Vorher muss `db/migrations/0016_design_werte.sql` auf vc_staging angewendet sein.
- Quelle: Koordinator-Entscheidung vom 25.12.2026, Designwerte-Tabelle (M3-02, Konzept Abschnitt 9).
- Status: erledigt durch Projektinhaber, 25.12.2026

### B-05 M3-02: Seite in web/kern/rechte.php eintragen
- Schritt: `'designwerte.php' => 'admin'` in `VC_SEITEN_RECHTE` in `web/kern/rechte.php` eintragen, sonst antwortet `web/admin/designwerte.php` mit 403. Der Eintrag liegt außerhalb des Auftragsbereichs M3-02 und braucht die Freigabe des Projektinhabers. Der Navigationspunkt in `web/admin/index.php` ist ebenfalls offen.
- Quelle: Konzept Abschnitt 5.8 und M2-07.
- Entscheidung: aufnehmen (Empfehlung des Koordinators: ohne den Eintrag antwortet web/admin/designwerte.php mit 403). Freigabe durch den Projektinhaber am 25.12.2026.
- Umsetzungsstand: Der Eintrag `'designwerte.php' => 'admin'` in web/kern/rechte.php und der Navigationspunkt mit Rechteprüfung in web/admin/index.php sind in PR #125 enthalten (Abgleich mit dem Diff gegen staging, 25.12.2026). Die Dateien liegen außerhalb des Auftragsordners M3-02; die Aufnahme ist mit dieser Entscheidung freigegeben.
- Status: entschieden nach Empfehlung, 25.12.2026

## Ausnahmen zum Ablauf

### Ausnahme Branch-Basis, Stapel M3
- Datum: 25.12.2026
- Frage: Auf welcher Basis setzen die Umsetzungs-PRs M3-03 und M3-04 auf?
- Entscheidung: Der Projektinhaber hat angeordnet, dass die Umsetzungs-PRs M3-03 und M3-04 auf dem jeweils vorherigen Branch aufsetzen (nicht auf `staging`), damit die Abhängigkeit sichtbar ist. Nach Merge von #125 (M3-02) wird die Basis von #126 auf `staging` gestellt, nach Merge von #126 die Basis von #127.
- Abweichung: Das weicht von Konzept Abschnitt 8 (Umsetzungs-Branch von `staging`, Pull Request nach `staging`) ab. Die Ausnahme gilt nur für den Stapel M3.
- Begründung: Ausdrücklicher Auftrag des Projektinhabers; die Abhängigkeit zwischen M3-02, M3-03 und M3-04 bleibt sichtbar.
- Status: entschieden durch Projektinhaber 25.12.2026
- Quelle: Auftrag des Projektinhabers vom 25.12.2026; Konzept Abschnitt 9, Eintrag vom 25.12.2026 (Ausnahme Branch-Basis, Stapel M3).

