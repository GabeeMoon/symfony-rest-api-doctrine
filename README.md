# Product Catalog REST API with Symfony and Doctrine

A complete REST API built with Symfony 7 and Doctrine ORM: product catalog with
categories, pagination, filters, sorting, payload validation with errors per
field, structured error responses and automated tests.

Built as a focused backend project: the same pieces European product teams ask
for every day, running for real and covered by tests.

## Stack

- PHP 8.4+ and Symfony 7
- Doctrine ORM with migrations
- Symfony Validator with DTO input
- PHPUnit unit and API integration tests
- SQLite for local development, MySQL ready through `DATABASE_URL`

## Endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/api/products` | List with pagination, search, category filter and sorting |
| GET | `/api/products/{id}` | Product details |
| POST | `/api/products` | Create product, validated payload |
| PATCH | `/api/products/{id}` | Partial update |
| DELETE | `/api/products/{id}` | Delete product |
| GET | `/api/categories` | List categories |
| POST | `/api/categories` | Create category |

List query parameters: `page`, `perPage` (max 50), `search`, `category`
(slug), `sort` (`name`, `priceCents`, `createdAt`), `direction` (`ASC`, `DESC`).

Invalid payloads return `422` with errors grouped by field:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The payload has invalid fields.",
    "fields": {
      "sku": ["SKU must use uppercase letters, numbers and hyphens."],
      "priceCents": ["Price must be greater than zero."]
    }
  }
}
```

Duplicate SKU or category returns `409`, missing product returns `404`, both
in the same structured format.

## Run locally

```bash
composer install
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
```

SQLite is the default local database. To use MySQL, change `DATABASE_URL` in
`.env`:

```dotenv
DATABASE_URL="mysql://user:password@127.0.0.1:3306/symfony_rest_api?serverVersion=8.0.32&charset=utf8mb4"
```

## Tests

```bash
php vendor/bin/phpunit
```

The suite covers pagination, filters, sorting, search, creation, validation
errors per field, duplicate SKU, update, delete and category creation against
a real test database.

## Design notes

- Money is stored as integer cents, never float.
- Sorting is a whitelist, never raw user input in the query.
- Validation lives in a typed DTO at the API border, separate from the entity.
- Errors have a stable machine readable code plus a human message.
