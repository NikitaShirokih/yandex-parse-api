.PHONY: up down restart logs logs-app logs-nginx logs-parser logs-mysql migrate seed fresh build shell queue-clear

up:
	docker compose up -d --build
	@sleep 5
	$(MAKE) migrate
	$(MAKE) build
	@echo "✅ http://localhost:8082"

down:
	docker compose down

restart:
	docker compose restart

logs:
	docker compose logs -f

logs-app:
	docker logs -f reviews_app

logs-nginx:
	docker logs -f reviews_nginx

logs-parser:
	docker logs -f reviews_parser

logs-mysql:
	docker logs -f reviews_mysql

migrate:
	docker exec reviews_app php artisan migrate --force

seed:
	docker exec reviews_app php artisan db:seed --force

fresh:
	docker exec reviews_app php artisan migrate:fresh --seed --force

build:
	docker exec reviews_app npm run build

shell:
	docker exec -it reviews_app bash

queue-clear:
	docker exec reviews_redis redis-cli -a $${REDIS_PASSWORD} DEL yandex-reviews-database-parse_jobs
	@echo "✅ Очередь очищена"
