.PHONY: start stop composer test phpstan cs

start:
	docker-compose up -d --build

stop:
	docker-compose down

logs:
	docker-compose logs -f app

bash:
	docker exec -it order-service-app bash

composer:
	docker-compose run --rm php composer $(filter-out $@,$(MAKECMDGOALS))

test:
	docker-compose run --rm php vendor/bin/phpunit

phpstan:
	docker-compose run --rm php vendor/bin/phpstan analyse -c phpstan.neon

cs:
	docker-compose run --rm php vendor/bin/phpcs
