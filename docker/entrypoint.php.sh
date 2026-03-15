#!/bin/sh
set -e

echo "Attente avant lancement ./entrypoint.sh ..."
sleep 5

# Create config file for doctrine
cat > var/migrations-db.php <<EOF
<?php
return [
    'dbname'   => "$(cat /run/secrets/backend-database-dbname)",
    'user'     => "$(cat /run/secrets/backend-database-user)",
    'password' => "$(cat /run/secrets/backend-database-password)",
    'host'     => "$(cat /run/secrets/backend-database-host)",
    'driver'   => "$(cat /run/secrets/backend-database-driver)",
    'charset'   => "$(cat /run/secrets/backend-database-charset)",
    'serverversion'   => "$(cat /run/secrets/backend-database-serverversion)",
];
EOF

cat > var/migrations-config.php <<EOF
<?php
return [
    'migrations_paths' => [
        'DoctrineMigrations' => '/var/www/html/migrations',
    ],
];
EOF

# Migrations
echo "Lancement de doctrine:migrations:migrate..."
php vendor/bin/doctrine-migrations migrate --configuration var/migrations-config.php --db-configuration var/migrations-db.php --no-interaction || \
(echo "########################" && echo "Erreur lors de l'exécution des migrations" && echo "########################" && tail -f /dev/null)

# Cache
echo "Lancement de cache:clear..."
php bin/console cache:clear || \
(echo "########################" && echo "Erreur lors de l'exécution de cache clear" && echo "########################" && tail -f /dev/null)

# JWT (seulement si les clés n'existent pas)
if [ ! -f config/jwt/private.pem ]; then
  echo "Generation de keypair jwt..."
  php bin/console lexik:jwt:generate-keypair
fi

echo "Lancement de cache:warmup..."
php bin/console cache:warmup --env=prod --no-debug

rm var/migrations-db.php
rm var/migrations-config.php

echo "Fin execution entrypoint.sh..."
echo "#############################################"

exec "$@"
