#!/bin/sh
# Entrypoint bersama untuk container app (php-fpm), web (nginx), queue, dan scheduler.
set -e

cd /var/www/html

# Volume `storage` dibuat kosong oleh Docker; siapkan struktur yang dibutuhkan Laravel.
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Symlink public/storage sudah dibuat saat build; pastikan tetap ada.
if [ ! -e public/storage ]; then
    php artisan storage:link >/dev/null 2>&1 || true
fi

case "$1" in
    php-fpm|nginx)
        # Master process perlu root: php-fpm menurunkan worker ke www-data,
        # nginx perlu bind port 80.
        exec "$@"
        ;;
    *)
        # Perintah artisan (migrate, queue:work, schedule:work) dijalankan
        # sebagai www-data agar file yang dibuat tetap bisa ditulis web server.
        exec gosu www-data "$@"
        ;;
esac
