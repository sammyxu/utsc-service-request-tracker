#!/bin/sh
# Starts the local demo container (see the Dockerfile; not a production image).
#
# The .env, and so the app key, lives on the app-data volume at /data, beside
# the SQLite database, so both survive docker compose down and are removed by
# docker compose down -v. On every start this script makes sure the .env has a
# key, migrates, seeds the demo data once, then runs the command it was given:
# php artisan serve by default, or the one after docker compose run --rm app.
#
# Settings stay in the .env, never in the container's environment: a container
# variable would beat the ones phpunit.xml sets, and php artisan test would no
# longer use in-memory SQLite.
set -eu

# Files this script and the server create are readable by the app user only.
umask 077

cd /app

data=/data
env_file="$data/.env"
database="$data/database.sqlite"
seeded="$data/.demo-seeded"

if [ ! -w "$data" ]; then
    echo "entrypoint: $data is not writable by uid $(id -u); remove the volume with docker compose down -v and start again." >&2
    exit 1
fi

# First start: the .env comes from .env.example, with the database on the volume.
if [ ! -f "$env_file" ]; then
    grep -v '^DB_DATABASE=' .env.example > "$env_file.new"
    printf '\nDB_DATABASE=%s\n' "$database" >> "$env_file.new"
    mv "$env_file.new" "$env_file"
    echo "entrypoint: created the .env on the app-data volume."
fi

# True when the .env holds an APP_KEY value, read the way Laravel reads it.
# shellcheck disable=SC2016 # The single quotes hold PHP code, not shell.
env_file_has_key() {
    php -r '
        require "vendor/autoload.php";
        $settings = Dotenv\Dotenv::parse((string) file_get_contents($argv[1]));
        exit(($settings["APP_KEY"] ?? "") === "" ? 1 : 0);
    ' "$env_file"
}

# A new app key on first start, unless the container was given one. key:generate
# writes it into the .env and prints only a confirmation, never the key.
if [ -z "${APP_KEY:-}" ] && ! env_file_has_key; then
    php artisan key:generate --no-interaction
    if ! env_file_has_key; then
        echo "entrypoint: could not write an app key to the .env on the app-data volume." >&2
        exit 1
    fi
fi

# The database file must exist before migrate, which would otherwise ask to
# create it. migrate changes nothing once the schema is current.
if [ ! -f "$database" ]; then
    : > "$database"
fi
php artisan migrate --no-interaction

# The demo data, once per volume: DatabaseSeeder seeds it only when APP_ENV is
# local, as .env.example sets it. To start again from fresh demo data, run
# docker compose exec app php artisan migrate:fresh --seed.
if [ ! -f "$seeded" ]; then
    php artisan db:seed --no-interaction
    : > "$seeded"
fi

exec "$@"
