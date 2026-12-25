# Entscheidungs-Sammelliste

Stand: 25.12.2026

Diese Datei sammelt alle Entscheidungen, die der Projektinhaber am Ende gesammelt bestätigt. Sie ergänzt Abschnitt 9 des Konzepts (docs/KONZEPT.md) und ersetzt ihn nicht. Eine Entscheidung gilt erst, wenn sie im Konzept steht (Abschnitt 8).

## Regel

- Der Koordinator entscheidet Umsetzungsdetails nach Empfehlung (Regel vom 23.12.2026, Abschnitt 9 des Konzepts) und trägt jede Entscheidung in dieser Datei ein.
- Jeder Eintrag nennt: Datum, Frage, Entscheidung, Begründung, Status.
- Neue Einträge haben den Status "offen zur Bestätigung". Mit der gesammelten Bestätigung durch den Projektinhaber wird der Status geändert.
- Die Grenzen der Koordinator-Regel bleiben beim Projektinhaber: Grundsätze des Konzepts, Live (main) und Promote, Vergabe von Datenbankrechten, Rechtstexte, Preise, Verträge, Kundenkontakt, personenbezogene Daten, neue Asana-Aufgaben.
- Diese Datei enthält keine Passwörter, keine Hashes, keine Zugangsdaten und keine personenbezogenen Daten.

## Offen zur Bestätigung (Stand 25.12.2026)

### E-01 Kontaktregel für Personen
- Datum: 25.12.2026 (bestätigt die Regel vom 21.12.2026)
- Frage: Welche Kontaktangaben sind für eine Person Pflicht?
- Entscheidung: Vorname und Nachname sind Pflicht. Dazu mindestens E-Mail oder Telefon.
- Begründung: Bestätigung der Regel vom 21.12.2026 (Konzept Abschnitt 9, Personenbasis).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (1); PR #123.
- Status: offen zur Bestätigung

### E-02 Doppelte Namen
- Datum: 25.12.2026 (bestätigt die Regel vom 21.12.2026)
- Frage: Gilt eine Person mit gleichem Namen als Dublette?
- Entscheidung: Gleicher Vor- und Nachname, ohne Beachtung von Groß- und Kleinschreibung, gilt als dieselbe Person. Dass zwei verschiedene Personen mit gleichem Namen nicht angelegt werden können, wird bewusst akzeptiert.
- Begründung: Bewusst akzeptierte Grenze laut Entscheidung vom 21.12.2026.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (2); PR #123.
- Status: offen zur Bestätigung

### E-03 Status "ausgetreten" und Austrittsdatum (Variante C)
- Datum: 25.12.2026
- Frage: Wie werden Austrittsdatum und Status zueinander behandelt?
- Entscheidung: Der Status "ausgetreten" verlangt ein Austrittsdatum. Ausgetretene Personen werden in Auswahllisten anderer Module nicht mehr angeboten; der Datensatz bleibt erhalten. Das Austrittsdatum bleibt erhalten, auch wenn der Status später auf einen anderen Wert gesetzt wird.
- Zurückgenommen: Die Koordinator-Regel vom 23.12.2026 (Leeren des Austrittsdatums bei anderem Status) ist zurückgenommen. Der Eintrag im Konzept ist als zurückgenommen markiert, nicht gelöscht.
- Begründung: Variante C laut Eintrag vom 25.12.2026, Punkt (3).
- Umsetzungsstand: In PR #123 umgesetzt (web/kern/personen.php, web/admin/personen.php, tests/personen_austritt_test.php). Keine Migration nötig. Die Tests sind laut PR #123 noch nicht ausgeführt.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (3); PR #123.
- Status: offen zur Bestätigung

### E-04 Akzeptanzkriterien M2-03
- Datum: 25.12.2026
- Frage: Sind die Akzeptanzkriterien für M2-03 (Personenbasis, Mannschaften, Trainingszeiten) bestätigt?
- Entscheidung: Bestätigt. Grundlage ist der Vorschlag in der Asana-Aufgabe M2-03 vom 20.12.2026.
- Begründung: Eintrag vom 25.12.2026, Punkt (4).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026, Punkt (4); PR #123.
- Status: offen zur Bestätigung

