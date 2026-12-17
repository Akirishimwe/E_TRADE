# E-TRADE: requirements and system design

## 1. Problem and proposed solution

Small shop owners often keep product counts, sales, payment records, and expenses in separate notebooks or spreadsheets. That makes it hard to keep stock accurate, see how much was sold, or estimate profit. E-TRADE provides one web API for maintaining the catalogue and stock, recording cash and mobile money sales, recording expenses, and producing a period summary.

### Objectives

- Keep product details, selling prices, costs, and stock in one place.
- Record a sale and reduce stock as one database transaction so partial sales cannot be saved.
- Capture cash or mobile money as the sale payment method.
- Record business expenses and summarize revenue, gross profit, expenses, and net profit for a selected period.
- Restrict each shop owner to their own data and expose the API through a documented REST interface.

### Intended users

- **Shop owner:** registers, maintains products and stock, records sales and expenses, and views reports.
- **Sales clerk (future extension):** could record sales under an owner's account with limited permissions. The first version has one owner account per shop and does not implement staff roles.

## 2. Scope and requirements

### Functional requirements

1. An owner can register, sign in, retrieve their profile, and sign out.
2. An owner can create, list, view, edit, and deactivate products. Product data includes name, optional SKU/description, cost price, selling price, quantity, and low-stock threshold.
3. An owner can record a sale containing one or more products. The server validates product ownership and available stock, calculates totals from stored prices, records item price/cost snapshots and payment method, reduces stock, and records stock movements.
4. An owner can adjust stock with a reason. The API rejects an adjustment that would make stock negative.
5. An owner can create, list, view, edit, and delete expenses with a category, amount, and date.
6. An owner can list sales and inspect a sale with its line items. Sales are immutable in the first version; corrections should be handled as a future refund/void workflow so the stock and financial history stay auditable.
7. An owner can view stock movements and a date-bounded summary of sales count, revenue, gross profit, expenses, net profit, payment breakdown, and stock indicators.
8. The owner can use the browser dashboard at `/app` to sign in or register, manage products and expenses, record sales, adjust stock, and view reports through the API.
9. The owner can create, search, read, rename, and delete unused product categories. Products can optionally belong to one category, and product list searches can filter by category.

### Non-functional requirements

- Use a relational database with foreign keys and integrity constraints.
- Validate request data and return consistent JSON errors and HTTP status codes.
- Keep credentials and deployment configuration out of source control.
- Use prepared SQL statements and owner-scoped queries.
- Use database transactions and row locks for stock-changing operations.
- Store monetary amounts to two decimal places. Confirm the shop's currency before real deployment; this implementation does not assign a currency code.

## 3. Architecture and technology

The project uses PHP 8 with `mysqli`, PDO MySQL, and MySQL/InnoDB, so it can run with a standard PHP/MySQL setup such as XAMPP. `public/index.php` is the entry point and API router, `public/app.php` provides the browser dashboard at `/app`, `public/swagger.php` provides interactive API docs, `src/` contains configuration and API routing, `database/schema.sql` defines fresh-install storage, and the migration directory contains additive upgrades. Category endpoints use PDO prepared statements; existing modules continue to use their original `mysqli` architecture.

```mermaid
flowchart LR
  Owner[Shop owner client] -->|HTTPS + JSON + bearer token| API[PHP REST API]
  API --> Auth[Authentication and owner scope]
  API --> Service[Sales, inventory, expenses, reports]
  Auth --> DB[(MySQL / InnoDB)]
  Service --> DB
```

## 4. Database design

Eight related tables are implemented. Each shop-owned record carries `user_id`; foreign keys preserve relationships. The nullable product category reference keeps existing products valid and supports uncategorized products. A sale item stores the product name, price, and cost as they were at sale time so later catalogue edits do not rewrite historical sales.

```mermaid
erDiagram
  USERS ||--o{ SESSIONS : authenticates
  USERS ||--o{ PRODUCTS : owns
  USERS ||--o{ CATEGORIES : owns
  CATEGORIES o|--o{ PRODUCTS : classifies
  USERS ||--o{ SALES : records
  USERS ||--o{ EXPENSES : records
  USERS ||--o{ STOCK_MOVEMENTS : owns
  SALES ||--|{ SALE_ITEMS : contains
  PRODUCTS ||--o{ SALE_ITEMS : sold_as
  PRODUCTS ||--o{ STOCK_MOVEMENTS : changes
  SALES o|--o{ STOCK_MOVEMENTS : causes
```

| Table | Purpose and key fields |
| --- | --- |
| `users` | Owner identity, unique email, password hash |
| `sessions` | Hash of bearer token, owner, expiry |
| `products` | Owner catalogue, prices, quantity, threshold, active flag |
| `categories` | Seller-owned category name and description; unique per seller |
| `sales` | Owner, payment method, total, gross profit, timestamp |
| `sale_items` | Product snapshot, quantity, price/cost and calculated line amounts |
| `expenses` | Owner, description, category, amount, date |
| `stock_movements` | Owner, product, optional sale, signed quantity change and reason |

## 5. API contract

Base path: `/api`. JSON request and response bodies are used. Protected routes require `Authorization: Bearer <token>`. Default list limit is 100; `?limit=` accepts 1–200. Product lists accept `search=` and `category_id=`; use `category_id=none` for uncategorized products. The OpenAPI document is served at `/docs`; interactive Swagger UI is at `/swagger`.

