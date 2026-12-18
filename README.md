# E-TRADE API

E-TRADE is a web dashboard and REST API for products, stock, sales, expenses, and business reports. The current backend is NestJS (TypeScript) with Prisma and PostgreSQL on Neon, using bearer-token authentication. The original PHP/MySQL implementation is retained and is no longer the Render entry point.

## Run NestJS locally

From the `backend/` directory, copy `.env.example` to `.env` and set `DATABASE_URL` to Neon’s pooled URL and `DIRECT_URL` to Neon’s direct URL. Keep the SSL parameters Neon supplies. Then run:

```powershell
npm install
npm run prisma:generate
npm run build
npm run start:dev
```

Open `http://localhost:3000/` for the dashboard, `http://localhost:3000/api/docs` for interactive Swagger UI, `http://localhost:3000/api/openapi.yaml` for the raw OpenAPI YAML, and `http://localhost:3000/api/health` for the health check. The Prisma schema models the existing business tables for PostgreSQL. Run `npm run prisma:deploy` only after confirming Neon is the intended target and reviewing/backing up any data there; this applies the checked-in initial schema migration. It does not copy records from the old MySQL database.

## Run the preserved PHP server

1. For a fresh database, import `database/schema.sql`. For an existing E-TRADE database, run `database/migrations/20261217_add_categories.sql` once; it only creates the category table and adds a nullable product column, index, and foreign key.
2. Copy `.env.example` to `.env` and set the database credentials, timezone, and token lifetime.
3. Start PHP's built-in server from this directory: `php -d extension=pdo_mysql -S 127.0.0.1:8000 -t public public/index.php`. If `pdo_mysql` is already enabled in `php.ini`, you can omit `-d extension=pdo_mysql`.
4. Open `http://127.0.0.1:8000/app` for the web dashboard, `http://127.0.0.1:8000/swagger` for interactive Swagger UI, `/` for the health response, or `/docs` for the raw OpenAPI document. Swagger UI loads its CSS and JavaScript from jsDelivr, so your browser needs internet access to render the interactive page.

The PHP runtime must have both `mysqli` and `pdo_mysql` enabled. Do not expose PHP's built-in server to the public internet. Use Apache/Nginx with HTTPS and a production MySQL service for a real deployment; see `docs/requirements-design.md`.

## Deploying this PHP app to Vercel

The Vercel adapter routes the dashboard, Swagger UI, and API through `api/index.php` using the community-maintained `vercel-php` runtime configured in `vercel.json`. This runtime is not an official Vercel runtime. Set the Vercel project Root Directory to this folder (the folder containing `vercel.json`) and deploy the connected repository.

The app requires an externally hosted MySQL database; Vercel functions cannot connect to the MySQL service on your computer. Create/import the schema in a reachable MySQL service, then set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_TIMEZONE`, `TOKEN_TTL_HOURS`, and `APP_ENV=production` in the Vercel project Environment Variables. Keep `.env` out of the repository. Run the additive category migration against the hosted database if it does not already have the categories table. Redeploy after setting the environment variables. The OpenAPI server URL is relative, so Swagger uses the current deployment host.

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

## NestJS backend migration

The NestJS + Prisma backend is in `backend/`; the earlier PHP/MySQL source and schema are retained and are not used by the Render service. The dashboard is served as a static page by Nest at `/`.

The Prisma schema targets PostgreSQL on Neon. Configure `DATABASE_URL` with Neon’s pooled URL for API traffic and `DIRECT_URL` with the direct URL for Prisma CLI operations. The checked-in initial migration creates the E-TRADE tables in PostgreSQL; it does not import rows from the old MySQL database.

For local use, install Node.js 20.19 or newer, then run these commands in `backend/`:

```powershell
Copy-Item .env.example .env
# Edit .env and set both Neon connection URLs.
npm install
npm run prisma:generate
npm run build
npm run start:dev
```

Open `http://localhost:3000/` for the dashboard, `http://localhost:3000/api/docs` for interactive Swagger UI, `http://localhost:3000/api/openapi.yaml` for raw OpenAPI YAML, and `http://localhost:3000/api/health` for the health check. Keep credentials out of Git. URL-encode special characters in connection-string usernames or passwords. Review the target database before running `npm run prisma:deploy`; that command creates the schema and does not transfer existing MySQL records.

`render.yaml` describes a Render web service rooted at `backend/`. Set `DATABASE_URL` to Neon’s pooled connection string and `DIRECT_URL` to its direct connection string in Render’s secret environment settings. The build generates the Prisma client and compiles NestJS. Apply the initial migration to Neon once the target database contents have been checked. The old PHP app and MySQL schema remain present; this code change does not transfer their records to Neon.
