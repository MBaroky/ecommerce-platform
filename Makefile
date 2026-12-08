.PHONY: up down ps logs artisan migrate psql
up:
	docker compose up -d
down:
	docker compose down
ps:
	docker compose ps
logs:
	docker compose logs -f

# Run any artisan command as your host user (e.g., make artisan cmd="make:migration create_orders_table")
artisan:
	docker compose exec -u 1000:1000 app php artisan $(cmd)
migrate:
	docker compose exec app php artisan migrate
psql:
ifdef c
	docker compose exec db psql -U postgres -d ecommerce -c "$(c)"
else
	docker compose exec db psql -U postgres -d ecommerce
endif

lint:
	docker compose exec app sh -c "find app config database routes tests -name '*.php' -print0 | xargs -0 -n1 php -l"

style:
	docker compose exec app ./vendor/bin/pint --test