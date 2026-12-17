# E-TRADE API

Web dashboard and REST API for a small shop's products, stock, sales, expenses, and business reports. The app uses PHP 8, MySQL, and bearer-token authentication. It has no Composer dependencies.

## Start locally

1. For a fresh database, import `database/schema.sql`. For an existing E-TRADE database, run `database/migrations/20261217_add_categories.sql` once; it only creates the category table and adds a nullable product column, index, and foreign key.
2. Copy `.env.example` to `.env` and set the database credentials, timezone, and token lifetime.
3. Start PHP's built-in server from this directory: `php -d extension=pdo_mysql -S 127.0.0.1:8000 -t public public/index.php`. If `pdo_mysql` is already enabled in `php.ini`, you can omit `-d extension=pdo_mysql`.
4. Open `http://127.0.0.1:8000/app` for the web dashboard, `http://127.0.0.1:8000/swagger` for interactive Swagger UI, `/` for the health response, or `/docs` for the raw OpenAPI document. Swagger UI loads its CSS and JavaScript from jsDelivr, so your browser needs internet access to render the interactive page.

The PHP runtime must have both `mysqli` and `pdo_mysql` enabled. Do not expose PHP's built-in server to the public internet. Use Apache/Nginx with HTTPS and a production MySQL service for a real deployment; see `docs/requirements-design.md`.

## First request

Register an owner:

```http
POST /api/auth/register
Content-Type: application/json

{"name":"Shop Owner","email":"owner@example.com","password":"replace-this-with-a-long-password"}
```

After signing in to the dashboard, Swagger UI automatically sends that browser's bearer token with API requests. The token is shared between the dashboard and Swagger in browser local storage until you sign out or it expires. If you use Swagger in a different browser, click **Authorize** and enter the token returned by `/api/auth/login`. `GET /docs` serves the OpenAPI YAML used by Swagger UI.

## Project files

- `public/index.php`: web entry point.
- `src/`: configuration, database, response helpers, and API routes.
- `database/schema.sql`: relational schema and constraints.
- `database/migrations/20261217_add_categories.sql`: additive category migration for an existing database.
- `openapi.yaml`: API documentation.
- `docs/requirements-design.md`: problem analysis, requirements, ERD, security, endpoint summary, and presentation/deployment notes.

All shop data is scoped to the authenticated owner. A sale uses product prices and costs saved in the database, checks stock inside a transaction, reduces stock, and records a stock movement. See the design document for assumptions and assessment mapping.