| Method and path | Access | Purpose |
| --- | --- | --- |
| `POST /api/auth/register` | Public | Create owner and return token |
| `POST /api/auth/login` | Public | Sign in and return token |
| `GET /api/auth/me` | Owner | Current owner profile |
| `POST /api/auth/logout` | Owner | Revoke current token |
| `GET /api/categories?search=` | Owner | Search categories and see product counts |
| `POST /api/categories` | Owner | Create a category |
| `GET /api/categories/{id}` | Owner | Read a category |
| `PUT /api/categories/{id}` | Owner | Update name and description |
| `DELETE /api/categories/{id}` | Owner | Delete an unused category; returns 409 while in use |
| `GET /api/products` | Owner | List active products |
| `POST /api/products` | Owner | Create product |
| `GET /api/products/{id}` | Owner | Read product |
| `PATCH /api/products/{id}` | Owner | Update supplied product fields |
| `DELETE /api/products/{id}` | Owner | Deactivate product (204) |
| `GET /api/sales` | Owner | List recent sales |
| `POST /api/sales` | Owner | Record sale and reduce stock |
| `GET /api/sales/{id}` | Owner | Read sale and line items |
| `GET /api/expenses` | Owner | List expenses |
| `POST /api/expenses` | Owner | Create expense |
| `GET /api/expenses/{id}` | Owner | Read expense |
| `PATCH /api/expenses/{id}` | Owner | Update supplied fields |
| `DELETE /api/expenses/{id}` | Owner | Delete expense (204) |
| `POST /api/stock-adjustments` | Owner | Apply a signed quantity adjustment with reason |
| `GET /api/stock-movements` | Owner | List inventory movements |
| `GET /api/reports/summary?from=YYYY-MM-DD&to=YYYY-MM-DD` | Owner | Period summary; defaults to current month |

### Example sale

```http
POST /api/sales
Authorization: Bearer <token>
Content-Type: application/json

{"payment_method":"mobile_money","items":[{"product_id":1,"quantity":2}]}
```

The returned `total_amount` is calculated using the product's stored selling price. If stock is insufficient the API returns `409 insufficient_stock` and does not commit the sale. Product IDs from another owner are treated as unavailable.

### Error responses

Errors use `{"error":{"code":"...","message":"...","details":{}}}`. The API uses `400` for malformed JSON, `401` for a missing/expired token, `404` for an unknown route or owner-scoped record, `409` for duplicates or stock conflicts, `422` for invalid input, and `500` for unexpected/database errors. Internal exception details are not returned to clients.

## 6. Security design

- Passwords are hashed with PHP `password_hash()` and verified with `password_verify()`.
- Login issues a cryptographically random bearer token. The database stores only its SHA-256 hash; tokens expire after the configured TTL and logout revokes the current token.
- Every protected resource query includes the authenticated `user_id`, preventing one shop from reading or changing another shop's records.
- Database statements use prepared parameters. Product/expense update columns are selected from a fixed allowlist.
- Sales and stock adjustments use InnoDB transactions and row-level locks to avoid overselling under concurrent requests.
- Credentials live in `.env` (ignored by Git). Production must use HTTPS, a least-privilege database account, restricted database network access, and server-side error logging.
- Public registration is open in this student version. For a public deployment, add registration controls and rate limiting; add stronger operational monitoring and backup/restore procedures.

## 7. Local setup and deployment plan

1. For a fresh install, create a MySQL database and import `database/schema.sql`. For an existing install, run `database/migrations/20261217_add_categories.sql` once; the upgrade preserves product rows and leaves their new category unset.
2. Copy `.env.example` to `.env`; configure database access, timezone, and token lifetime.
3. Ensure PHP has both `mysqli` and `pdo_mysql` enabled. Run locally with `php -d extension=pdo_mysql -S 127.0.0.1:8000 -t public public/index.php` and inspect `/`, `/app`, and `/swagger`.
4. For deployment, provision PHP 8 with `mysqli`, MySQL, and an HTTPS domain. Point the web server document root at `public/`, place the project source outside the public document root where possible, configure production environment variables, import the schema, and allow only the application host to reach MySQL.
5. Configure TLS, production error logging, backups, and database least privilege. Confirm the currency, timezone, data retention, and public registration policy with the shop owner.
6. Demonstrate the deployed base URL and exercise registration, login, product creation, stock adjustment, sale, expense, and report flows.

No public hosting account, domain, production database, or deployment credentials were provided, so this workspace contains the deployment-ready API source and deployment procedure rather than a live public URL.

## 8. Presentation and demonstration outline

1. Explain the shop's record-keeping and stock-tracking problem, intended user, and E-TRADE objectives.
2. Show the ERD and explain owner relationships, price snapshots, and stock movement history.
3. Demonstrate the documented endpoints: register/login; create a product; record cash and mobile money sales; show stock decrease; add an expense; view a period report.
4. Show a rejected sale when stock is insufficient, an unauthenticated request, and an owner-scoped record lookup.
5. Explain prepared statements, password/token storage, authorization, transactions, and deployment configuration.

## 9. Assessment brief mapping and assumptions

| Brief section | Project evidence |
| --- | --- |
| Task 1: problem and requirements (4) | Sections 1–2 |
| Task 2: relational design and implementation (7) | `database/schema.sql`, section 4 |
| Task 3: REST design and CRUD (12) | `src/api.php`, section 5, `openapi.yaml` |
| Task 4: security (7) | `src/bootstrap.php`, section 6 |
| Task 5: API documentation (5) | `openapi.yaml`, served at `/docs` |
| Task 7: deployment (5) | Section 7 and local run instructions |
| Task 8: presentation/demo (10) | Section 8 |

The supplied assessment numbering moves from Task 5 directly to Task 7; no Task 6 requirements were visible in the brief. Source organization is covered under Task 3. The project treats expenses as reducing net profit, reports gross profit from sale-time price/cost snapshots, and leaves currency unspecified because the short description does not state one. Staff roles, supplier purchasing, refunds, and live hosting are outside this first version.
