# Befund P1-01: Auslieferung von core/, module/ und base-modul/

Asana-Aufgabe: P1-01 [Pipeline] Auslieferung pruefen (GID 1221612327042181)
Basis: Branch `staging`. Stand der Pruefung: Repository-Stand `staging` (Commit 7f669cf).

## Ergebnis

Die Ordner `core/`, `module/` und `base-modul/` werden zur Laufzeit **nicht** benoetigt. Sie bleiben aus der Auslieferung ausgenommen. Eine Aenderung an `deploy-staging.yml` oder `deploy.yml` ist nicht noetig.

## Pruefung

**Pruefumfang (Korrekturrunde 1):** Die Dateiliste unter `web/` wurde auf Branch `umsetzung/1221612327042181-auslieferung-pruefen` rekursiv gelesen. Sie umfasst 25 Dateien: 11 unter `web/admin/`, 3 unter `web/basis/`, 5 unter `web/kern/`, 6 direkt unter `web/`. Den Inhalt dieser Dateien habe ich in Korrekturrunde 1 **nicht** erneut durchsucht. Die Suchtabelle und die Fundstellen unten stammen aus der urspruenglichen Pruefung. Sie sind in Korrekturrunde 1 nicht erneut belegt und gelten nur fuer die urspruenglich geprueften Dateien.

**Suchweg (urspruenglich):** Suche nach den Begriffen `core/`, `module/` und `base-modul` in den Dateien unter `web/`.

| Suchbegriff | Treffer in `web/` (urspruengliche Pruefung, nicht erneut belegt) |
|---|---|
| `core/` | keiner |
| `module/` | keiner |
| `base-modul` | keiner |

Nach der Dateiliste liegt der Webcode unter `web/`. Die Verweise laufen nach der urspruenglichen Pruefung relativ innerhalb von `web/`:

- `web/index.php`, `web/aktuelles.php`, `web/kontakt.php`, `web/impressum.php`, `web/datenschutz.php`: `require_once __DIR__ . '/basis/vorlage.php'` und `basis/seiten.php` (Fundstelle: jeweils erste Zeilen nach `declare`).
- `web/basis/vorlage.php`, `web/basis/seiten.php`: `require_once __DIR__ . '/../kern/vereinsdaten.php'` bzw. `../kern/aktuelles.php`, `../kern/seitentexte.php`.
- `web/admin/*.php`: `require_once __DIR__ . '/anmeldung_lib.php'`, `'/../kern/...'` (z. B. `web/admin/anmeldung_lib.php`: `'/../kern/admin_passwort.php'`).
- `web/logo_anzeigen.php`: `require_once __DIR__ . '/kern/logo.php'`.
- `web/kern/logo.php`: Upload-Ordner `dirname(__DIR__, 2) . '/uploads'` liegt ausserhalb des Webroots. Das ist kein Bezug zu `core/`.

## Einordnung der Ordner

- **`core/`**: enthaelt nur `core/Gestaltung/` (CssVariablen.php, DesignWerte.php, schema.sql, templates/stil.php). Laut `docs/KONZEPT.md`, Abschnitt 9, ist die Gestaltung Phase 2. Der Code wird nicht weiterentwickelt und ist in Phase 1 nicht in Benutzung. Eine Auslieferung ist erst bei Beginn von Phase 2 noetig.
- **`module/`**: nur `.gitkeep`. Keine Dateien.
- **`base-modul/`**: nur `.gitkeep`. Keine Dateien. Der Begriff Basis-Modul in `KONZEPT.md`, Abschnitt 4, meint `web/basis/`, nicht den Ordner `base-modul/`. Beleg: `docs/KONZEPT.md`, Abschnitt 4, Zeile „Herkunft „Basis-Modul“ (`web/basis/`)“.

## Offene Punkte

1. Bei Beginn von Phase 2 (Designwerte pro Verein) ist zu entscheiden, wo `core/Gestaltung/` liegt und wie es ausgeliefert wird. Dazu braucht es einen eigenen Auftrag und ggf. eine Workflow-Aenderung. Diese Entscheidung trifft der Projektinhaber. Laut `docs/KONZEPT.md`, Abschnitt 9 (Eintrag „Designwerte sind Phase 2“), kommt die Schema-Datei bei Wiederaufnahme nach `db/migrations/`.
2. Bei einem neuen Verweis aus `web/` auf `core/`, `module/` oder `base-modul/` muss dieser Befund neu geprueft werden. Ohne Verweis bleibt er gueltig.
3. Die inhaltliche Suche in `web/` ist in Korrekturrunde 1 nicht erneut durchgefuehrt. Sie ist vor einer Freigabe der Befund-Aussage nachzuholen.

## Hinweis

Dieses Dokument ist ein Befund. Es aendert keine Auslieferung und keine Produktionsfreigabe.
