#!/usr/bin/env sh
set -eu

APP_ROLE="${APP_ROLE:-web}"

if php -m | grep -qi '^gd$'; then
  echo "[railway] GD extension: OK"
else
  echo "[railway] GD extension: MISSING"
fi

if php -r "exit(function_exists('imagewebp') ? 0 : 1);"; then
  echo "[railway] imagewebp(): OK"
else
  echo "[railway] imagewebp(): MISSING"
fi

if [ "$APP_ROLE" = "worker" ]; then
  echo "[railway] Limpando caches (worker)..."
  php artisan config:clear
  php artisan cache:clear
  php artisan route:clear
  php artisan view:clear

  echo "[railway] Sinalizando restart de fila para matar workers antigos..."
  php artisan queue:restart

  echo "[railway] Iniciando worker de fila..."
  QUEUE_NAME="${QUEUE_NAME:-payments,default}"
  QUEUE_SLEEP="${QUEUE_SLEEP:-1}"
  QUEUE_TRIES="${QUEUE_TRIES:-3}"
  QUEUE_TIMEOUT="${QUEUE_TIMEOUT:-120}"
  QUEUE_MEMORY="${QUEUE_MEMORY:-256}"

  exec php artisan queue:work \
    --queue="$QUEUE_NAME" \
    --sleep="$QUEUE_SLEEP" \
    --tries="$QUEUE_TRIES" \
    --timeout="$QUEUE_TIMEOUT" \
    --memory="$QUEUE_MEMORY"
fi

if [ "$APP_ROLE" = "scheduler" ]; then
  echo "[railway] Limpando caches (scheduler)..."
  php artisan config:clear
  php artisan cache:clear
  php artisan route:clear
  php artisan view:clear

  echo "[railway] Iniciando scheduler..."
  exec php artisan schedule:work
fi

echo "[railway] Iniciando aplicação web..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  echo "[railway] Rodando migrations..."
  php artisan migrate --force
fi

if [ "${RUN_SEEDERS_ON_DEPLOY:-false}" = "true" ]; then
  SEED_CLASS="${DEPLOY_SEEDER_CLASS:-Database\\Seeders\\DatabaseSeeder}"
  echo "[railway] Rodando seeder do deploy: ${SEED_CLASS}"
  php artisan db:seed --class="$SEED_CLASS" --force
fi

PORT="${PORT:-8080}"
echo "[railway] Subindo servidor na porta ${PORT}"
exec php artisan serve --host=0.0.0.0 --port="$PORT"
