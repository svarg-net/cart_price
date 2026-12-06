.PHONY: help install start stop restart logs test shell build clean ps lint analyze

APP_CONTAINER = cart-app-php
COMPOSE = docker-compose

help: ## Показать справку
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

install: ## Установить composer-зависимости
	$(COMPOSE) run --rm composer install --optimize-autoloader

install-dev: ## Установить dev-зависимости
	$(COMPOSE) run --rm composer install

start: ## Запустить сервисы
	$(COMPOSE) up -d

stop: ## Остановить сервисы
	$(COMPOSE) down

restart: ## Перезапустить
	$(COMPOSE) restart

logs: ## Показать логи (app + nginx)
	$(COMPOSE) logs -f app nginx

test: ## Запустить PHPUnit
	$(COMPOSE) run --rm phpunit tests/

test-coverage: ## Тесты с покрытием
	$(COMPOSE) run --rm phpunit --coverage-html tests/_output/coverage tests/

shell: ## Войти в PHP-контейнер
	$(COMPOSE) exec app bash

shell-root: ## Войти как root
	$(COMPOSE) exec -u root app bash

lint: ## Проверка синтаксиса PHP
	$(COMPOSE) exec app find src -name "*.php" -exec php -l {} \;

analyze: ## PHPStan анализ
	$(COMPOSE) run --rm phpstan analyse src --level=6

build: ## Пересобрать образы
	$(COMPOSE) build --no-cache

ps: ## Статус контейнеров
	$(COMPOSE) ps

clean: ## Полная очистка (контейнеры + volumes)
	$(COMPOSE) down -v --remove-orphans
	rm -rf vendor/
	@echo "✓ Очищено"

fresh: clean start install ## Полный пересборка с нуля