# Personenverwaltung im Adminbereich

Stand: Pull Request #123 (Branch `docs/m2-entscheidungen-2026-12-25`, Aufgabe M2-03, Asana-GID 1221685023606524). Ursprung der Personenbasis: Pull Request #92 (Branch `umsetzung/1221700413540613-personenbasis`, Aufgabe M2-03a, Asana-GID 1221700413540613). Der PR ist noch nicht in `main`. Verbindlich ist `docs/KONZEPT.md`.

**Status der Dokumentation:** Die Seite ist umgesetzt, aber noch nicht im Browser geprueft. Datenbanktests: `tests/db/personen_db_test.php` ist vorhanden, laeuft nur mit einer Wegwerf-Datenbank und ist nicht ausgefuehrt. Die Tests `tests/personen_test.php`, `tests/personen_austritt_test.php` und `tests/personen_stand_test.php` laufen ohne Datenbank; in der Umsetzungsumgebung wurden sie nicht ausgefuehrt (kein PHP-Interpreter vorhanden). Entschieden am 21.12.2026 (Projektinhaber): Aufnahme der Seite in Konzept 5.8 (nur nach Anmeldung), Mitgliedsstatus-Werte, Kontaktregel, Dublettenregel und die Ergaenzung der Personenbasis in Konzept Abschnitt 4; ausserdem der Status `ausgetreten` mit Austrittsdatum (Konzept Abschnitt 9). Alles andere in diesem Dokument ist Umsetzungsstand oder offen, keine Entscheidung.

## 1. Seitenbeschreibung

