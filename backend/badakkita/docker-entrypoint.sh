#!/usr/bin/env bash
set -e

cd /app

if [ ! -f .env ]; then
    echo "[entrypoint] .env belum ada, menyalin dari .env.example"
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] membuat APP_KEY"
    php artisan key:generate --force
fi

# Database SQLite dibuat ulang tiap container start, supaya data demo
# di kelas selalu dalam keadaan bersih dan sama untuk semua peserta.
mkdir -p database
: > database/database.sqlite

echo "[entrypoint] menjalankan migrasi dan seeder"
php artisan migrate --force --seed --no-interaction

php artisan config:clear >/dev/null 2>&1 || true

echo "[entrypoint] siap -> http://localhost:8000/web/"
exec "$@"
