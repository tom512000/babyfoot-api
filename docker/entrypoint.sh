#!/bin/sh
set -e

rm -f /tmp/babyfoot-ready

if [ ! -f vendor/autoload_runtime.php ]; then
    composer install --no-interaction --prefer-dist
fi

php bin/console lexik:jwt:generate-keypair --skip-if-exists
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:stats:recompute --quiet

mkdir -p public/uploads/files var
chown -R www-data:www-data public/uploads var 2>/dev/null || true

touch /tmp/babyfoot-ready
exec "$@"
