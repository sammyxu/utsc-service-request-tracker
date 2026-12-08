# The Docker quick start, for reviewers without PHP 8.3: a local demo image, not
# a production image. docker compose up --build builds it, and compose.yaml
# publishes the app on 127.0.0.1:8000 and keeps the SQLite database and the app
# key on the app-data volume. Both base images are pinned by digest, each on its
# own FROM line, so that Dependabot can move the digests. The stages have names
# that no image has, so that FROM php-base is never read as an image.

FROM composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer-binary

FROM php:8.3-cli-bookworm@sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8 AS php-base

# PHP's production settings (display_errors off), plus the two that 05 Security
# and Privacy Design names: expose_php = Off, so PHP never sends X-Powered-By
# (SD-15), and zend.exception_ignore_args = On, so stack traces hold no argument
# values (SD-21). The image already has every extension the app needs: Argon2id,
# sodium, pdo_sqlite, mbstring, openssl, ctype, dom, fileinfo, tokenizer, xml
# and xmlwriter; composer install below stops if one is missing.
RUN set -eux; \
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    printf '%s\n' 'expose_php = Off' 'zend.exception_ignore_args = On' \
        > "$PHP_INI_DIR/conf.d/zz-service-request-tracker.ini"

# The build stage installs the locked dependencies, the dev ones included,
# because the test suite runs in the container too.
FROM php-base AS build

# Composer unpacks the packages' zip archives with unzip.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends unzip; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer-binary /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

# The dependencies first, so that a change to the code reuses this layer.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY . .

# The autoloader, then Composer's post-autoload-dump scripts (package:discover).
# Nothing else is cached: the app reads its .env when the container starts.
RUN set -eux; \
    composer dump-autoload --no-interaction --optimize; \
    chmod 0755 docker/entrypoint.sh

# The runtime stage has no Composer and no unzip. The code belongs to root and
# is read-only to the app's user, which writes only to storage, bootstrap/cache,
# the test tools' .temp folders in vendor and DATA_DIR. compose.yaml mounts the
# app-data volume there, and a new volume takes the folder's owner and mode, so
# the user can write the database and the .env there.
FROM php-base

ARG APP_UID=10001

# The folder that compose.yaml mounts the app-data volume on, which
# docker/entrypoint.sh reads from here.
ENV DATA_DIR=/data

RUN set -eux; \
    groupadd --gid "$APP_UID" app; \
    useradd --uid "$APP_UID" --gid app --create-home --shell /usr/sbin/nologin app; \
    install -d -o app -g app -m 0700 "$DATA_DIR"

WORKDIR /app

COPY --from=build /app /app

# /app/.env is a link to the .env that docker/entrypoint.sh keeps on the volume.
# Pest keeps its result cache in its .temp folder: the package ships the folder,
# and mkdir makes sure of it.
RUN set -eux; \
    ln -s "$DATA_DIR/.env" .env; \
    mkdir -p vendor/pestphp/pest/.temp; \
    chown -R app:app storage bootstrap/cache; \
    find vendor -type d -name .temp -prune -exec chown -R app:app {} +

USER ${APP_UID}:${APP_UID}

EXPOSE 8000

ENTRYPOINT ["/app/docker/entrypoint.sh"]

# 0.0.0.0 inside the container only: compose.yaml publishes the port on 127.0.0.1.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
