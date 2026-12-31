# This file is part of Blockberg.
#
# @copyright 2026 Shareable.Studio
# @author    Yang <yang@shareable.studio>
# @link      https://blockberg.dev
# @license   MIT (see LICENSE)

CLI_ARGS := $(wordlist 2,$(words $(MAKECMDGOALS)),$(MAKECMDGOALS))
$(eval $(sort $(subst :,\:,$(CLI_ARGS))):;@:)

PRIMARY_GOAL := $(firstword $(MAKECMDGOALS))
ifeq ($(PRIMARY_GOAL),)
    PRIMARY_GOAL := help
endif

# Current user ID and group ID, except on macOS where Docker Desktop maps file ownership itself
ifeq ($(shell uname), Darwin)
    export UID=1000
    export GID=1000
else
    export UID=$(shell id -u)
    export GID=$(shell id -g)
endif

export COMPOSE_PROJECT_NAME=blockberg
PHP := docker compose run --rm php
NODE := docker compose run --rm node
LARAVEL_EXAMPLE := docker compose run --rm -w /app/examples/laravel php
SYMFONY_EXAMPLE := docker compose run --rm -w /app/examples/symfony php
YII3_EXAMPLE := docker compose run --rm -e APP_ENV=dev -w /app/examples/yii3 php

#
# Environment
#

ifeq ($(PRIMARY_GOAL),build)
build: ## Build the PHP image.
	docker compose build $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),shell)
shell: ## Open a shell in the PHP container.
	$(PHP) sh
endif

ifeq ($(PRIMARY_GOAL),clear)
clear: ## Remove containers and cache volumes.
	docker compose down --volumes --remove-orphans
endif

#
# PHP
#

ifeq ($(PRIMARY_GOAL),composer)
composer: ## Run Composer (make composer install).
	$(PHP) composer $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),php)
php: ## Run PHP (make php script.php; flags need docker compose run --rm php php ...).
	$(PHP) php $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),test)
test: ## Run PHPUnit (all packages, or the given args: make test packages/core).
	$(PHP) vendor/bin/phpunit $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),test-coverage)
test-coverage: ## Run PHPUnit with an HTML coverage report in runtime/coverage.
	docker compose run --rm -e XDEBUG_MODE=coverage php vendor/bin/phpunit --coverage-html runtime/coverage $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),cs-fix)
cs-fix: ## Run PHP CS Fixer (all files, or only the given ones).
	$(PHP) vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.php --diff $(if $(CLI_ARGS),--path-mode=intersection $(CLI_ARGS))
endif

#
# JS
#

ifeq ($(PRIMARY_GOAL),npm)
npm: ## Run npm in the Node container (make npm install).
	$(NODE) npm $(CLI_ARGS)
endif

ifeq ($(PRIMARY_GOAL),editor-build)
editor-build: ## Build packages/editor/dist.
	$(NODE) npm run build -w @blockberg/editor
endif

ifeq ($(PRIMARY_GOAL),laravel-assets)
laravel-assets: ## Copy packages/editor/dist into packages/laravel/dist (run make editor-build first).
	mkdir -p packages/laravel/dist && cp -R packages/editor/dist/. packages/laravel/dist/
endif

ifeq ($(PRIMARY_GOAL),symfony-assets)
symfony-assets: ## Copy packages/editor/dist into packages/symfony/public (run make editor-build first).
	mkdir -p packages/symfony/public && cp -R packages/editor/dist/. packages/symfony/public/
endif

ifeq ($(PRIMARY_GOAL),yii3-assets)
yii3-assets: ## Copy packages/editor/dist into packages/yii3/dist (run make editor-build first).
	mkdir -p packages/yii3/dist && cp -R packages/editor/dist/. packages/yii3/dist/
endif

ifeq ($(PRIMARY_GOAL),laravel-example-setup)
laravel-example-setup: ## Install the Laravel example app (run make editor-build first).
	mkdir -p packages/laravel/dist && cp -R packages/editor/dist/. packages/laravel/dist/
	$(LARAVEL_EXAMPLE) composer install
	$(LARAVEL_EXAMPLE) sh -c "test -f .env || cp .env.example .env"
	$(LARAVEL_EXAMPLE) sh -c "php artisan key:generate --force && touch database/database.sqlite && php artisan migrate --seed --force && php artisan storage:link --force && php artisan vendor:publish --tag=blockberg-assets --force"
endif

ifeq ($(PRIMARY_GOAL),laravel-example)
laravel-example: ## Serve the Laravel example on http://localhost:8099.
	docker compose up laravel-example
endif

ifeq ($(PRIMARY_GOAL),symfony-example-setup)
symfony-example-setup: ## Install the Symfony example app (run make editor-build first).
	mkdir -p packages/symfony/public && cp -R packages/editor/dist/. packages/symfony/public/
	$(SYMFONY_EXAMPLE) sh -c "grep -qs '^APP_SECRET=' .env.local || php -r 'echo \"APP_SECRET=\", bin2hex(random_bytes(16)), PHP_EOL;' >> .env.local"
	$(SYMFONY_EXAMPLE) composer install
	$(SYMFONY_EXAMPLE) sh -c "php bin/console doctrine:schema:update --force && php bin/console assets:install public"
endif

ifeq ($(PRIMARY_GOAL),symfony-example)
symfony-example: ## Serve the Symfony example on http://localhost:8100 (demo@example.test / demo).
	docker compose up symfony-example
endif

ifeq ($(PRIMARY_GOAL),yii3-example-setup)
yii3-example-setup: ## Install the Yii3 example app (run make editor-build first).
	mkdir -p packages/yii3/dist && cp -R packages/editor/dist/. packages/yii3/dist/
	$(YII3_EXAMPLE) composer install
	$(YII3_EXAMPLE) ./yii app:setup
endif

ifeq ($(PRIMARY_GOAL),yii3-example)
yii3-example: ## Serve the Yii3 example on http://localhost:8101 (demo@example.test / demo).
	docker compose up yii3-example
endif

ifeq ($(PRIMARY_GOAL),demo)
demo: ## Serve the editor demo on http://localhost:8098/demo/ (run make editor-build first).
	docker compose run --rm -p 127.0.0.1:8098:8000 php php -S 0.0.0.0:8000 -t packages/editor
endif

#
# Other
#

ifeq ($(PRIMARY_GOAL),help)
help: ## This help.
	@awk 'BEGIN { printf "\nUsage:\n  make \033[36m<target>\033[0m\n" } \
	/^#$$/ { blank = 1; next } \
	blank && /^# [a-zA-Z]/ { printf "\n\033[1m%s\033[0m\n", substr($$0, 3); blank = 0; next } \
	/^[a-zA-Z_-]+:([^=]|$$)/ { \
		split($$0, parts, "##"); \
		target = parts[1]; sub(/:.*/, "", target); \
		desc = parts[2]; \
		gsub(/^[[:space:]]+|[[:space:]]+$$/, "", desc); \
		printf "  \033[36m%-25s\033[0m %s\n", target, desc; \
		blank = 0; \
	}' $(MAKEFILE_LIST)
endif