Hinweis: Was in diesem Abschnitt nicht ausdruecklich als entschieden gekennzeichnet ist, beschreibt den Umsetzungsstand des Codes (PR #123, Stand 25.12.2026) und ist keine Entscheidung.

**Seite:** `web/admin/personen.php` (Link "Personen pflegen" auf der Uebersicht `web/admin/index.php`)

**Zweck:** Der Vereins-Administrator legt Personen an, aendert ihre Angaben und setzt den Mitgliedsstatus. Die Seite ist Teil der Personenbasis, deren Eigentuemer der Kern ist (Konzept Abschnitt 4). Die Seite fuehrt kein SQL aus. Lesen und Schreiben laufen ausschliesslich ueber die Kern-Schnittstelle `web/kern/personen.php`.

**Zugang:** Nur nach Anmeldung im Adminbereich (entschieden, Konzept 5.8). Schreibende Aktionen pruefen zusaetzlich ein CSRF-Token. Die Seite funktioniert ohne JavaScript.

**Ansichten:**

- **Liste:** alle Personen, sortiert nach Nachname und Vorname. Je Person stehen Name, Mitgliedsstatus, E-Mail und Telefon (sonst "keine E-Mail" bzw. "kein Telefon"). Bei Status `ausgetreten` steht das Austrittsdatum (TT.MM.JJJJ) in der Statuszeile. Ein Klick auf den Namen oeffnet die Bearbeiten-Ansicht. Ist noch keine Person erfasst, erscheint der Hinweis "Noch keine Personen erfasst". Kann die Liste nicht geladen werden, erscheint eine Fehlermeldung.
- **Person anlegen:** leeres Formular.
- **Person bearbeiten:** Formular mit den gespeicherten Werten. Darunter stehen die Mannschaften der Person als reine Anzeige mit Verweis auf `mannschaften.php`; Zuordnung und Entfernung dort (M2-03b).

**Felder:**

| Feld | Pflicht | Hinweise |
|---|---|---|
| Vorname | ja | hoechstens 100 Zeichen. **Formatregel aus Umsetzung, noch nicht im Konzept.** |
| Nachname | ja | hoechstens 100 Zeichen. **Formatregel aus Umsetzung, noch nicht im Konzept.** |
| E-Mail | nein; mindestens E-Mail oder Telefon ist Pflicht (Kontaktregel, siehe unten) | gueltige Adresse nach `filter_var(..., FILTER_VALIDATE_EMAIL)`, hoechstens 254 Zeichen. **Formatregel aus Umsetzung, noch nicht im Konzept.** Die Vereinsangaben-Regel vom 17.12.2026 (Konzept Abschnitt 9) enthaelt dieselbe Formatregel, gilt aber nicht fuer Personen. |
| Telefon | nein; mindestens E-Mail oder Telefon ist Pflicht (Kontaktregel, siehe unten) | hoechstens 30 Zeichen; nur Ziffern, Leerzeichen, `+`, `-`, `/`, `(` und `)`; mindestens 6 Ziffern. **Formatregel aus Umsetzung, noch nicht im Konzept.** (Wie bei E-Mail: fuer Personen nicht im Konzept.) |
| Mitgliedsstatus | ja | Auswahlliste, siehe unten |
| Austrittsdatum | bei Status `ausgetreten` ja, sonst nein | Datum (Format JJJJ-MM-TT). Pflicht, sobald der Status `ausgetreten` gesetzt ist. Ein eingetragenes Datum wird bei jedem Status auf das Format geprueft. **Formatregel aus Umsetzung, noch nicht im Konzept.** Bleibt beim Statuswechsel erhalten (Variante C, Konzept-Eintrag 25.12.2026). Im Umsetzungsstand vorhanden (Spalte `austrittsdatum`, Migration 0014). |

**Zeichenregel:** Die Werte werden vor der Pruefung am Rand getrimmt. Abgelehnt werden alle Felder mit den Zeichen `<` und `>`, mit Steuerzeichen (Unicode-Kategorie Cc, also zum Beispiel Tabulator oder Zeilenumbruch im Wert) und mit Text, der kein gueltiges UTF-8 ist. Die Meldung lautet z. B. "vorname: ungueltige Zeichen." Leere Werte sind davon nicht betroffen. **Zeichenregel aus Umsetzung, noch nicht im Konzept.**

**Pflichtfelder:** Vorname, Nachname und Mitgliedsstatus. **Kontaktregel:** Vorname und Nachname sind Pflicht; dazu mindestens E-Mail oder Telefon. Entschieden am 21.12.2026, siehe docs/KONZEPT.md Abschnitt 9. Der Vereinsangaben-Entscheid vom 17.12.2026 gilt fuer Vereinsangaben, nicht fuer Personen. Fehlt eine Angabe, nennt die Seite die Felder im Fehlerkasten oben. Es wird nichts gespeichert.

**Mitgliedsstatus-Werte (bestaetigt durch den Projektinhaber am 21.12.2026):** `aktiv`, `passiv`, `ruhend`, `ausgetreten`. Es gibt keine Loeschfunktion.

**Status `ausgetreten` (Variante C, entschieden am 21.12.2026, siehe docs/KONZEPT.md Abschnitt 9):** Der Status setzt zusaetzlich ein Austrittsdatum (Feld in der Felder-Tabelle). In Auswahllisten anderer Module (Kader, Einsaetze, Trainingsanwesenheit) wird eine ausgetretene Person nicht mehr angeboten. **Offen:** Diese Filterwirkung ist im Umsetzungsstand nicht umgesetzt; die Module sind noch nicht vorhanden. Der Datensatz bleibt erhalten. In der Mitgliederstatistik bleibt die Person als "ehemalig" sichtbar; auf die Zahl der aktiven Mitglieder zaehlt sie nicht. Löschung und Aufbewahrungsfristen sind ausdruecklich ausgeklammert. Beschreibung des aktuellen Verhaltens: Der Code kennt den Wert `ausgetreten` und das Austrittsdatum. Das Austrittsdatum ist Pflicht bei Status `ausgetreten` und bleibt beim Statuswechsel erhalten (Variante C, Konzept-Eintrag 25.12.2026).

**Dublettenmeldung:** Eine Person ist eindeutig durch Vor- und Nachname. Gross-/Kleinschreibung spielt keine Rolle. **Offen:** Wie Leerzeichen am Rand bei der Dublettenpruefung behandelt werden, ist nicht entschieden. Der Code trimmt die Werte vor dem Vergleich; das ist Umsetzungsstand und keine Entscheidung. Gibt es schon eine Person mit gleichem Vor- und Nachnamen, lehnt die Seite das Anlegen ab. Die Meldung lautet: "Diese Person ist schon erfasst (gleicher Vor- und Nachname). Bitte die vorhandene Person bearbeiten." Die Ablehnung wird auch beim Speichern einer Aenderung gemeldet, wenn der neue Name schon vergeben ist. Die Dublette wird nicht angelegt und nicht ueberschrieben. Es gibt keine Bestaetigung "trotzdem anlegen". Beim Anlegen erfolgt die Pruefung zweimal: vorab in der Kern-Schnittstelle und in der Datenbank (eindeutiger Schluessel, `uq_kern_personen_dublette`). Beim Speichern einer Aenderung lehnt die Datenbank die Dublette ueber den eindeutigen Schluessel ab.

**Dublettenregel (bestaetigt am 21.12.2026):** Gleicher Vor- und Nachname, ohne Beachtung von Gross-/Kleinschreibung, gilt als dieselbe Person. **Grenze (bewusst akzeptiert am 21.12.2026, siehe docs/KONZEPT.md Abschnitt 9, Eintrag 21.12.2026):** Zwei verschiedene Personen mit gleichem Vor- und Nachnamen koennen derzeit nicht angelegt werden, weil das Geburtsdatum nicht Teil des Datensatzes ist. Das ist kein offener Punkt.

**Stand-Pruefung beim gleichzeitigen Bearbeiten (Konzept Abschnitt 5, Punkt 5):** Beim Oeffnen merkt sich die Seite den Stand jedes Feldes (verstecktes Feld je Feld). Beim Speichern prueft die Schnittstelle nur die Felder, die der Benutzer gegenueber dem Stand geaendert hat, gegen den aktuellen Stand in der Datenbank. Weicht der aktuelle Wert eines dieser Felder ab, wird nichts gespeichert. Die Meldung lautet: "Die Person wurde inzwischen von jemand anderem geaendert. Bitte pruefen und erneut speichern." Die eigenen Eingaben bleiben sichtbar. **Der Stand bleibt der beim Oeffnen gesehene Wert.** Er wird nach dem Konflikt nicht auf den aktuellen Datenbankwert gesetzt; ein erneutes Speichern prueft also weiter gegen den Stand von damals. Felder, die jemand anderes geaendert hat und die der Benutzer nicht geaendert hat, fuehren nicht zu einem Konflikt. Bekannte Grenze (Konzept 5.5): Eine Aenderung A -> B -> A durch einen Dritten faellt nicht auf; das Aenderungsprotokoll zeigt sie.

**Aenderungsprotokoll:** Jede Aenderung schreibt je geaendertem Feld eine Zeile in `kern_personen_protokoll` (wer, wann, alter und neuer Wert). Das geschieht in derselben Transaktion wie die Aenderung. Beim Anlegen steht bei jedem Feld der alte Wert leer. Zuordnungen zu Mannschaften stehen im selben Protokoll (Feld `mannschaft`, alter und neuer Wert = Name der Mannschaft). Die Zeile schreibt `web/kern/personen.php` (`kern_personen_mannschaft_protokollieren()`), aufgerufen aus `web/kern/mannschaften.php` in derselben Transaktion (Konzept 23.12.2026). Die Protokollanzeige im Adminbereich ist nicht Gegenstand dieser Angleichung.

**Hinweise zur Anzeige:** Die Liste zeigt Mitgliedsstatus und Kontaktangaben. Die Oberflaeche ist fuer 360 px Breite noch nicht geprueft.

## 2. Anleitung fuer den Vereins-Administrator

**Anmelden:** Im Adminbereich anmelden und in der Uebersicht den Link "Personen pflegen" waehlen.

**Person anlegen:**

1. In der Liste "Person anlegen" waehlen.
2. Vorname, Nachname und Mitgliedsstatus eintragen.
3. E-Mail oder Telefon (oder beides) eintragen (Kontaktregel, siehe Abschnitt 1).
4. "Person anlegen" waehlen.
5. Bei Erfolg erscheint die Bearbeiten-Ansicht mit dem Hinweis "Die Person wurde gespeichert."

**Person bearbeiten:**

1. In der Liste den Namen der Person waehlen.
2. Die Angaben aendern.
3. "Aenderungen speichern" waehlen.
4. Wurde nichts geaendert, erscheint der Hinweis "Es gab keine Aenderung, daher wurde nichts gespeichert."

**Mitgliedsstatus setzen:** Im Bearbeiten-Formular das Feld "Mitgliedsstatus" aendern und speichern. Es gibt keine eigene Aktion dafuer.

**Dublettenmeldung ("schon erfasst"):**

1. Nichts wird angelegt. Die Meldung ist keine Fehlfunktion.
2. In der Liste nach der Person suchen. Die Liste ist nach Nachname sortiert.
3. Ist es dieselbe Person: die vorhandene Person bearbeiten, statt eine neue anzulegen.
4. Ist es eine andere Person mit gleichem Vor- und Nachnamen: Die Seite kann beide nicht erfassen, weil das Geburtsdatum nicht Teil des Datensatzes ist. Den Eintrag nicht durch veraenderte Schreibweise umgehen. Diese Grenze ist bewusst akzeptiert (docs/KONZEPT.md Abschnitt 9, Eintrag 21.12.2026); sie ist kein offener Punkt.

**Meldung "wurde inzwischen von jemand anderem geaendert":** Eingaben pruefen und gegebenenfalls korrigieren. Erneutes Speichern prueft weiter gegen den Stand von beim Oeffnen. Wer den aktuellen Stand uebernehmen will, laedt die Seite neu und traegt die Eingaben erneut ein.

**Meldung "Die Personen koennen gerade nicht geladen werden":** Die Datenbank ist voruebergehend nicht erreichbar. Spaeter erneut versuchen. Hilft das nicht, den Betreiber informieren.

## 3. Datenbankrechte (vom Projektinhaber zu vergeben)

Die Rechte vergibt der Projektinhaber. Kein Agent und keine Anleitung vergibt Datenbankrechte.

- `vc_admin`: `SELECT`, `INSERT`, `UPDATE` auf `kern_personen`
- `vc_admin`: `INSERT` auf `kern_personen_protokoll`

Ein Leserecht auf `kern_personen_protokoll` gehoert zur Dashboard-Lesefunktion `kern_personen_protokoll_letzte()` (M2-04, Konzept 23.12.2026, Datei `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql`); Vergabe durch den Projektinhaber. Ohne die Schreibrechte schlagen Anlegen und Bearbeiten fehl. Die Seite zeigt dann nur eine allgemeine Meldung; Details werden im Browser nicht angezeigt.

## 4. Ruecknahme der Migrationen

Die Migrationen `db/migrations/0007_personen.sql` und `db/migrations/0008_personen_protokoll.sql` enthalten kein Zuruecksetzen. Die Rueckgabe erfolgt manuell durch den Betreiber, nur bei Bedarf, in dieser Reihenfolge: zuerst `DROP TABLE kern_personen_protokoll;`, danach `DROP TABLE kern_personen;`. Das Loeschen ist Sache des Projektinhabers und nicht Teil der Migrationen.

## 5. Offene Punkte

1. ~~Mitgliedsstatus-Werte bestaetigen~~ **Entschieden am 21.12.2026:** `aktiv`, `passiv`, `ruhend`, `ausgetreten` (bestaetigt).
2. ~~Kontaktregel entscheiden~~ **Entschieden am 21.12.2026:** Vorname und Nachname sind Pflicht; dazu mindestens E-Mail oder Telefon (KONZEPT Abschnitt 9).
3. ~~Dublettenregel bestaetigen~~ **Entschieden am 21.12.2026:** gleicher Vor- und Nachname (ohne Gross-/Kleinschreibung) gilt als dieselbe Person. Grenze: zwei verschiedene Personen mit gleichem Namen koennen derzeit nicht angelegt werden (Abschnitt 1, Dublettenmeldung). Die Grenze ist bewusst akzeptiert, kein offener Punkt (KONZEPT Abschnitt 9, 21.12.2026).
4. ~~Aufnahme der Seite in Konzept 5.8 (Zugriffsschutz) entscheiden~~ **Entschieden am 21.12.2026:** nur nach Anmeldung erreichbar.
5. Datenbankrechte fuer `vc_admin` vergeben (Abschnitt 3).
6. Seite im Browser pruefen: 360 px, Tastaturbedienung, Fehlerzustaende. Noch nicht geprueft.
7. Datenbanktests fuer Anlegen, Bearbeiten, Dublettenablehnung, Protokolleintrag und Stand-Pruefung mit echter Datenbank: offen. `tests/db/personen_db_test.php` ist vorhanden, nur mit Wegwerf-Datenbank ausfuehrbar und nicht ausgefuehrt.
8. Protokollanzeige im Adminbereich (Teilschritt M2-03c).
9. Verknuepfungen zu Personen (Teilschritt M2-03b).
10. ~~Kontaktregel: siehe Punkt 2. Am 21.12.2026 nicht entschieden.~~ **Entschieden am 21.12.2026**, siehe Punkt 2 und 3.
11. ~~Bedeutung von `ausgetreten` festlegen~~ **Entschieden am 21.12.2026:** Variante C mit Austrittsdatum (Abschnitt 1, Mitgliedsstatus-Werte; KONZEPT Abschnitt 9).
12. Leerzeichen am Rand bei der Dublettenpruefung: **offen** (Abschnitt 1, Dublettenmeldung).
