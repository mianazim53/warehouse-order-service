# warehouse-order-service

Demo Symfony microservice showing order ingestion + fulfillment patterns.

## Features
- Symfony 6.x / PHP 8.3
- REST endpoints: `POST /orders`, `GET /orders/{id}`
- GraphQL query endpoint (schema in `graphql/schema.graphql`)
- Async processing with Symfony Messenger + RabbitMQ
- MySQL-backed persistence with Doctrine
- Dockerized local dev (`docker-compose.yml`)
- PHPUnit unit & integration tests
- CI pipeline (GitHub Actions)

## Quickstart (dev)
1. `make start`
2. Open API: `http://localhost:8080` (adjust for your stack)
3. Create order:
   ```bash
   curl -X POST http://localhost:8080/orders -H "Content-Type: application/json" -d '{"items":{"sku123":1}}'
