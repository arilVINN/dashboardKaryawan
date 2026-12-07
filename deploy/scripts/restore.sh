#!/usr/bin/env bash
# Restore database (dan opsional storage) dari hasil backup.
#
# Pemakaian:
#   deploy/scripts/restore.sh --yes /var/backups/dashboard/db-YYYYmmdd-HHMMSS.dump [storage-*.tgz]
#
# PERINGATAN: perintah ini menimpa database yang sedang dipakai.
set -euo pipefail

if [ "${1:-}" != "--yes" ]; then
    echo "Pemakaian: $0 --yes <db.dump> [storage.tgz]" >&2
    echo "Tambahkan --yes jika benar-benar yakin." >&2
    exit 1
fi

DUMP="${2:-}"
STORAGE="${3:-}"

if [ -z "$DUMP" ] || [ ! -f "$DUMP" ]; then
    echo "File dump tidak ditemukan: ${DUMP:-<kosong>}" >&2
    exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../employee-dashboard" && pwd)"
cd "$APP_DIR"
export COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml:docker-compose.prod.yml}"

echo "==> Menghentikan aplikasi"
docker compose stop web queue scheduler app || true

echo "==> Menyalakan database"
docker compose up -d --wait db

echo "==> Restore database"
docker compose exec -T db sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists --no-owner' \
    < "$DUMP"

if [ -n "$STORAGE" ] && [ -f "$STORAGE" ]; then
    echo "==> Restore storage"
    docker compose run --rm --no-deps --entrypoint tar app xzf - -C /var/www/html/storage \
        < "$STORAGE"
fi

echo "==> Menyalakan aplikasi"
docker compose up -d --wait

echo "Restore selesai. Periksa aplikasi dan log:"
echo "  docker compose logs --tail=100 app web"
