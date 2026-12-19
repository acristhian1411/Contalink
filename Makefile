COMPOSE = docker compose --env-file .env.production
APP_SERVICE = app
WEB_SERVICE = web
DB_SERVICE = db

.PHONY: check-env config build up down restart deploy logs app-logs nginx-logs db-logs ps shell artisan key migrate migrate-fresh health backup

check-env:
	@test -f .env.production || { echo "Create .env.production from .env.production.example first"; exit 1; }

config: check-env
	$(COMPOSE) config --quiet

build: check-env
	$(COMPOSE) build

up: check-env
	$(COMPOSE) up -d

down: check-env
	$(COMPOSE) down

restart: check-env
	$(COMPOSE) restart

deploy: check-env
	$(COMPOSE) config --quiet
	$(COMPOSE) build
	$(COMPOSE) up -d
	$(COMPOSE) exec -T $(APP_SERVICE) php artisan migrate --force

logs: check-env
	$(COMPOSE) logs -f --tail=150

app-logs: check-env
	$(COMPOSE) logs -f --tail=150 $(APP_SERVICE)

nginx-logs: check-env
	$(COMPOSE) logs -f --tail=150 $(WEB_SERVICE)

db-logs: check-env
	$(COMPOSE) logs -f --tail=150 $(DB_SERVICE)

ps: check-env
	$(COMPOSE) ps

shell: check-env
	$(COMPOSE) exec --user www-data $(APP_SERVICE) sh

artisan: check-env
	@test -n "$(CMD)" || { echo "Usage: make artisan CMD='command [options]'"; exit 1; }
	$(COMPOSE) exec -T --user www-data $(APP_SERVICE) php artisan $(CMD)

key: check-env
	$(COMPOSE) build $(APP_SERVICE)
	$(COMPOSE) run --rm --no-deps $(APP_SERVICE) php artisan key:generate --show

migrate: check-env
	$(COMPOSE) exec -T $(APP_SERVICE) php artisan migrate --force

migrate-fresh: check-env
	@test "$(CONFIRM)" = "YES" || { echo "This deletes all database tables. Rerun with CONFIRM=YES to proceed."; exit 1; }
	$(COMPOSE) exec -T $(APP_SERVICE) php artisan migrate:fresh --force

health: check-env
	$(COMPOSE) exec -T $(WEB_SERVICE) wget --quiet --tries=1 --spider http://127.0.0.1/up
	@echo "Application health check passed"

backup: check-env
	@test -n "$(BACKUP_FILE)" || { echo "Usage: make backup BACKUP_FILE=contalink-backup.sql"; exit 1; }
	@test ! -e "$(BACKUP_FILE)" || { echo "Refusing to overwrite $(BACKUP_FILE)"; exit 1; }
	$(COMPOSE) exec -T $(DB_SERVICE) sh -c 'pg_dump -U "$$POSTGRES_USER" "$$POSTGRES_DB"' > "$(BACKUP_FILE)"
