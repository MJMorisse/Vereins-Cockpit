#!/bin/bash
# Tägliche Datenbanksicherung Vereins-Cockpit
# Sollstand. Auf dem Server unter /usr/local/bin/vc-backup.sh
set -euo pipefail
umask 077

DIR=/var/backups/vc
mkdir -p "$DIR"
STAMP=$(date +%F_%H%M)
mysqldump --single-transaction --