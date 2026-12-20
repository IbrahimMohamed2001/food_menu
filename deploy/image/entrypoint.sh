#!/bin/sh
# Starts every container of the application image.
#
# Each container caches the configuration, routes, views and events first. The web server also
# waits for the database and runs the migrations before it serves: PostgreSQL rolls back a
# migration that fails, and the web server then does not start (PLAN.md §17.2, M10).
set -eu

php artisan optimize --no-interaction > /dev/null

if [ "${1:-}" = "frankenphp" ]; then
    attempts=0
    until pg_isready --quiet --host="${DB_HOST}" --port="${DB_PORT:-5432}" --username="${DB_USERNAME}"; do
        attempts=$((attempts + 1))
        if [ "$attempts" -ge 60 ]; then
            echo "The database did not answer within a minute." >&2
            exit 1
        fi
        sleep 1
    done

    php artisan migrate --force --no-interaction
fi

exec "$@"
