#!/usr/bin/env bash
# Backup harian: dump PostgreSQL + arsip folder storage.
#
# Pemakaian:
#   deploy/scripts/backup.sh
#
# Variabel opsional:
#   BACKUP_DIR=/var/backups/dashboard
#   COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml
#
# Simpan hasil backup di luar server ini (object storage / mesin lain).
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../employee-dashboard" && pwd)"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/dashboard}"
STAMP="$(date +%Y%m%d-%H%M%S)"

cd "$APP_DIR"
export COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml:docker-compose.prod.yml}"

mkdir -p "$BACKUP_DIR"

echo "==> Dump database"
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' \
    > "$BACKUP_DIR/db-$STAMP.dump"

echo "==> Arsip storage"
docker compose exec -T app tar czf - -C /var/www/html/storage . \
    > "$BACKUP_DIR/storage-$STAMP.tgz"

# Simpan 30 hari terakhir.
find "$BACKUP_DIR" -type f -mtime +30 -delete

echo "Backup selesai:"
echo "  $BACKUP_DIR/db-$STAMP.dump"
echo "  $BACKUP_DIR/storage-$STAMP.tgz"
echo
echo "Langkah berikutnya (disarankan): salin ke object storage, misalnya"
echo "  rclone copy \"$BACKUP_DIR\" r2:dashboard-backup/prod"
