# Order Management API (Symfony)

[![PHPUnit Tests](https://github.com/Vimpil/order-management-api-symfony/actions/workflows/tests.yml/badge.svg)](https://github.com/Vimpil/order-management-api-symfony/actions/workflows/tests.yml)

A Symfony 7.4 backend for a tile-ordering domain: order statistics grouped by day, month or year, order import from XML, full-text search with Manticore, and prices read from an outside website, with a defined answer when that website is unavailable.

It was written as a technical assignment. It is not a production system, and it has no authentication.

## What to look at

| Topic | Where |
| --- | --- |
| Outside dependency with a controlled failure | [PriceFetcher](src/Service/PriceFetcher.php), [PriceController](src/Controller/PriceController.php) |
| XML import with input checks, including impossible dates | [OrderController](src/Controller/OrderController.php) |
| Grouped, paginated statistics | [OrdersRepository](src/Repository/OrdersRepository.php) |
| Full-text search | [SearchService](src/Service/SearchService.php), [manticore.conf](manticore.conf) |
| Controller tests with mocked services | [tests](tests) |

Stack: PHP 8.3, Symfony 7.4, Doctrine ORM 3, MySQL 5.7, Manticore Search, nginx, Docker Compose, PHPUnit 12.

## Run it

You need Docker with Docker Compose.

```bash
git clone https://github.com/Vimpil/order-management-api-symfony.git
cd order-management-api-symfony
```

```bash
docker compose --profile test up -d --build
docker compose --profile test exec php composer install
```

Prepare the database and add 1,000 invented orders:

```bash
docker compose --profile test exec php php bin/console doctrine:schema:update --force
docker compose --profile test exec php php bin/console app:generate-orders
```

Build the search index and reload it:

```bash
docker compose --profile test exec manticore indexer orders
docker compose --profile test restart manticore
```

The API answers at <http://localhost:8080>, phpMyAdmin at <http://localhost:8081>. Stop everything with `docker compose --profile test down`.

Settings are in `.env` and `.env.test`: ports, the Manticore address, `PRICE_BASE_URL` and `PRICE_HTTP_TIMEOUT`. The passwords in them are for local containers only.

## Tests

```bash
docker compose run --rm --no-deps php php vendor/bin/phpunit --testdox
```

The tests replace Doctrine, the search service and the outside website with test doubles, so they need neither MySQL nor Manticore. They check the controllers and error handling, not the database queries. Outside Docker you need PHP 8.3 or newer with `intl` and `soap`, then `composer install` and `php vendor/bin/phpunit`.

## API

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/price?factory=&collection=&article=` | Price of one tile, read from the outside website |
| GET | `/orders/stats?group_by=month&page=1&limit=10` | Number of orders per day, month or year |
| POST | `/soap` | Create an order from XML |
| GET | `/orders/{id}` | ID and creation date of one order |
| GET | `/search?q=` | Search order names. An empty `q` returns the first ten orders |

### Price

```bash
curl "http://localhost:8080/price?factory=cobsa&collection=manual&article=manu7530bcbm-manualbaltic7-5x30"
```

```json
{ "price": "56.65", "factory": "cobsa", "collection": "manual", "article": "manu7530bcbm-manualbaltic7-5x30" }
```

When the website cannot be reached or answers with an error, the API still answers 200 and says so, and the details are logged:

```json
{
  "price": null,
  "factory": "cobsa",
  "collection": "manual",
  "article": "manu7530bcbm-manualbaltic7-5x30",
  "source_status": "unavailable",
  "warning": "Price source is temporarily unavailable. Please try again later."
}
```

The price is read from the HTML of the page, so a change of the page layout ends this feature until the selector is updated.

### Statistics

```json
{
  "page": 1,
  "limit": 2,
  "total_pages": 7,
  "total_items": 1000,
  "group_by": "month",
  "data": [
    { "year": 2026, "month": 12, "count": 84 },
    { "year": 2026, "month": 11, "count": 82 }
  ]
}
```

With `group_by=day` each entry has `period` and `count`, with `group_by=year` it has `year` and `count`.

### Create an order

The path is called `/soap` because the assignment asked for it, but it takes a plain XML document, parsed with SimpleXML. It is not a SOAP service.

```bash
curl -X POST http://localhost:8080/soap -H "Content-Type: application/xml" \
  -d '<order><name>Test Order</name><number>TST-001</number><status>2</status><email>test@example.com</email></order>'
```

```json
{ "message": "Order created", "id": 1001 }
```

A missing name, broken XML, an impossible date, or a value that does not fit its column gives 400.

## Limitations

- No authentication and no rate limits.
- Importing an order stores the order itself, not its article lines.
- `limit` of the statistics has no upper bound.
- The search index is built on demand. New orders appear in search only after the index is built again.
- MySQL 5.7 is no longer maintained. It is what the assignment used.

## Database

The schema is described by the Doctrine entities and migrations. `docker/mysql/dump.sql` is the starting schema of the assignment. A proposal for a better one is in [docs/schema-notes.md](docs/schema-notes.md).

## License

[MIT](LICENSE) for the code written for this repository. The database schema from the assignment is not covered: see [NOTICE.md](NOTICE.md).
