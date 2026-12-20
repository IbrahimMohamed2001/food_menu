# syntax=docker/dockerfile:1

# The application image of the installation package (M10, PLAN.md §17.2).
#
# PHP 8.5 with FrankenPHP's web server, the code with its production dependencies, and PostgreSQL
# 18's client tools for the backups. The same image runs the web server and the scheduler. Build it
# from the repository root:
#
#   docker build -f deploy/Dockerfile --build-arg APP_VERSION=1.0.0 -t food-menu:1.0.0 .

# Composer's packages are the same on every CPU type, so they are installed on the build machine's
# own platform, and an arm64 image never runs Composer under emulation.
#
# There is no Vite build: the admin panel ships its own assets, and no page that production serves
# uses resources/css or resources/js. Add a Node stage here when one does.
FROM --platform=$BUILDPLATFORM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
COPY app-modules app-modules

# The extensions are checked in the final image, which has them.
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
    --no-scripts --no-autoloader --ignore-platform-reqs

FROM dunglas/frankenphp:1-php8.5 AS app

ARG APP_VERSION=dev
ARG IMAGE_NAME=ghcr.io/ibrahimmohamed2001/food_menu

# PostgreSQL's own client tools, in the server's major version, for pg_dump and pg_restore.
# curl is for the health check.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl gnupg \
    && install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc https://www.postgresql.org/media/keys/ACCC4CF8.asc \
    && . /etc/os-release \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${VERSION_CODENAME}-pgdg main" > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-18 \
    && apt-get purge -y --auto-remove gnupg \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions intl pcntl pdo_pgsql zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY deploy/image/php.ini "$PHP_INI_DIR/conf.d/zz-food-menu.ini"
COPY deploy/image/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 deploy/image/entrypoint.sh /usr/local/bin/food-menu-entrypoint

WORKDIR /app

COPY . .
COPY --from=vendor /app/vendor vendor
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# The autoloader and Laravel's package manifest are built here, and Filament publishes its assets.
# The storage folders are created empty: the volumes of the installation package hold the data.
RUN mkdir -p storage/app/public storage/app/private storage/backups \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer check-platform-reqs --no-dev \
    && composer dump-autoload --no-dev --optimize \
    && rm /usr/local/bin/composer \
    && php artisan storage:link --no-interaction \
    && printf 'FOOD_MENU_IMAGE=%s\nFOOD_MENU_VERSION=%s\n' "$IMAGE_NAME" "$APP_VERSION" > deploy/package/package.env \
    && chown -R www-data:www-data storage bootstrap/cache /config /data

ENV APP_VERSION=${APP_VERSION}

USER www-data

EXPOSE 8080

ENTRYPOINT ["food-menu-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
