# Inventory API

A Laravel 11 REST API for managing products, categories, and suppliers, secured with Laravel Sanctum token authentication.

## Features

- **Models & relationships** — `Product` (soft deletes) `belongsTo` `Category` and `belongsToMany` `Supplier` via a `product_supplier` pivot table.
- **Sanctum auth** — `POST /api/login` issues a personal access token; all catalog routes require `auth:sanctum`.
- **Product CRUD** — full REST resource with search, filtering, pagination, and eager-loaded `category` & `suppliers`.
- **Category & supplier CRUD** — full resources (except show); categories that still have products cannot be deleted.
- **Validation** — dedicated FormRequests for every endpoint, including the product index (bad filters return `422`).
- **API Resources** — `ProductResource`, `CategoryResource`, `SupplierResource` using `whenLoaded` for relations.
- **Eloquent extras** — `scopeFilter` (all index filters), `formatted_price` accessor, `sku` mutator (stored trimmed + uppercase).
- **Correct status codes** — `201` on create, `204` on delete, `401` unauthenticated, `422` validation errors.
- **Bonus** — Sail (`compose.yaml`), `throttle:api` rate limiting, Scribe API docs, cached index with automatic invalidation.

## Requirements

- PHP 8.2+ with `pdo_sqlite` (or Docker, for Sail)
- Composer

## Setup

```bash
git clone <repo-url> inventory-api
cd inventory-api
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
touch database/database.sqlite  # Windows: type nul > database\database.sqlite
php artisan migrate --seed
php artisan scribe:generate   # builds the /docs API reference
php artisan serve
```

The API is now at `http://localhost:8000/api`. The seeder creates a user you can log in with:

- **email:** `admin@example.com`
- **password:** `password`

### Setup with Sail (Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
# point .env at the MySQL container:
#   DB_CONNECTION=mysql
#   DB_HOST=mysql
#   DB_PORT=3306
#   DB_DATABASE=laravel
#   DB_USERNAME=sail
#   DB_PASSWORD=password
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed
```

## Web panel

A built-in admin panel ("Stockroom Console") is served at `http://localhost:8000/`. Sign in with the seeded account to manage products, categories, and suppliers in the browser — three tabs with full CRUD, search (Apply/Reset), all index filters, pagination, and per-row stock gauges. There is no build step: the shell view `resources/views/panel.blade.php` includes the partials in `resources/views/panel/`, with styles in `public/css/panel.css` and behaviour in `public/js/panel.js`, talking to the same API with a Sanctum token stored in `localStorage`.

## Authentication

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email": "admin@example.com", "password": "password"}'
```

The response contains a `token`. Send it on every subsequent request:

```
Authorization: Bearer <token>
```

Login is throttled to 5 attempts per minute per IP; authenticated API routes are throttled at 60 requests per minute (`throttle:api`).

## Endpoints

| Method | URI | Description | Success |
| --- | --- | --- | --- |
| POST | `/api/login` | Issue a Sanctum token | 200 |
| GET | `/api/products` | List products (filters + pagination) | 200 |
| POST | `/api/products` | Create a product | 201 |
| GET | `/api/products/{id}` | Show a product | 200 |
| PUT/PATCH | `/api/products/{id}` | Update a product | 200 |
| DELETE | `/api/products/{id}` | Soft-delete a product | 204 |
| GET | `/api/categories` | List all categories (with `products_count`) | 200 |
| POST | `/api/categories` | Create a category | 201 |
| PUT/PATCH | `/api/categories/{id}` | Update a category | 200 |
| DELETE | `/api/categories/{id}` | Delete a category (blocked with 422 while it has products, soft-deleted ones included) | 204 |
| GET | `/api/suppliers` | List all suppliers (with `products_count`) | 200 |
| POST | `/api/suppliers` | Create a supplier | 201 |
| PUT/PATCH | `/api/suppliers/{id}` | Update a supplier | 200 |
| DELETE | `/api/suppliers/{id}` | Delete a supplier (detaches it from all products) | 204 |

### Index filters

All filters are optional query parameters on `GET /api/products`:

| Parameter | Meaning |
| --- | --- |
| `search` | Partial match on product name or SKU |
| `category_id` | Only products in this category |
| `min_price` | Price greater than or equal to this value |
| `max_price` | Price less than or equal to this value |
| `stock_level` | `out_of_stock` (stock = 0), `low` (1–10), or `in_stock` (> 10) |
| `per_page` | Page size, default 15, range 1–100 |
| `page` | Page number |

Filters are validated (`IndexProductRequest`); out-of-range or malformed values return `422` rather than being silently ignored.

Example:

```bash
curl "http://localhost:8000/api/products?category_id=1&min_price=10&max_price=100&stock_level=in_stock&per_page=10" \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

### Create / update payload

```json
{
    "name": "Mechanical Keyboard",
    "sku": "KB-MECH-0100",
    "description": "A tactile mechanical keyboard.",
    "price": 129.99,
    "stock": 25,
    "category_id": 1,
    "supplier_ids": [1, 2]
}
```

All fields are required on create (except `description` and `supplier_ids`); on update every field is optional (`sometimes`). `category_id` and each `supplier_ids` entry must exist. SKUs are stored uppercase and must be unique.

## Caching

`GET /api/products` responses are cached for 10 minutes per unique combination of filters and page. Any product write — and any category or supplier update/delete, since their names appear in cached product payloads — bumps a shared version key (`App\Support\ProductCache`), which invalidates every cached page immediately (works on all cache drivers — no tags required).

## Tests

Feature tests run against an in-memory SQLite database (`RefreshDatabase`, configured in `phpunit.xml`):

```bash
php artisan test
# or a single suite:
php artisan test --testsuite=Feature
# or with Sail:
./vendor/bin/sail artisan test
```

Coverage includes: 401 for unauthenticated access (with and without an `Accept` header), login success/failure, index with each filter (including zero-valued ones), filter validation (422), pagination, store success (201) and validation failure (422), duplicate SKU, update (fields + supplier sync), soft-delete (204 + `assertSoftDeleted`), category delete protection, supplier email uniqueness, and cache invalidation across products, categories, and suppliers.

## API documentation (Scribe)

Generated docs live at `/docs` (with Postman collection at `/docs.postman` and OpenAPI spec at `/docs.openapi`). Regenerate after changing routes or requests:

```bash
php artisan scribe:generate
```
