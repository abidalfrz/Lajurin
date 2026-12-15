#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Arahkan Apache ke port dinamis dari platform (idempoten saat restart)
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori storage dan cache tersedia
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private/item-photos

# Jalankan migrasi / seeder hanya jika diaktifkan eksplisit lewat env (agar startup Apache < 1 detik)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
fi

if [ "${RUN_DEMO_SEEDER:-false}" = "true" ]; then
  php artisan db:seed --class=DemoSeeder --force
fi

php artisan config:cache

# Pastikan seluruh file hasil cache dan log dapat ditulis oleh Apache (www-data)
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

exec apache2-foreground
