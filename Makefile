build:
	docker compose up --build -d

up:
	docker compose up -d

down:
	docker compose down

ps:
	docker compose ps

init:
	@make build

restart:
	@make down
	@make up
