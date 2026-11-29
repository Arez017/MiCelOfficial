#!/bin/sh
# Arranque en Render: ajusta el puerto, prepara Laravel y abre Apache.
set -e

PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Archivo de Firebase subido como «Secret File» en Render
if [ -f /etc/secrets/firebase-micel.json ] && [ -z "$FCM_CREDENTIALS" ]; then
  export FCM_CREDENTIALS=/etc/secrets/firebase-micel.json
fi

php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
