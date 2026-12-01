COMPOSE = docker compose -f docker-compose.dev.yml
PHP     = $(COMPOSE) exec php-dev
CONSOLE = $(PHP) php bin/console

PROD         = docker compose -f docker-compose.prod.yml --env-file .env.production
PROD_CONSOLE = $(PROD) exec php php bin/console

.DEFAULT_GOAL := help
.PHONY: help install secrets build up down restart logs bash setup fixtures admin access-code recompute migrate migration cc tests \
	prod-deploy prod-setup prod-admin prod-access-code prod-logs prod-ps

help: ## Liste des commandes
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

install: secrets build setup ## Première installation complète

secrets: ## Génère les secrets manquants dans docker/secrets/
	@sh docker/generate-secrets.sh

build: ## Construit et démarre les conteneurs
	$(COMPOSE) up -d --build --wait

up: ## Démarre les conteneurs
	$(COMPOSE) up -d --wait

down: ## Arrête les conteneurs
	$(COMPOSE) down

restart: down up ## Redémarre les conteneurs

logs: ## Suit les logs
	$(COMPOSE) logs -f

bash: ## Shell dans le conteneur PHP
	$(PHP) bash

setup: ## Crée modes, rangs, premier admin et premier code (si absents)
	$(CONSOLE) app:setup

fixtures: ## Remplace la base par des données de démo
	$(CONSOLE) doctrine:fixtures:load --no-interaction

admin: ## Crée un admin : make admin name=alice
	$(CONSOLE) app:admin:create $(name)

access-code: ## Crée un code d'accès : make access-code label="Bureau"
	$(CONSOLE) app:access-code:create "$(label)"

recompute: ## Recalcule points et rangs
	$(CONSOLE) app:stats:recompute

migrate: ## Applique les migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

migration: ## Génère une migration depuis les entités
	$(CONSOLE) doctrine:migrations:diff

cc: ## Vide le cache
	$(CONSOLE) cache:clear

tests: ## Lance les tests
	$(PHP) php bin/phpunit

prod-deploy: ## [prod] Construit et (re)démarre la stack de production
	$(PROD) up -d --build --wait

prod-setup: ## [prod] Crée modes, rangs, premier admin et premier code (si absents)
	$(PROD_CONSOLE) app:setup

prod-admin: ## [prod] Crée un admin : make prod-admin name=alice
	$(PROD_CONSOLE) app:admin:create $(name)

prod-access-code: ## [prod] Crée un code d'accès : make prod-access-code label="Bureau"
	$(PROD_CONSOLE) app:access-code:create "$(label)"

prod-logs: ## [prod] Suit les logs
	$(PROD) logs -f

prod-ps: ## [prod] État des conteneurs
	$(PROD) ps
