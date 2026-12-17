#!/bin/sh
# Preview boot for Pxxl. The PHP image has no Node, so assets must already
# be in public/build. SQLite lives in the container and is wiped on redeploy.
set -eu

cd "$(dirname "$0")/.."

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public \
    storage/app/private \
    bootstrap/cache \
    database

if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY
    echo "pxxl: APP_KEY is empty. Using a temporary key for this boot. Set APP_KEY in Secrets or admin logins will break on the next deploy."
fi

export DB_CONNECTION="${DB_CONNECTION:-sqlite}"

case "${DB_HOST:-}" in
    *supabase.co*|*pooler.supabase.com*)
        echo "pxxl: this preview script will not migrate a Supabase database."
        echo "pxxl: set DB_CONNECTION=sqlite and delete DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD, then redeploy."
        exit 1
        ;;
esac

if [ "$DB_CONNECTION" = "sqlite" ]; then
    db="${DB_DATABASE:-database/database.sqlite}"
    case "$db" in
        /*) ;;
        *) db="$(pwd)/$db" ;;
    esac
    mkdir -p "$(dirname "$db")"
    touch "$db"
    export DB_DATABASE="$db"
    export SESSION_DRIVER="${SESSION_DRIVER:-file}"
    export CACHE_STORE="${CACHE_STORE:-file}"
    export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
fi

export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"

php artisan storage:link || true
php artisan migrate --force

if [ "$DB_CONNECTION" = "sqlite" ]; then
    existing=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::query()->exists() ? "1" : "0";
    ')
    if [ "$existing" = "0" ]; then
        php artisan db:seed --force
        echo "pxxl: seeded demo content. Admin is admin@kryptoextract.test / password. Change that password before you share the URL."
    fi
fi

# php artisan serve starts a second PHP process and only forwards $_ENV.
# Pxxl's PHP leaves $_ENV empty, so that process loses APP_KEY and every
# request dies with "500 Server Error". Write .env, then run the server
# directly so it inherits the real environment.
php scripts/write-runtime-env.php

router="$(pwd)/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
if [ ! -f "$router" ]; then
    echo "pxxl: Laravel server router not found at $router"
    exit 1
fi
if [ ! -f public/build/manifest.json ]; then
    echo "pxxl: public/build/manifest.json is missing, so pages will 500. Commit a Vite build."
    exit 1
fi

port="${PORT:-8000}"
cd public
exec php -S "0.0.0.0:${port}" "$router"
