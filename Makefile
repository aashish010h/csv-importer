export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

DC   := docker compose --profile laravel
EXEC := $(DC) exec app

.DEFAULT_GOAL := help
.PHONY: help setup build up down restart ps logs shell composer npm artisan migrate fresh test queue-restart psql redis

help: ## Show all commands
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  make %-14s %s\n", $$1, $$2}'

setup: ## First run after cloning the project
	@test -f .env || cp .env.example .env
	$(DC) build app
	$(DC) up -d app
	$(EXEC) composer install
	$(EXEC) npm install
	@grep -q '^APP_KEY=base64' .env || $(EXEC) php artisan key:generate
	$(EXEC) php artisan migrate --seed
	$(DC) up -d

build: ## Rebuild the PHP image
	$(DC) build app

up: ## Start all containers
	$(DC) up -d

down: ## Stop containers (data is kept)
	$(DC) down

restart: down up ## Restart everything

ps: ## Show container status
	$(DC) ps

logs: ## Follow logs, e.g. make logs s=queue
	$(DC) logs -f --tail=100 $(s)

shell: ## Open a shell in the PHP container
	$(EXEC) sh

composer: ## e.g. make composer c="require laravel/horizon"
	$(EXEC) composer $(c)

npm: ## e.g. make npm c="install papaparse"
	$(EXEC) npm $(c)

artisan: ## e.g. make artisan c="make:job ImportCsv"
	$(EXEC) php artisan $(c)

migrate: ## Run new migrations
	$(EXEC) php artisan migrate --seed

fresh: ## DELETES all local data, then migrates and seeds
	$(EXEC) php artisan migrate:fresh --seed

test: ## Run the tests
	$(EXEC) php artisan test

queue-restart: ## Reload the worker after changing job code
	$(DC) restart queue

psql: ## Open the PostgreSQL console
	$(DC) exec db psql -U app -d app

redis: ## Open the Redis console
	$(DC) exec redis redis-cli