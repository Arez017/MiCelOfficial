#!/bin/sh
# Arranque en Render: ajusta el puerto, prepara Laravel y abre Apache.
set -e

PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Archivo de Firebase subido como «Secret File» en Render. Render lo deja legible
# solo para root y PHP (Apache) corre como www-data: se copia a storage/app (fuera
# de public/, no se puede descargar) con permisos solo para www-data.
if [ -f /etc/secrets/firebase-micel.json ] && [ -z "$FCM_CREDENTIALS" ]; then
  install -m 600 -o www-data -g www-data /etc/secrets/firebase-micel.json /var/www/html/storage/app/firebase-micel.json
  export FCM_CREDENTIALS=/var/www/html/storage/app/firebase-micel.json
fi

php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