### E-05 Stand-Prüfung bei gleichzeitigem Ändern (Konzept 5.5)
- Datum: 17.12.2026
- Frage: Woran wird erkannt, dass ein Datensatz inzwischen geändert wurde?
- Entscheidung: "Stand" ist der Vergleich der Werte, die der Benutzer beim Öffnen gesehen hat, nicht ein Zeitstempel. Der Vergleich erfolgt je Feld. Gespeichert wird nur, wenn sich mindestens ein Feld geändert hat; jedes geänderte Feld wird gegen den gesehenen Wert geprüft. Die Grenze A, B, A durch einen Dritten wird vom Änderungsprotokoll (Konzept 5.4) aufgedeckt.
- Begründung: Kein Migrationsbedarf; für den Anwendungsfall ausreichend. Eine Versionsspalte bleibt möglich.
- Quelle: Konzept Abschnitt 5, Punkt 5, und Abschnitt 9, Eintrag vom 17.12.2026.
- Status: offen zur Bestätigung

### E-06 Formatregeln E-Mail und Telefon (Umsetzungsstand)
- Datum: 17.12.2026
- Frage: Welche Formatregeln gelten für die Kontaktfelder der Vereinsangaben?
- Entscheidung: Beide Werte werden vor der Prüfung getrimmt; ein Wert aus reinen Leerzeichen gilt als leer. E-Mail: gültige Adresse nach filter_var(..., FILTER_VALIDATE_EMAIL), höchstens 254 Zeichen. Telefon: nur Ziffern, Leerzeichen, +, /, - und Klammern; mindestens 6 Ziffern. Leer ist bei beiden erlaubt. Name ist Pflicht; mindestens eines von E-Mail und Telefon muss gefüllt sein.
- Umsetzungsstand: Laut Konzept folgt die Anpassung der Validierung im Formular als eigener Pull Request nach Merge des Eintrags. Ob sie umgesetzt ist, wurde für diese Datei nicht geprüft.
- Quelle: Konzept Abschnitt 9, Eintrag vom 17.12.2026, Kontaktdaten der Vereinsangaben.
- Status: offen zur Bestätigung

### E-07 Zeichenregel
- Datum: nicht angegeben
- Frage: Welche Zeichenregel gilt?
- Entscheidung: Nicht festgehalten. Der Wortlaut der Zeichenregel ist im Konzept (Stand PR #123) nicht zu finden. Keine Regel wird hier ergänzt. Der Projektinhaber liefert den Wortlaut nach.
- Begründung: offen
- Quelle: keine Fundstelle im Konzept, Stand PR #123.
- Status: offen zur Bestätigung


### E-08 Migrationsnummer Designwerte
- Datum: 25.12.2026
- Frage: Welche Nummer bekommt die Migration für `vc_design_werte`?
- Entscheidung: `0016`. Die Asana-Notiz zu M3-02 nennt `0015`; diese Nummer ist durch `0015_admin_benutzer_rolle.sql` (M2-06) belegt.
- Begründung: Keine Doppelnummer im Migrationsordner.
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-02).
- Status: offen zur Bestätigung

### E-09 Name der Rechte-Datei Designwerte
- Datum: 25.12.2026
- Frage: Wie heißt die Rechte-Datei für M3-02?
- Entscheidung: `deploy/rechte/2026-12-25_gestaltung.sql`. Der Platzhalter in der Asana-Notiz (`JJJJ-MM-TT_designwerte.sql`) entfällt.
- Begründung: Festlegung durch den Projektinhaber im Auftrag vom 25.12.2026.
- Status: offen zur Bestätigung

### E-10 Verein-ID der Designwerte
- Datum: 25.12.2026
- Frage: Welche Verein-ID wird für die Designwerte verwendet?
- Entscheidung: Fest `DW_VEREIN_ID = 1` in `web/kern/gestaltung/designwerte_schnittstelle.php`, bis es eine Mandantentabelle gibt.
- Begründung: Der Start ist ein Einzelmandant.
- Status: offen zur Bestätigung

### E-11 Stand-Schutz beim Speichern der Designwerte
- Datum: 25.12.2026
- Frage: Wie wird bei gleichzeitigem Ändern verfahren (Konzept 5.5)? 
- Entscheidung: Jedes geänderte Feld wird gegen den Datenbankwert geprüft. Weicht eines ab, wird nichts geschrieben (alles oder nichts). Die Meldung lautet: Der Zustand wurde inzwischen geändert, bitte Seite neu laden. Die Rückkehr von A über B nach A wird vom Stand nicht erkannt; das Protokoll macht sie nachvollziehbar.
- Begründung: Konzept 5.5 verlangt die Prüfung des angezeigten Zustands; die Alles-oder-nichts-Regel verhindert Teilspeicherungen.
- Quelle: Konzept Abschnitt 5, Punkt 5 und Abschnitt 9, Eintrag vom 25.12.2026 (M3-02).
- Status: offen zur Bestätigung

