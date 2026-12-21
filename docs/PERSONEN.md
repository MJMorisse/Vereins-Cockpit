# Personenverwaltung im Adminbereich

Stand: Pull Request #92 (Branch `umsetzung/1221700413540613-personenbasis`, Aufgabe M2-03a, Asana-GID 1221700413540613). Der PR ist noch nicht in `main`. Verbindlich ist `docs/KONZEPT.md`.

**Status der Dokumentation:** Die Seite ist umgesetzt, aber noch nicht im Browser geprueft. Die Datenbanktests fehlen. Entschieden am 21.12.2026 (Projektinhaber): Aufnahme der Seite in Konzept 5.8 (nur nach Anmeldung), Mitgliedsstatus-Werte, Dublettenregel und die Ergaenzung der Personenbasis in Konzept Abschnitt 4. Vorlaeufig: die Kontaktregel. Alles andere in diesem Dokument ist Umsetzungsstand oder offen, keine Entscheidung.

## 1. Seitenbeschreibung

Hinweis: Was in diesem Abschnitt nicht ausdruecklich als entschieden gekennzeichnet ist, beschreibt den Umsetzungsstand des Codes (PR #92) und ist keine Entscheidung.

**Seite:** `web/admin/personen.php` (Link "Personen pflegen" auf der Uebersicht `web/admin/index.php`)

**Zweck:** Der Vereins-Administrator legt Personen an, aendert ihre Angaben und setzt den Mitgliedsstatus. Die Seite ist Teil der Personenbasis, deren Eigentuemer der Kern ist (Konzept Abschnitt 4). Die Seite fuehrt kein SQL aus. Lesen und Schreiben laufen ausschliesslich ueber die Kern-Schnittstelle `web/kern/personen.php`.

**Zugang:** Nur nach Anmeldung im Adminbereich (entschieden, Konzept 5.8). Schreibende Aktionen pruefen zusaetzlich ein CSRF-Token. Die Seite funktioniert ohne JavaScript.

**Ansichten:**

- **Liste:** alle Personen, sortiert nach Nachname und Vorname. Je Person stehen Name, Mitgliedsstatus, E-Mail und Telefon (sonst "keine E-Mail" bzw. "kein Telefon"). Ein Klick auf den Namen oeffnet die Bearbeiten-Ansicht. Ist noch keine Person erfasst, erscheint der Hinweis "Noch keine Personen erfasst". Kann die Liste nicht geladen werden, erscheint eine Fehlermeldung.
- **Person anlegen:** leeres Formular.
- **Person bearbeiten:** Formular mit den gespeicherten Werten.

**Felder:**

| Feld | Pflicht | Hinweise |
|---|---|---|
| Vorname | ja | hoechstens 100 Zeichen |
| Nachname | ja | hoechstens 100 Zeichen |
| E-Mail | nein, vorlaeufig nur mit mindestens E-Mail oder Telefon (Kontaktregel, siehe unten) | gueltige Adresse, hoechstens 254 Zeichen (Umsetzungsstand) |
| Telefon | nein, vorlaeufig nur mit mindestens E-Mail oder Telefon (Kontaktregel, siehe unten) | hoechstens 30 Zeichen; nur Ziffern, Leerzeichen, `+`, `-`, `/`, `(` und `)`; mindestens 6 Ziffern (Umsetzungsstand) |
| Mitgliedsstatus | ja | Auswahlliste, siehe unten |

**Pflichtfelder:** Vorname, Nachname und Mitgliedsstatus. **Kontaktregel (vorlaeufig):** Mindestens E-Mail oder Telefon muss angegeben sein. Die Entscheidung des Projektinhabers fehlt. Vorschlag war: Vorname und Nachname Pflicht, dazu mindestens E-Mail oder Telefon. Der Vereinsangaben-Entscheid vom 17.12.2026 gilt fuer Vereinsangaben, nicht fuer Personen. Fehlt eine Angabe, nennt die Seite die Felder im Fehlerkasten oben. Es wird nichts gespeichert.

**Mitgliedsstatus-Werte (bestaetigt durch den Projektinhaber am 21.12.2026):** `aktiv`, `passiv`, `ruhend`, `ausgetreten`. Es gibt keine Loeschfunktion. Die Zuordnung von `ausgetreten` zu Personen, die nicht mehr Mitglied sind, steht nicht im Konzept und ist offen. Beschreibung des aktuellen Verhaltens: Der Code kennt den Wert `ausgetreten`.

**Dublettenmeldung:** Eine Person ist eindeutig durch Vor- und Nachname. Gross-/Kleinschreibung spielt keine Rolle. Wie Leerzeichen am Rand behandelt werden, ist ein Umsetzungsdetail des Codes und nicht entschieden. Gibt es schon eine Person mit gleichem Vor- und Nachnamen, lehnt die Seite das Anlegen ab. Die Meldung lautet: "Diese Person ist schon erfasst (gleicher Vor- und Nachname). Bitte die vorhandene Person bearbeiten." Die Ablehnung wird auch beim Speichern einer Aenderung gemeldet, wenn der neue Name schon vergeben ist. Die Dublette wird nicht angelegt und nicht ueberschrieben. Es gibt keine Bestaetigung "trotzdem anlegen". Die Pruefung erfolgt zweimal: vorab in der Kern-Schnittstelle und in der Datenbank (eindeutiger Schluessel).

**Dublettenregel (bestaetigt am 21.12.2026):** Gleicher Vor- und Nachname, ohne Beachtung von Gross-/Kleinschreibung, gilt als dieselbe Person. **Offener Punkt (nicht entschieden):** Die Folge, dass zwei verschiedene Personen mit gleichem Vor- und Nachnamen derzeit nicht angelegt werden koennen (das Geburtsdatum ist nicht Teil des Datensatzes), muss noch entschieden werden (Abschnitt 5, Punkt 3).

**Stand-Pruefung beim gleichzeitigen Bearbeiten:** Beim Oeffnen merkt sich die Seite den Stand jedes Feldes. Beim Speichern schreibt die Seite nur Felder, die der Benutzer veraendert hat. Nur diese Felder werden gegen den aktuellen Stand in der Datenbank geprueft. Weicht der aktuelle Wert eines dieser Felder ab, wird nichts gespeichert. Die Meldung lautet: "Die Person wurde inzwischen von jemand anderem geaendert. Bitte pruefen und erneut speichern." Die eigenen Eingaben bleiben sichtbar. Der Stand wird auf den aktuellen Wert gesetzt, damit ein erneutes Speichern die Eingaben gegen den neuen Stand prueft. Felder, die jemand anderes geaendert hat und die Sie nicht veraendert haben, fuehren nicht zu einem Konflikt.

**Aenderungsprotokoll:** Jede Aenderung schreibt je geaendertem Feld eine Zeile in `kern_personen_protokoll` (wer, wann, alter und neuer Wert). Das geschieht in derselben Transaktion wie die Aenderung. Beim Anlegen steht bei jedem Feld der alte Wert leer. Die Protokollanzeige im Adminbereich ist noch nicht umgesetzt.

**Hinweise zur Anzeige:** Die Liste zeigt Mitgliedsstatus und Kontaktangaben. Die Oberflaeche ist fuer 360 px Breite noch nicht geprueft.

## 2. Anleitung fuer den Vereins-Administrator

**Anmelden:** Im Adminbereich anmelden und in der Uebersicht den Link "Personen pflegen" waehlen.

**Person anlegen:**

1. In der Liste "Person anlegen" waehlen.
2. Vorname, Nachname und Mitgliedsstatus eintragen.
3. E-Mail oder Telefon (oder beides) eintragen (vorlaeufige Kontaktregel, siehe Abschnitt 1).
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
4. Ist es eine andere Person mit gleichem Vor- und Nachnamen: Die Seite kann beide nicht erfassen, weil das Geburtsdatum nicht Teil des Datensatzes ist. Den Eintrag nicht durch veraenderte Schreibweise umgehen. Die Frage an den Projektinhaber richten (offener Punkt, siehe unten).

**Meldung "wurde inzwischen von jemand anderem geaendert":** Eingaben pruefen, gegebenenfalls korrigieren und erneut speichern.

**Meldung "Die Personen koennen gerade nicht geladen werden":** Die Datenbank ist voruebergehend nicht erreichbar. Spaeter erneut versuchen. Hilft das nicht, den Betreiber informieren.

## 3. Datenbankrechte (vom Projektinhaber zu vergeben)

Die Rechte vergibt der Projektinhaber. Kein Agent und keine Anleitung vergibt Datenbankrechte.

- `vc_admin`: `SELECT`, `INSERT`, `UPDATE` auf `kern_personen`
- `vc_admin`: `INSERT` auf `kern_personen_protokoll`

Ein Leserecht auf `kern_personen_protokoll` ist nicht Teil dieses Pull Requests. Ohne diese Rechte schlagen Anlegen und Bearbeiten fehl. Die Seite zeigt dann nur eine allgemeine Meldung; Details werden im Browser nicht angezeigt.

## 4. Ruecknahme der Migrationen

Die Migrationen `db/migrations/0007_personen.sql` und `db/migrations/0008_personen_protokoll.sql` enthalten kein Zuruecksetzen. Die Rueckgabe erfolgt manuell durch den Betreiber, nur bei Bedarf, in dieser Reihenfolge: zuerst `DROP TABLE kern_personen_protokoll;`, danach `DROP TABLE kern_personen;`. Das Loeschen ist Sache des Projektinhabers und nicht Teil der Migrationen.

## 5. Offene Punkte

1. ~~Mitgliedsstatus-Werte bestaetigen~~ **Entschieden am 21.12.2026:** `aktiv`, `passiv`, `ruhend`, `ausgetreten` (bestaetigt).
2. **Kontaktregel entscheiden (vorlaeufig):** Vorschlag: Vorname und Nachname Pflicht, mindestens E-Mail oder Telefon. Die Entscheidung des Projektinhabers fehlt. Der Vereinsangaben-Entscheid vom 17.12.2026 gilt fuer Vereinsangaben, nicht fuer Personen.
3. ~~Dublettenregel bestaetigen~~ **Entschieden am 21.12.2026:** gleicher Vor- und Nachname (ohne Gross-/Kleinschreibung) gilt als dieselbe Person. Grenze: zwei verschiedene Personen mit gleichem Namen koennen derzeit nicht angelegt werden (Abschnitt 1, Dublettenmeldung). Der Umgang damit ist offen.
4. ~~Aufnahme der Seite in Konzept 5.8 (Zugriffsschutz) entscheiden~~ **Entschieden am 21.12.2026:** nur nach Anmeldung erreichbar.
5. Datenbankrechte fuer `vc_admin` vergeben (Abschnitt 3).
6. Seite im Browser pruefen: 360 px, Tastaturbedienung, Fehlerzustaende. Noch nicht geprueft.
7. Datenbanktests fuer Anlegen, Bearbeiten, Dublettenablehnung, Protokolleintrag und Stand-Pruefung. Noch nicht vorhanden (siehe Pull Request #92, Kommentar).
8. Protokollanzeige im Adminbereich (Teilschritt M2-03c).
9. Verknuepfungen zu Personen (Teilschritt M2-03b).
10. Kontaktregel: siehe Punkt 2. Am 21.12.2026 nicht entschieden. Offen bleibt auch der Umgang mit zwei verschiedenen Personen mit gleichem Namen (Punkt 3, Grenze).
11. Bedeutung von `ausgetreten` festlegen: Welche Personen bekommen den Status, und wie wird er vom Status `passiv` unterschieden (Abschnitt 1, Mitgliedsstatus-Werte).
