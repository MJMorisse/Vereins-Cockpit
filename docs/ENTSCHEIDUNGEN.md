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
