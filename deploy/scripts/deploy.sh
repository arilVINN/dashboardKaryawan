#!/usr/bin/env bash
# Deploy aplikasi di server (pull, build, migrasi, restart worker).
#
# Pemakaian:
#   deploy/scripts/deploy.sh
#
# Variabel opsional:
#   COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../employee-dashboard" && pwd)"
cd "$APP_DIR"

export COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml:docker-compose.prod.yml}"

echo "==> Menarik kode terbaru"
git pull --ff-only

if [ "${PULL_IMAGE:-0}" = "1" ]; then
    echo "==> Menarik image dari registry"
    docker compose pull app
else
    echo "==> Build image"
    docker compose build app
fi

echo "==> Menyalakan database"
docker compose up -d --wait db

echo "==> Menjalankan migrasi"
docker compose run --rm app php artisan migrate --force

echo "==> Menyalakan aplikasi"
docker compose up -d --wait

echo "==> Optimasi cache Laravel"
docker compose exec -T app php artisan optimize

echo "==> Restart queue worker agar memakai kode baru"
docker compose exec -T app php artisan queue:restart

echo "==> Status"
docker compose ps

echo "Deploy selesai."
