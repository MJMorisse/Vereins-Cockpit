# Kontrastprüfung der Farben

Status: Beschreibung des Stands aus Pull Request #8 (Branch `umsetzung/gestaltung-kontrast`). Stand M3-04 (Branch `umsetzung/m3-04-kontrast`): Regel und Anzeige ergänzt.

Stand-Hinweis (29.12.2026): Die Entscheidung E-17 (Änderung vom 27.12.2026) und E-32 sehen zusätzlich Buttons (Text auf Button-Hintergrund) und Links (Link auf Hintergrund) als Prüfpaare vor, für jedes Template. Dieser Abschnitt beschreibt den Stand mit zwei Paaren. Ob der Code die erweiterten Paare bereits prüft, ist hier nicht belegt. Die Regel pro Template ist offen zur Bestätigung (E-17).

## Was die Prüfung leistet

Beim Speichern der Designwerte eines Vereins prüft das System, wie gut der Text auf den Hintergrundfarben lesbar ist. Grundlage ist WCAG 2.1 (Kontrastverhältnis zwischen 1:1 und 21:1). Die Mindestschwelle für Fließtext ist 4,5:1 (Stufe AA).

Die Prüfung läuft in `web/kern/gestaltung/DesignWerte.php`. Die Berechnung steht in `web/kern/gestaltung/kontrast.php` (reine Funktion, ohne Datenbank). Die Ergebnisse stehen im Rückgabewert `warnungen` von `DesignWerte::pruefe()`.

## Welche Farbpaare geprüft werden

Es werden genau zwei Paare geprüft:

| Paar | Bedeutung |
|---|---|
| Textfarbe gegen Hintergrundfarbe | Fließtext auf der Seite |
| Textfarbe gegen Primärfarbe | Text auf farbigen Flächen in Primärfarbe |

Nicht geprüft werden Akzent-, Sekundär- und Schriftfarben.

Fehlt ein Wert, wird der Standardwert eingesetzt, bevor geprüft wird.

## Regel (E-17; Grundregel bestätigt 27.12.2026, Regel pro Template offen)

- WCAG 2.1 AA: Text mindestens 4,5:1, großer Text mindestens 3:1.
- Großer Text ist in `kontrast.php` hinterlegt, wird aber nicht angewendet, weil es keine Schriftgrößen-Designwerte gibt.
- Die Anzeige rundet kaufmännisch auf zwei Stellen (2,00905 wird 2,01:1). Der Vergleich mit dem Mindestwert erfolgt am ungerundeten Wert.

## Zu geringer Kontrast ist eine Warnung, kein Fehler

- Ein Wert mit zu geringem Kontrast wird **trotzdem gespeichert**.
- Die Prüfung meldet ihn als Warnung, z. B. `Kontrast 2,01:1 liegt unter 4,5:1 (WCAG AA, Fließtext).`
- Fehler entstehen nur bei ungültigen Eingaben (z. B. keine gültige Farbe im Format `#RRGGBB`). Diese werden abgelehnt.
- `DesignSpeicher::speichere()` gibt die Warnungen zurück. Der Adminbereich soll sie anzeigen.

## Bekannte Grenzen

1. **Nur zwei Farbpaare.** Andere Kombinationen werden nicht geprüft.
2. **Anzeige im Adminbereich (M3-04).** Neben den Farben im Formular `web/admin/designwerte.php` stehen die Kontrastwerte und der Mindestwert. Warnungen erscheinen vor und nach dem Speichern als Hinweis. Sie blockieren nicht.
3. **Standardfarben erfüllen AA nicht für Text auf Primärfarbe.** Der Standardtext `#1a1a1a` auf der Primärfarbe `#1f4e79` ergibt 2,01:1. Die Standardfarben sind nicht geändert worden. Das ist eine Entscheidung des Betreibers.

## Beispielwerte

| Text | Hintergrund | Verhältnis | Ergebnis |
|---|---|---|---|
| `#1a1a1a` | `#ffffff` | 17,4:1 | ausreichend |
| `#1a1a1a` | `#1f4e79` | 2,01:1 | Warnung |
| `#767676` | `#ffffff` | 4,54:1 | ausreichend (knapp) |
| `#777777` | `#ffffff` | 4,48:1 | Warnung (knapp) |