### E-12 Auswirkungsanzeige und Umfang M3-02
- Datum: 25.12.2026
- Frage: Was zeigt die Auswirkungsanzeige, und was gehört nicht zu M3-02?
- Entscheidung: Ein Text je betroffenem Bereich (Farben, Schriften, Logo-Ausrichtung, Abstände). Keine Vorschau (M3-03). Kontrastwarnungen werden von der Prüfung zurückgegeben, in M3-02 aber nicht angezeigt (M3-04).
- Begründung: Abgrenzung der Arbeitsmodule M3-02, M3-03 und M3-04.
- Status: offen zur Bestätigung

### E-13 Altablage core/Gestaltung/schema.sql
- Datum: 25.12.2026
- Frage: Bleibt `core/Gestaltung/schema.sql` nach M3-02 liegen?
- Entscheidung: Ja, vorerst. Die Löschung ist eine eigene Entscheidung.
- Begründung: Die Migration 0016 übernimmt die Spalten; die Löschung ist nicht Teil des Auftrags.
- Status: offen zur Bestätigung

### E-14 Radien für Designwerte
- Datum: 25.12.2026
- Frage: Sollen Radien (Eckenrundung) in M3-03 als Auswahlfeld kommen?
- Entscheidung: Nein, in M3-03 nicht umgesetzt. Empfehlung: Radien erst als eigene Entscheidung aufnehmen.
- Begründung: M3-02 legt keinen Radius-Schlüssel fest (Schlüssel: Farben, Schriften, Logo-Ausrichtung, Abstand). Ein Radius-Schlüssel würde die Liste in `DesignWerte.php`, die CSS-Ausgabe und die Beschreibung in Konzept Abschnitt 6.1 ändern. Das geht über den Auftrag „wie in M3-02 festgelegt“ hinaus.
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); Konzept Abschnitt 9, Eintrag M3-02.
- Status: offen zur Bestätigung

### E-15 Farben: Auswahl aus Liste oder Farbwähler
- Datum: 25.12.2026
- Frage: Sind Farben in M3-03 als Auswahl aus einer Liste zu wählen?
- Entscheidung: Nein. Die Farbfelder bleiben wie in M3-02: Farbwähler, der Wert wird als #RRGGBB geprüft. Kein Freitext, keine Farbnamen, keine CSS-Ausdrücke. Empfehlung: Eine Farbliste nur als eigene Entscheidung einführen.
- Begründung: Der Auftrag verlangt „wie in M3-02 festgelegt“. M3-02 kennt keine Farbliste. Eine Liste würde die Farbwahl einschränken; welche Farben erlaubt sind, ist eine fachliche Festlegung des Projektinhabers.
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); `web/admin/designwerte.php` und `DesignWerte::pruefe()` aus M3-02.
- Status: offen zur Bestätigung

### E-16 Umfang und Platzierung der Vorschau
- Datum: 25.12.2026
- Frage: Was zeigt die Vorschau, wo steht sie, und was gehört nicht zu M3-03?
- Entscheidung: Statische Beispielkomponente `vc_designvorschau_html()` in `web/kern/gestaltung/vorschau.php`, erzeugt aus `CssVariablen::ausgeben()`. Sie erscheint auf `web/admin/designwerte.php` mit den eingegebenen Werten, vor dem Speichern. Bei ungültigen Eingaben gibt es einen Hinweis statt einer Vorschau. Kein Speichern, keine Datenbankverbindung, keine Kontrastwarnung (M3-04). Der Schreibweg aus M3-02 bleibt unverändert.
- Begründung: Die Vorschau kommt ohne Netz, ohne Bilder und ohne Datenbank aus. Stil und Listen stammen aus einer Quelle, damit Vorschau und gespeicherte Ausgabe nicht auseinanderlaufen. Die CSS-Variablen stehen wie in M3-02 auf `:root`; die Adminseite nutzt keine `--vc-`-Variablen.
- Hinweis: Die Prüfung auf `test.vereinscockpit.app` ist erst nach dem Deploy möglich (Konzept Abschnitt 8).
- Quelle: Auftrag des Projektinhabers vom 25.12.2026 (M3-03); Konzept Abschnitt 6.1 und 6.5.
### E-17 Kontrastregel für Farbkombinationen
- Datum: 25.12.2026
- Frage: Welche Kontrastregel gilt für Text auf Hintergrund- und Hauptfarbe der Designwerte?
- Entscheidung: WCAG 2.1 Stufe AA. Text 4,5:1, großer Text 3:1. Eine Unterschreitung ist eine nicht blockierende Warnung mit Wert und Mindestwert; Speichern bleibt möglich. Standardfarben werden nicht geändert.
- Begründung: Auftrag des Projektinhabers vom 25.12.2026 (M3-04); Warnung statt Blockade (Konzept Abschnitt 5, Punkt 10).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-04).
- Status: offen zur Bestätigung

