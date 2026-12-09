.DEFAULT_GOAL := help

.PHONY: help setup teardown reset start stop logs ps adminer wp lint build-blocks

help:
	@echo "WordPress practice playground"
	@echo ""
	@echo "  make setup          Start the stack and install WordPress"
	@echo "  make start          Start containers (no install step)"
	@echo "  make stop           Stop containers and keep data"
	@echo "  make teardown       Remove containers and keep the database"
	@echo "  make reset          Wipe the database and WordPress volume, then install again"
	@echo "  make logs           Follow container logs"
	@echo "  make ps             Show container status"
	@echo "  make adminer        Start Adminer on port 8081"
	@echo "  make wp ARGS=\"plugin list\""
	@echo "  make build-blocks   npm install and production-build the custom blocks"
	@echo "  make lint           PHP syntax check"

setup:
	bash ./bin/setup.sh

start:
	docker compose up -d --wait

stop:
	docker compose --profile tools stop

teardown:
	bash ./bin/teardown.sh

reset:
	bash ./bin/reset.sh

logs:
	docker compose --profile tools logs -f --tail=100

ps:
	docker compose --profile tools ps

adminer:
	docker compose --profile tools up -d adminer

wp:
	docker compose --profile cli run -T --rm wpcli $(ARGS)

lint:
	@find wp-content docker -name '*.php' -print0 | xargs -0 -n1 php -l

build-blocks:
	npm --prefix wp-content/plugins/playground-blocks install
	npm --prefix wp-content/plugins/playground-blocks run build
