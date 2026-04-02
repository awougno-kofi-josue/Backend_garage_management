#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"
export PORT

envsubst '${PORT}' < /etc/apache2/sites-available/000-default.conf.template > /etc/apache2/sites-available/000-default.conf
printf 'Listen %s\n' "$PORT" > /etc/apache2/ports.conf

php artisan key:generate --force --no-interaction || true
php artisan storage:link || true

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force
  if [ "${RUN_SEEDER:-true}" = "true" ]; then
    php artisan db:seed --force
  fi
fi

php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

exec apache2-foreground