### E-18 Logo-Zuordnung
- Datum: 25.12.2026
- Frage: Gehört die Logo-Zuordnung zu M3?
- Entscheidung: Nein. Die Logo-Zuordnung ist ein eigener Auftrag und nicht Teil von M3. M3-04 ändert sie nicht.
- Begründung: Abgrenzung der Arbeitsmodule (Auftrag des Projektinhabers vom 25.12.2026, PR #127).
- Quelle: Konzept Abschnitt 9, Eintrag vom 25.12.2026 (M3-04).
- Status: offen zur Bestätigung

### E-17 Kontrastregel für Farbkombinationen (M3-04)
- Datum: 25.12.2026
- Frage: Welcher Mindestkontrast gilt für Farbkombinationen, und was geschieht bei Unterschreitung?
- Entscheidung: WCAG 2.1 AA. Text mindestens 4,5:1, großer Text mindestens 3:1. Unterschreitung ist eine Warnung, kein Fehler: Speichern bleibt möglich, der Hinweis nennt den gemessenen Wert und den Mindestwert. Geprüft werden Textfarbe gegen Hintergrundfarbe und Textfarbe gegen Hauptfarbe (Konzept 6.1). Standardfarben, die die Prüfung nicht bestehen (Standard: Text auf Hauptfarbe 2,01:1), werden als Warnung angezeigt und nicht geändert.
- Begründung: Empfehlung, nach Auftrag des Projektinhabers vom 25.12.2026 entschieden. Großer Text (3:1) ist in der Funktion hinterlegt, wird in M3-04 aber nicht angewendet, weil es keine Schriftgrößen-Designwerte gibt.
- Umsetzung: `web/kern/gestaltung/kontrast.php` (reine Funktion, ohne Datenbank), Anzeige in `web/admin/designwerte.php`, Tests in `tests/kontrast_test.php`. Keine Migration, keine Rechte.
- Status: offen zur Bestätigung

### E-18 Logo-Zuordnung zur Kontrastprüfung
- Datum: 25.12.2026
- Frage: Wird das Vereinslogo in die Kontrastprüfung einbezogen (Zuordnung zu Farbpaaren)?
- Entscheidung: Nicht Teil von M3-04. Die Frage bleibt offen.
- Begründung: Die Logo-Zuordnung ist im Auftrag M3-04 ausgeklammert (Auftrag des Projektinhabers vom 25.12.2026). Empfehlung: „eigener Auftrag, nicht in M3“.
- Status: offen zur Bestätigung

## Offene Betreiberschritte

Diese Schritte führt der Betreiber aus. Agenten vergeben keine Rechte und haben keinen Datenbankzugang.

### B-01 M2-03.6: Rechte-SQL prüfen auf vc_staging
- Schritt: Rechte-SQL zu M2-03 unter deploy/rechte/ prüfen und auf vc_staging vergeben.
- Hinweis: Die Zuordnung der Datei zu M2-03.6 hat der Koordinator aus dem Konzept abgeleitet; bitte bestätigen.
- Status: offen

### B-02 M2-05: Rechte prüfen
- Schritt: deploy/rechte/2026-12-23_modulschnittstelle.sql prüfen und auf vc_staging vergeben. Die Zeilen für vc_app bleiben auskommentiert, bis zum Promote nach main.
- Quelle: Koordinator-Entscheidung vom 23.12.2026, Datenbankrechte Modulschnittstelle (M2-05).
- Status: offen

### B-03 M2-08: vc_anlegen entziehen und Zugangsdateien löschen
- Schritt: Das Datenbankrecht von vc_anlegen entziehen und die Zugangsdatei für vc_anlegen auf dem Server löschen. Nach Konzept liegt sie unter /etc/vc/anlegen-db.env (Test) und /etc/vc-prod/anlegen-db.env (Produktion).
- Begründung: Die Ausnahme ist beendet; deploy/admin_anlegen.php ist entfernt (Entscheidung vom 23.12.2026, M2-08).
- Status: offen

### B-04 M3-02: Rechte-Datei Designwerte prüfen
- Schritt: `deploy/rechte/2026-12-25_gestaltung.sql` prüfen (Host `localhost` bestätigen) und auf vc_staging vergeben. Die Zeilen für vc_app bleiben auskommentiert, bis zum Promote nach main. Vorher muss `db/migrations/0016_design_werte.sql` auf vc_staging angewendet sein.
- Quelle: Koordinator-Entscheidung vom 25.12.2026, Designwerte-Tabelle (M3-02, Konzept Abschnitt 9).
- Status: offen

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
