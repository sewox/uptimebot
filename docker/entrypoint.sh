#!/bin/sh
set -eu

cd /app

mkdir -p \
    bootstrap/cache \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

chown -R www-data:www-data bootstrap/cache storage

# Yüklenen logoların /storage altından sunulması için sembolik bağ gerekli.
php artisan storage:link --force >/dev/null 2>&1 || true

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    attempt=1

    until su-exec www-data php artisan migrate --force --no-interaction; do
        if [ "$attempt" -ge 30 ]; then
            echo "Veritabanı migration işlemi başarısız oldu." >&2
            exit 1
        fi

        attempt=$((attempt + 1))
        sleep 2
    done
fi

if [ "${RUN_SEED:-false}" = "true" ]; then
    su-exec www-data php artisan db:seed --force --no-interaction
fi

exec su-exec www-data "$@"
