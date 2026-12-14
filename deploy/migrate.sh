#!/bin/bash
# Datenbank-Migrationen Vereins-Cockpit (Konzept Abschnitt 8, Punkt 7)
# Läuft nur über die Pipeline. Keine Zugangsdaten in dieser Datei.
# Verbindung über Umgebungsvariablen aus den Pipeline-Geheimnissen:
#   MIGRATE_DB_HOST, MIGRATE_DB_NAME, MIGRATE_DB_USER, MIGRATE_DB_PASS
# Freigabe für Löschoperationen (DROP/DELETE/TRUNCATE) über die Pipeline-Variable:
#   MIGRATE_ERLAUBE_LOESCHEN=ja   (setzt nur der Projektinhaber in der GitHub-Umgebung)
# Aufruf:  bash deploy/migrate.sh            (wendet offene Migrationen an)
#          bash deploy/migrate.sh --status   (zeigt angewendete Migrationen)
# Wiederholbar: bereits angewendete Dateien werden übersprungen. Eine nachträglich
# geänderte, bereits angewendete Datei führt zum Abbruch (Prüfsumme).
# Status je Datei in schema_migrations.status: "laeuft" (vor dem Anwenden gesetzt),
# "fehlgeschlagen" (Fehler beim Anwenden), "ok" (erfolgreich angewendet).
# Existiert ein Eintrag mit anderem Status als "ok", bricht das Skript ab
# ("manuell prüfen"). Es gibt bewusst keinen stillen Wiederlauf.
set -euo pipefail
umask 077

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIR="$ROOT/db/migrations"
: "${MIGRATE_DB_HOST:?MIGRATE_DB_HOST fehlt}"
: "${MIGRATE_DB_NAME:?MIGRATE_DB_NAME fehlt}"
: "${MIGRATE_DB_USER:?MIGRATE_DB_USER fehlt}"
: "${MIGRATE_DB_PASS:?MIGRATE_DB_PASS fehlt}"

db() {
  MYSQL_PWD="$MIGRATE_DB_PASS" mysql --host="$MIGRATE_DB_HOST" --user="$MIGRATE_DB_USER" \
    --database="$MIGRATE_DB_NAME" --batch --skip-column-names "$@"
}

# Verfolgungstabelle anlegen (nur falls nicht vorhanden)
db -e "CREATE TABLE IF NOT EXISTS schema_migrations (
  filename   VARCHAR(255) NOT NULL PRIMARY KEY,
  checksum   CHAR(64)     NOT NULL,
  status     VARCHAR(16)  NOT NULL DEFAULT 'ok',
  applied_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP)"

# Bestehende Tabelle ohne status-Spalte (ältere Version) nachrüsten.
# Bestehende Zeilen gelten als angewendet und erhalten daher den Status 'ok'.
# Prüfung über information_schema, da ADD COLUMN IF NOT EXISTS nicht in allen MySQL-Versionen gilt.
spalte_vorhanden="$(db -e "SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations' AND COLUMN_NAME = 'status'")"
if [ "$spalte_vorhanden" = "0" ]; then
  db -e "ALTER TABLE schema_migrations ADD COLUMN status VARCHAR(16) NOT NULL DEFAULT 'ok'"
fi

# Start-Prüfung: Einträge mit Status ungleich "ok" (z. B. "laeuft" nach Abbruch,
# "fehlgeschlagen") stoppen das Skript, bevor Dateien angefasst werden.
haengend="$(db -e "SELECT CONCAT(filename, ' (', status, ')') FROM schema_migrations
  WHERE status <> 'ok' ORDER BY filename")"
if [ -n "$haengend" ]; then
  echo "FEHLER: Migrationen mit unklarem Status gefunden. manuell prüfen. Abbruch, es wurde keine Datei angefasst." >&2
  echo "$haengend" >&2
  echo "Nach manueller Prüfung (DB-Stand kontrollieren, Eintrag korrigieren oder entfernen) kann der Lauf erneut gestartet werden." >&2
  exit 1
fi

if [ "${1:-}" = "--status" ]; then
  db -e "SELECT filename, applied_at FROM schema_migrations ORDER BY filename"
  exit 0
