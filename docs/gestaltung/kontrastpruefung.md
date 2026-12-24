# Kontrastprüfung der Farben

Status: Beschreibung des Stands aus Pull Request #8 (Branch `umsetzung/gestaltung-kontrast`).

## Was die Prüfung leistet

Beim Speichern der Designwerte eines Vereins prüft das System, wie gut der Text auf den Hintergrundfarben lesbar ist. Grundlage ist WCAG 2.1 (Kontrastverhältnis zwischen 1:1 und 21:1). Die Mindestschwelle für Fließtext ist 4,5:1 (Stufe AA).

Die Prüfung läuft im Code in `web/kern/gestaltung/DesignWerte.php`. Die Ergebnisse stehen im Rückgabewert `warnungen` von `DesignWerte::pruefe()`.

## Welche Farbpaare geprüft werden

Es werden genau zwei Paare geprüft:

| Paar | Bedeutung |
|---|---|
| Textfarbe gegen Hintergrundfarbe | Fließtext auf der Seite |
| Textfarbe gegen Primärfarbe | Text auf farbigen Flächen in Primärfarbe |

Nicht geprüft werden Akzent-, Sekundär- und Schriftfarben.

Fehlt ein Wert, wird der Standardwert eingesetzt, bevor geprüft wird.

## Zu geringer Kontrast ist eine Warnung, kein Fehler

- Ein Wert mit zu geringem Kontrast wird **trotzdem gespeichert**.
- Die Prüfung meldet ihn als Warnung, z. B. `Kontrast 2,01:1 liegt unter 4,5:1 (WCAG AA, Fließtext).`
- Fehler entstehen nur bei ungültigen Eingaben (z. B. keine gültige Farbe im Format `#RRGGBB`). Diese werden abgelehnt.
- `DesignSpeicher::speichere()` gibt die Warnungen zurück. Der Adminbereich soll sie anzeigen.

## Bekannte Grenzen

1. **Nur zwei Farbpaare.** Andere Kombinationen werden nicht geprüft.
2. **Keine Anzeige vorhanden.** Die Warnungen werden vom Code zurückgegeben, aber noch nicht im Adminbereich angezeigt. Ein Verein sieht sie derzeit nicht.
3. **Standardfarben erfüllen AA nicht für Text auf Primärfarbe.** Der Standardtext `#1a1a1a` auf der Primärfarbe `#1f4e79` ergibt 2,01:1. Die Standardfarben sind nicht geändert worden. Das ist eine Entscheidung des Betreibers.

## Beispielwerte

| Text | Hintergrund | Verhältnis | Ergebnis |
|---|---|---|---|
| `#1a1a1a` | `#ffffff` | 17,4:1 | ausreichend |
| `#1a1a1a` | `#1f4e79` | 2,01:1 | Warnung |
| `#767676` | `#ffffff` | 4,54:1 | ausreichend (knapp) |
| `#777777` | `#ffffff` | 4,48:1 | Warnung (knapp) |
