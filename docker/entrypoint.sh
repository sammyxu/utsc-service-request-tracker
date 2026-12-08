#!/bin/sh
# Starts the local demo container (see the Dockerfile; not a production image).
#
# The .env, and so the app key, lives on the app-data volume in DATA_DIR (set by
# the Dockerfile), beside the SQLite database, so both survive docker compose
# down and go with docker compose down -v. On every start this script makes sure
# the .env exists and holds a key, migrates and seeds the demo data, then runs
# its command: php artisan serve by default, or the one given to
# docker compose run --rm app.
#
# The app's settings stay in the .env, never in the container's environment: a
# container variable would beat the ones phpunit.xml sets, and php artisan test
# would no longer use in-memory SQLite.
set -eu

# What this script and the app create is readable by the app's user only.
umask 077

# The app's folder: the one above this script.
cd "$(dirname "$0")/.."

data=${DATA_DIR:?DATA_DIR names the folder the app-data volume is mounted on}
env_file="$data/.env"
database="$data/database.sqlite"

if [ ! -w "$data" ]; then
    echo "entrypoint: uid $(id -u) cannot write to $data. Remove the volume with docker compose down -v, then start again." >&2
    exit 1
fi

# First start: the .env comes from .env.example, with the database on the volume.
if [ ! -f "$env_file" ]; then
    grep -v '^DB_DATABASE=' .env.example > "$env_file.new"
    printf '\nDB_DATABASE=%s\n' "$database" >> "$env_file.new"
    mv "$env_file.new" "$env_file"
    echo "entrypoint: created the .env on the app-data volume."
fi

# True when the .env holds an app key, read the way Laravel reads it.
# shellcheck disable=SC2016 # The single quotes hold PHP code, not shell.
has_app_key() {
    php -r '
        require "vendor/autoload.php";
        $settings = Dotenv\Dotenv::parse((string) file_get_contents($argv[1]));
        exit(($settings["APP_KEY"] ?? "") === "" ? 1 : 0);
    ' "$env_file"
}

# A new app key on first start, unless the container was given one. key:generate
# writes it into the .env and prints a confirmation, never the key. It also
# exits 0 when it could not write the key, so the .env is checked again.
if [ -z "${APP_KEY:-}" ] && ! has_app_key; then
    php artisan key:generate --no-interaction
    if ! has_app_key; then
        echo "entrypoint: could not write an app key to the .env on the app-data volume." >&2
        exit 1
    fi
fi

# migrate would otherwise offer to create the database file. It changes nothing
# once the schema is current.
if [ ! -f "$database" ]; then
    : > "$database"
fi
php artisan migrate --no-interaction

# The demo data. DatabaseSeeder seeds it only when APP_ENV is local, as
# .env.example sets it, and DemoSeeder writes nothing once it is in place, so it
# runs on every start: a database rebuilt without --seed gets the data back.
php artisan db:seed --no-interaction

exec "$@"
