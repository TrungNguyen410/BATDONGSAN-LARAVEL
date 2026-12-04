#!/bin/sh
set -e

cd /var/www/html

# Without an APP_KEY from the environment, make one once and keep it in the storage volume:
# a new key on every start would log everyone out and break encrypted cookies.
if [ -z "${APP_KEY:-}" ]; then
    key_file=storage/app/.app-key
    if [ ! -s "$key_file" ]; then
        printf 'base64:%s\n' "$(head -c 32 /dev/urandom | base64)" > "$key_file"
        echo "[congtinland] Generated APP_KEY in $key_file"
    fi
    APP_KEY="$(cat "$key_file")"
    export APP_KEY
fi

echo "[congtinland] Waiting for the database at ${DB_HOST}:${DB_PORT:-3306}..."
tries=0
until php -r 'try { new PDO(sprintf("mysql:host=%s;port=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: "3306"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }'; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "[congtinland] Database did not answer after 60s" >&2
        exit 1
    fi
    sleep 2
done

php artisan config:clear >/dev/null
php artisan migrate --force

# Demo accounts and listings only go into an empty database, so a restart never duplicates them.
if [ "${SEED_DEMO_DATA:-true}" = "true" ]; then
    user_count="$(php -r '$pdo = new PDO(sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: "3306", getenv("DB_DATABASE")), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();')"
    if [ "$user_count" = "0" ]; then
        echo "[congtinland] Empty database: seeding demo data"
        php artisan db:seed --force
    fi
fi

php artisan config:cache
php artisan view:cache

# Artisan ran as root; Apache serves as www-data and must write logs, sessions and uploads.
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
