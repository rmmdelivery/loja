#!/usr/bin/env sh
set -eu

APP_ROLE="${APP_ROLE:-web}"

normalize_bool() {
  printf '%s' "${1:-}" | tr '[:upper:]' '[:lower:]' | tr -d ' \t\r\n'
}

is_truthy() {
  value="$(normalize_bool "${1:-}")"
  case "$value" in
    1|true|yes|on) return 0 ;;
    *) return 1 ;;
  esac
}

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
echo "[railway] APP_ROLE=${APP_ROLE}"
echo "[railway] RUN_MIGRATIONS=${RUN_MIGRATIONS:-<unset>}"
echo "[railway] RUN_SEEDERS_ON_DEPLOY=${RUN_SEEDERS_ON_DEPLOY:-<unset>}"
echo "[railway] DEPLOY_SEEDER_CLASS=${DEPLOY_SEEDER_CLASS:-<unset>}"
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

if is_truthy "${RUN_MIGRATIONS:-true}"; then
  echo "[railway] Rodando migrations..."
  php artisan migrate --force
else
  echo "[railway] Migrations desativadas por RUN_MIGRATIONS=${RUN_MIGRATIONS:-<unset>}"
fi

if is_truthy "${RUN_SEEDERS_ON_DEPLOY:-false}"; then
  SEED_CLASS="${DEPLOY_SEEDER_CLASS:-Database\\Seeders\\DatabaseSeeder}"
  echo "[railway] Rodando seeder do deploy: ${SEED_CLASS}"
  php artisan db:seed --class="$SEED_CLASS" --force
else
  echo "[railway] Seed desativado por RUN_SEEDERS_ON_DEPLOY=${RUN_SEEDERS_ON_DEPLOY:-<unset>}"
fi

PORT="${PORT:-8080}"
echo "[railway] Subindo servidor na porta ${PORT}"
exec php artisan serve --host=0.0.0.0 --port="$PORT"
