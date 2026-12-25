#!/usr/bin/env sh
set -eu

# Export defaults for Nginx and Supervisor
export PORT="${PORT:-10000}"
export REVERB_SERVER_HOST="${REVERB_SERVER_HOST:-127.0.0.1}"
export REVERB_SERVER_PORT="${REVERB_SERVER_PORT:-8080}"

if [ "${PORT}" = "${REVERB_SERVER_PORT}" ]; then
    echo "[entrypoint] ERROR: PORT (${PORT}) cannot equal internal REVERB_SERVER_PORT (${REVERB_SERVER_PORT})." >&2
    exit 1
fi

# Ensure Laravel writable directories exist with correct permissions
mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# If using SQLite, ensure the database file exists without overwriting existing data
DB_CONN="${DB_CONNECTION:-sqlite}"
if [ "${DB_CONN}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "${SQLITE_PATH}")"
    if [ ! -f "${SQLITE_PATH}" ]; then
        touch "${SQLITE_PATH}"
    fi
    chown www-data:www-data "${SQLITE_PATH}"
    chmod 664 "${SQLITE_PATH}"
fi

# Render Nginx configuration from template using runtime PORT and REVERB_SERVER_PORT
envsubst '${PORT} ${REVERB_SERVER_PORT}' \
    < /etc/nginx/templates/default.conf.template \
    > /etc/nginx/conf.d/default.conf

# Clear stale caches and rebuild Laravel caches when running in production with APP_KEY
php /var/www/html/artisan config:clear --no-interaction >/dev/null 2>&1 || true
php /var/www/html/artisan route:clear --no-interaction >/dev/null 2>&1 || true
php /var/www/html/artisan view:clear --no-interaction >/dev/null 2>&1 || true

if [ "${APP_ENV:-production}" = "production" ] && [ -n "${APP_KEY:-}" ]; then
    php /var/www/html/artisan config:cache --no-interaction
    php /var/www/html/artisan route:cache --no-interaction
    php /var/www/html/artisan view:cache --no-interaction
fi

# Optional non-destructive migrations (disabled by default to avoid unexpected DB changes on boot)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Running non-destructive database migrations..."
    php /var/www/html/artisan migrate --force --no-interaction
fi

echo "[entrypoint] Starting Supervisor (Nginx on 0.0.0.0:${PORT}, Reverb internal on ${REVERB_SERVER_HOST}:${REVERB_SERVER_PORT})"

# Replace shell with supervisord so PID 1 receives SIGTERM/SIGINT directly
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
