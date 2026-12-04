#!/bin/sh
# Reloop background service on Railway (or any Linux host without cron).
# Runs the scheduler (payment checks, offer expiry, unpaid-order cancelling,
# auto-completion, weight auto-confirmation, clearing old stories) and the
# queue worker (notifications) in one container.
set -e

# Read variables from the environment, not from a config cache made at build time.
php artisan config:clear

# Roles and the first admin (safe to repeat). Waits until the web service has
# run the migrations on the first deploy.
until php artisan db:seed --force; do
    echo "Database not ready yet (migrations still running?). Retrying in 10 s."
    sleep 10
done

php artisan schedule:work &
exec php artisan queue:work --sleep=3 --tries=3 --timeout=60
