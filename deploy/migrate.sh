#!/bin/bash
# Datenbank-Migrationen Vereins-Cockpit (Konzept Abschnitt 8, Punkt 7)
# Läuft nur über die Pipeline. Keine Zugangsdaten in dieser Datei.
# Verbindung über Umgebungsvariablen aus den Pipeline-Geheimnissen:
#   MIGRATE_DB_HOST, MIGRATE_DB_NAME, MIGRATE_DB_USER, MIGRATE_DB_PASS
# Aufruf:  bash deploy/migrate.sh            (wendet offene Migrationen an)
#          bash deploy/migrate.sh --status   (zeigt angewendete Migrationen)
# Wiederholbar: bereits angewendete Dateien werden übersprungen. Eine nachträglich
# geänderte, bereits angewendete Datei führt zum Abbruch (Prüfsumme).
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
  applied_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP)"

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
  # Sperre für Löschen/Entfernen: nur mit Bestätigungsmarker, den der Projektinhaber im PR freigibt
  if grep -qiE '\b(DROP|DELETE|TRUNCATE)\b' "$f"; then
    if ! grep -q '^-- BESTAETIGT-DURCH-PROJEKTINHABER' "$f"; then
      echo "FEHLER: $name enthält DROP/DELETE/TRUNCATE ohne Bestätigung. Abbruch." >&2
      exit 1
    fi
  fi
  echo "wende an: $name"
  db < "$f"
  db -e "INSERT INTO schema_migrations (filename, checksum) VALUES ('$name', '$sum')"
done
echo "Migrationen abgeschlossen."
