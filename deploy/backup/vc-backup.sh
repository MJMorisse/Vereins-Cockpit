#!/bin/bash
# Tägliche Datenbanksicherung Vereins-Cockpit
# Sollstand. Auf dem Server unter /usr/local/bin/vc-backup.sh
set -euo pipefail
umask 077

DIR=/var/backups/vc
mkdir -p "$DIR"
STAMP=$(date +%F_%H%M)
mysqldump --single-transaction --routines --events vc_app | gzip > "$DIR/vc_app_$STAMP.sql.gz"
find "$DIR" -name 'vc_app_*.sql.gz' -mtime +14 -delete
