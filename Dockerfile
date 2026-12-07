# The Docker quick start, for reviewers without PHP 8.3: a local demo image, not
# a production image. docker compose up --build builds it and serves the app at
# http://localhost:8000; compose.yaml keeps the database and the app key on the
# app-data volume. Both base images are pinned by digest, and each has a FROM
# line so that Dependabot can update it.

FROM composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer-image

FROM php:8.3-cli-bookworm@sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8 AS base

# PHP's production settings, plus the two that 05 Security and Privacy Design
# names: expose_php=Off, so PHP never sends X-Powered-By (SD-15), and
# zend.exception_ignore_args=On, so stack traces hold no argument values
# (SD-21). The image already has everything else the app needs: Argon2id,
# sodium, pdo_sqlite, mbstring, openssl, dom, xml, xmlwriter, ctype, fileinfo
# and tokenizer.
RUN set -eux; \
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    printf '%s\n' 'expose_php = Off' 'zend.exception_ignore_args = On' \
        > "$PHP_INI_DIR/conf.d/zz-service-request-tracker.ini"; \
    php -r 'exit(defined("PASSWORD_ARGON2ID") ? 0 : 1);'

# Build stage: Composer installs the locked dependencies, the dev ones too,
# because the test suite runs in the container as well.
FROM base AS build

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends unzip; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer-image /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

WORKDIR /app

# Dependencies first, so that a code change does not reinstall them.
COPY composer.json composer.lock ./
RUN set -eux; \
    composer check-platform-reqs --lock; \
    composer install --prefer-dist --no-progress --no-scripts --no-autoloader

COPY . .

# The autoloader, then package:discover (Composer's post-autoload-dump scripts).
# No config, route or view cache: the .env is read when the container starts.
RUN set -eux; \
    mkdir -p bootstrap/cache storage/app/private storage/app/public \
        storage/framework/cache/data storage/framework/sessions \
        storage/framework/testing storage/framework/views storage/logs \
        vendor/pestphp/pest/.temp; \
    composer dump-autoload --optimize; \
    chmod 0755 docker/entrypoint.sh

# Runtime stage, with no Composer and no unzip. The code belongs to root and is
# read-only to the app, which runs as uid 10001 and writes only to the folders
# below and to /data, where compose.yaml mounts the app-data volume.
FROM base

RUN set -eux; \
    groupadd --gid 10001 app; \
    useradd --uid 10001 --gid 10001 --create-home --shell /usr/sbin/nologin app; \
    install -d -o 10001 -g 10001 -m 0700 /data

WORKDIR /app

COPY --from=build /app /app

# /app/.env points to the .env on the volume, which the entrypoint creates on
# first start. Pest, its plugins and Collision keep their caches in .temp
# folders inside their packages.
RUN set -eux; \
    ln -s /data/.env /app/.env; \
    chown -R 10001:10001 storage bootstrap/cache; \
    find vendor -type d -name .temp -prune -exec chown -R 10001:10001 {} +

USER 10001:10001

EXPOSE 8000

ENTRYPOINT ["/app/docker/entrypoint.sh"]

# --host=0.0.0.0 inside the container only: compose.yaml publishes the port on
# 127.0.0.1. --no-reload hands the container's environment to the server.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
