PHP_VERSION ?= 8.3
PROJECT_NAME ?= poc-queue-amqp
VERSION ?= $$(git rev-parse --verify HEAD)
USER = $(shell id -u)
ARGS = $(filter-out $@,$(MAKECMDGOALS))
DOCKER_RUN = docker run --init -it --rm -u ${USER} -v "$$(pwd):/app" -w /app
DOCKER_COMPOSE = USER=$(USER) docker compose -f ./docker-compose.yml

# https://marmelab.com/blog/2016/02/29/auto-documented-makefile.html
.PHONY: help up ps stop remove restart build app publisher consumer
.DEFAULT_GOAL := help

help: ## Display this help screen
	@awk 'BEGIN {FS = ":.*##"; printf "\nUsage:\n  make \033[36m<target>\033[0m\n"} /^[a-zA-Z_-]+:.*?##/ { printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2 } /^##@/ { printf "\n\033[1m%s\033[0m\n", substr($$0, 5) } ' $(MAKEFILE_LIST)

# Спец-правило, чтобы Makefile не ругался на неизвестные команды (аргументы)
%:
	@:

## PHP

-include .docker/php/asdf.mk
-include .docker/php/composer.mk
-include .docker/php/review.mk
-include .docker/php/tests.mk

## AI

-include .agents/agent.mk
-include .codex/Makefile
-include .codex/herdr.mk

## Bench

-include benchmark/bench.mk

## App

up: ## Run server
	$(DOCKER_COMPOSE) --profile serve up -d

stop: ## Stop server
	$(DOCKER_COMPOSE) --profile serve stop

restart: ## Restart server
	$(DOCKER_COMPOSE) --profile serve restart

down: stop ## Down server
	$(DOCKER_COMPOSE) down --remove-orphans

ps: ## ps
	$(DOCKER_COMPOSE) ps

build: ## Build server
	- $(DOCKER_COMPOSE) build cli
	- $(DOCKER_COMPOSE) build rabbitmq

remove: down _image_remove _container_remove _volume_remove _network_remove

app:
	$(DOCKER_COMPOSE) run --rm -u $(USER) -w /app/tests/simulation cli sh

publisher:
	$(DOCKER_COMPOSE) run --rm -u $(USER) -w /app/tests/simulation cli \
		php publisher.php --schema=high

consumer:
	$(DOCKER_COMPOSE) run --rm -u $(USER) -w /app/tests/simulation cli \
		php worker.php --schema=high

## Private

_image_remove:
	docker image rm -f \
		queue_amqp-cli \
		queue_amqp-rabbitmq \
		queue_amqp-worker

_container_remove:
	docker rm -f \
		queue_amqp_rabbitmq \
		queue_amqp-worker-1 \
		queue_amqp-worker-2 \
		queue_amqp-worker-3 \
		queue_amqp-worker-4

_volume_remove:
	docker volume rm -f \
		queue_amqp_vrabbitmq

_network_remove:
	docker network rm poc-queue-amqp-local-net