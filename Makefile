# Variables
PHP=docker exec -it symfony-php
COMPOSE-DEV=docker compose -f docker-compose.dev.yml
COMPOSE-PROD=docker compose -f docker-compose.prod.yml

# ------------------------------
# Containers
# ------------------------------

up:
	$(COMPOSE-DEV) up -d

down:
	$(COMPOSE-DEV) down

build:
	$(COMPOSE-DEV) up -d --build

up-prod:
	$(COMPOSE-PROD) up -d

down-prod:
	$(COMPOSE-DEVPROD) down

build-prod:
	$(COMPOSE-PROD) up -d --build

install: 
	$(COMPOSE-DEV) up -d
	$(PHP) composer install
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction
	$(PHP) php bin/console cache:clear

jwt:
	$(PHP) php bin/console lexik:jwt:generate-keypair --overwrite

restart: down up

logs:
	$(COMPOSE-DEV) logs -f

logs-prod:
	$(COMPOSE-PROD) logs -f

bash:
	$(PHP) bash

# ------------------------------
# Symfony / Doctrine
# ------------------------------

cc:
	$(PHP) php bin/console cache:clear

migrate:
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction

migration:
	$(PHP) php bin/console make:migration

migration-diff:
	$(PHP) php bin/console doctrine:migrations:diff

fixtures:
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction

db-create:
	$(PHP) php bin/console doctrine:database:create --if-not-exists

db-drop:
	$(PHP) php bin/console doctrine:database:drop --force --if-exists

# ------------------------------
# Quality of life
# ------------------------------

cs-fix:
	$(PHP) vendor/bin/php-cs-fixer fix

tests:
	$(PHP) php bin/phpunit
