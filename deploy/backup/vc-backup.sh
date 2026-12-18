#!/bin/bash
# Taegliche Datenbanksicherung Vereins-Cockpit
# Sollstand. Auf dem Server unter /usr/local/bin/vc-backup.sh, Aufruf per Cron als root.
#
# Sichert beide Datenbanken: vc_app (Produktion) und vc_staging (Test).
#
# Grundsaetze:
#  - Erst in eine .tmp-Datei schreiben, pruefen, dann umbenennen. Eine abgebrochene
#    Sicherung bleibt damit nie als scheinbar gueltige Datei liegen.
#  - Jede Sicherung wird geprueft: Mindestgroesse, gzip-Integritaet.
#  - Am Ende wird kontrolliert, ob die jeweils neueste Sicherung frisch ist.
#  - Exit-Code 1, sobald irgendetwas nicht stimmt. Die Fehlermeldung geht zusaetzlich
#    auf stderr; cron schickt daraus eine Mail an root (MAILTO in /etc/cron.d/vc-backup).
#    Auf dem Testserver ist kein MTA installiert, deshalb wird zusaetzlich eine Statusdatei
#    geschrieben, die die Deploy-Pipeline prueft.
#
# Ueberschreibbar fuer Tests und Sonderfaelle:
#   VC_BACKUP_DIR, VC_BACKUP_KEEP_DAYS, VC_BACKUP_MINDESTGROESSE, VC_BACKUP_STATUS_DIR
#
# Zur Mindestgroesse: Auf dem Testserver sind die Sicherungen derzeit 525 bis 526 Bytes gross,
# weil vc_app noch fast leer ist. 200 Bytes liegt ueber einem leeren gzip-Container (etwa
# 20 Bytes) und unter dem heutigen Ist-Wert. Mit echten Daten waechst die Datei deutlich
# darueber.
set -euo pipefail
umask 077

DIR="${VC_BACKUP_DIR:-/var/backups/vc}"
KEEP_TAGE="${VC_BACKUP_KEEP_DAYS:-14}"
MINDESTGROESSE="${VC_BACKUP_MINDESTGROESSE:-200}"
DATENBANKEN="vc_app vc_staging"
MAX_ALTER_STUNDEN=36

mkdir -p "$DIR"
STAMP=$(date +%F_%H%M)
FEHLER=0

log() {
    echo "$(date '+%F %T') $*"
}

# Statusdatei fuer die Pruefung in der Deploy-Pipeline. Sie liegt bewusst ausserhalb von
# /var/backups/vc, weil dieses Verzeichnis nur fuer root lesbar ist. Inhalt: Datum, Zeit,
# Zustand (OK oder FEHLER), Anzahl der Fehler. Keine Zugangsdaten, keine Dateninhalte.
STATUS_DIR="${VC_BACKUP_STATUS_DIR:-/var/lib/vc-backup}"
STATUS_DATEI="$STATUS_DIR/status"

schreibe_status() {
    mkdir -p "$STATUS_DIR"
    chmod 755 "$STATUS_DIR"
    echo "$(date '+%F %T') $*" > "$STATUS_DATEI"
    chmod 644 "$STATUS_DATEI"
}

# 1. Sicherung je Datenbank
for DB in $DATENBANKEN; do
    ZIEL="$DIR/${DB}_${STAMP}.sql.gz"
    TMP="${ZIEL}.tmp"
    FEHLERTEXT="$DIR/.${DB}.err"
    rm -f "$TMP" "$FEHLERTEXT"

    if ! mysqldump --single-transaction --quick --routines --events "$DB" 2>"$FEHLERTEXT" | gzip -c > "$TMP"; then
        log "FEHLER: Sicherung von $DB abgebrochen."
        [ -s "$FEHLERTEXT" ] && log "  Ursache: $(head -1 "$FEHLERTEXT")"
        rm -f "$TMP" "$FEHLERTEXT"
        FEHLER=1
        continue
    fi
    rm -f "$FEHLERTEXT"

    GROESSE=$(stat -c %s "$TMP" 2>/dev/null || echo 0)
    if [ "$GROESSE" -lt "$MINDESTGROESSE" ]; then
        log "FEHLER: Sicherung von $DB ist zu klein (${GROESSE} Bytes, erwartet mindestens ${MINDESTGROESSE})."
        rm -f "$TMP"
        FEHLER=1
        continue
    fi

    if ! gzip -t "$TMP" 2>/dev/null; then
        log "FEHLER: Sicherung von $DB ist kein gueltiges gzip."
        rm -f "$TMP"
        FEHLER=1
        continue
    fi

    mv "$TMP" "$ZIEL"
    log "OK: $DB gesichert nach $(basename "$ZIEL") (${GROESSE} Bytes)."

    # Aufraeumen nur fuer diese Datenbank, und nur nach erfolgreicher Sicherung
    find "$DIR" -maxdepth 1 -name "${DB}_*.sql.gz" -type f -mtime +"$KEEP_TAGE" -delete || {
        log "FEHLER: Aufraeumen alter Sicherungen fuer $DB fehlgeschlagen."
        FEHLER=1
    }
done

# 2. Kontrolle: existiert ueberhaupt eine Sicherung, und ist sie frisch?
for DB in $DATENBANKEN; do
    NEUESTE=$(ls -1t "$DIR/${DB}_"*.sql.gz 2>/dev/null | head -1 || true)
    if [ -z "$NEUESTE" ]; then
        log "FEHLER: keine Sicherung fuer $DB vorhanden."
        FEHLER=1
        continue
    fi
    ALTER=$(( ($(date +%s) - $(stat -c %Y "$NEUESTE")) / 3600 ))
    if [ "$ALTER" -gt "$MAX_ALTER_STUNDEN" ]; then
        log "FEHLER: neueste Sicherung fuer $DB ist ${ALTER} Stunden alt (Grenze ${MAX_ALTER_STUNDEN})."
        FEHLER=1
    fi
done

if [ "$FEHLER" -ne 0 ]; then
    schreibe_status "FEHLER $FEHLER"
    log "Sicherung mit Fehlern beendet, Einzelheiten oben."
    # stderr erreicht cron, das daraus eine Mail an MAILTO schickt. stdout landet im Logfile.
    echo "vc-backup: Sicherung mit Fehlern beendet, siehe /var/log/vc-backup.log" >&2
    exit 1
fi

schreibe_status "OK"
log "Sicherung vollstaendig."
exit 0
