#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "ERROR: APP_KEY is empty. Generate one (Step 5) and put it in the .env values." >&2
  exit 1
fi

# storage/ is a volume, so make sure the folders exist and belong to www-data
mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

artisan() { su-exec www-data php artisan "$@"; }

artisan storage:link --force || true

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  artisan migrate --force
fi

# Optional idempotent seeders, comma-separated class names (e.g. DatabaseSeeder,SuperAdminSeeder)
if [ -n "${RUN_SEEDERS:-}" ]; then
  for seeder in $(echo "$RUN_SEEDERS" | tr ',' ' '); do
    artisan db:seed --class="$seeder" --force
  done
fi

# Optional speed-ups. Disabled on purpose: seeders call env() outside config/*.php
# and routes/web.php has a closure route, so config:cache / route:cache would break.
# artisan view:cache

exec "$@"