fi

shopt -s nullglob
files=("$DIR"/*.sql)
if [ ${#files[@]} -eq 0 ]; then
  echo "Keine Migrationsdateien in db/migrations/. Nichts zu tun."
  exit 0
fi

for f in "${files[@]}"; do
  name="$(basename "$f")"
  if ! [[ "$name" =~ ^[0-9]{4}_[a-z0-9_]+\.sql$ ]]; then
    echo "FEHLER: ungültiger Dateiname: $name (erwartet z. B. 0001_name.sql)" >&2
    exit 1
  fi
  sum="$(sha256sum "$f" | cut -d' ' -f1)"
  applied="$(db -e "SELECT checksum FROM schema_migrations WHERE filename='$name'")"
  if [ -n "$applied" ]; then
    if [ "$applied" != "$sum" ]; then
      echo "FEHLER: $name wurde nach der Anwendung verändert. Abbruch." >&2
      exit 1
    fi
    echo "bereits angewendet: $name"
    continue
  fi
  # Löschschutz (Konzept Abschnitt 8): DROP/DELETE/TRUNCATE laufen nur mit BEIDEN Bedingungen:
  # (a) Bestätigungsmarker in der Datei, der vom Projektinhaber im PR freigegeben wird, UND
  # (b) Pipeline-Variable MIGRATE_ERLAUBE_LOESCHEN="ja", die nur der Projektinhaber
  #     in der GitHub-Umgebung setzt. Der Marker allein reicht nicht, weil ihn ein Agent setzen könnte.
  if grep -qiE '\b(DROP|DELETE|TRUNCATE)\b' "$f"; then
    if ! grep -q '^-- BESTAETIGT-DURCH-PROJEKTINHABER' "$f"; then
      echo "FEHLER: $name enthält DROP/DELETE/TRUNCATE ohne Marker '-- BESTAETIGT-DURCH-PROJEKTINHABER'. Abbruch." >&2
      exit 1
    fi
    if [ "${MIGRATE_ERLAUBE_LOESCHEN:-}" != "ja" ]; then
      echo "FEHLER: $name enthält DROP/DELETE/TRUNCATE. Der Marker ist gesetzt, aber die Pipeline-Variable MIGRATE_ERLAUBE_LOESCHEN ist nicht auf 'ja' gesetzt. Abbruch, nichts angewendet. Die Variable setzt nur der Projektinhaber in der GitHub-Umgebung." >&2
      exit 1
    fi
  fi
  # Vor dem Anwenden Eintrag mit Status "laeuft" anlegen. Bricht das Skript danach ab
  # (Abbruch, Verbindungsverlust), bleibt der Eintrag stehen und der nächste Lauf verlangt eine manuelle Prüfung.
  echo "markiere als laeuft: $name"
  db -e "INSERT INTO schema_migrations (filename, checksum, status) VALUES ('$name', '$sum', 'laeuft')"
  echo "wende an: $name"
  # Datei in einer Transaktion ausführen. ACHTUNG: MySQL/MariaDB committen DDL-Anweisungen
  # (CREATE, ALTER, DROP, TRUNCATE) implizit. Die Transaktion schützt daher nur DML.
  # Bei einem Fehler mitten in der Datei kann ein Teilzustand bleiben. Deshalb der Status "fehlgeschlagen".
  if ! { echo 'START TRANSACTION;'; cat "$f"; echo; echo 'COMMIT;'; } | db; then
    db -e "UPDATE schema_migrations SET status='fehlgeschlagen' WHERE filename='$name'" \
      || echo "WARNUNG: Status für $name konnte nicht auf 'fehlgeschlagen' gesetzt werden. Er bleibt 'laeuft'." >&2
    echo "FEHLER: $name ist fehlgeschlagen. Status 'fehlgeschlagen' gesetzt. manuell prüfen (Teilzustand möglich, DDL committet implizit). Abbruch." >&2
    exit 1
  fi
  db -e "UPDATE schema_migrations SET status='ok' WHERE filename='$name'"
done
echo "Migrationen abgeschlossen."
