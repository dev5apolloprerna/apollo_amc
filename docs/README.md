# Apollo AMC

**Manage Every Customer. Every Asset. Every Service. Every Renewal.**

Multi-tenant Annual Maintenance Contract & Field Service Management SaaS by Apollo Infotech.

| Folder | What | Stack |
|---|---|---|
| `backend/` | REST API (`/api/v1`) | Laravel 12, PHP 8.3, MySQL 8, Redis, JWT |
| `web/` | Super Admin, Company and Technician portals | React 18, Vite 6, TypeScript, Tailwind, TanStack Query |
| `mobile/` | Android app (Phase 7, after the web APIs pass testing) | Flutter |
| `docs/` | Requirements, ER diagram, API, permissions, deployment | Markdown + OpenAPI 3.1 |

Current status: see [`PROJECT_STATUS.md`](PROJECT_STATUS.md).

## Quick start (local)

Prerequisites: PHP 8.2+ with `pdo_mysql`, `redis`, `mbstring`, `openssl`; Composer 2; Node 20+; MySQL 8; Redis.

```bash
# API
cd backend
composer install
cp .env.example .env
php artisan key:generate
# set DB_* and generate the two JWT secrets (they must differ):
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # JWT_COMPANY_SECRET
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # JWT_ADMIN_SECRET
# optional first Super Admin: SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD (12+ chars)
php artisan migrate --seed          # permissions, super admin, demo company (local only)
php artisan serve                   # http://localhost:8000
php artisan queue:work              # second terminal (emails)

# Web
cd ../web
cp .env.example .env
npm install
npm run dev                         # http://localhost:5173 (proxies /api → :8000)
```

Local demo logins (created by `DemoCompanySeeder`, password `Password@123`):
`owner@demo.apolloamc.test` (Company Admin), `manager@…`, `office@…`, `tech@demo.apolloamc.test` (Technician) at <http://localhost:5173/login>.
Super Admin signs in at <http://localhost:5173/admin/login> with the `SUPERADMIN_*` credentials.

## Tests

```bash
cd backend && php artisan test            # feature + unit (SQLite in-memory)
cd backend && php tests/standalone/run.php # domain unit tests, no Composer needed
cd web && npm run typecheck && npm test
```

## Architecture in one paragraph

Shared MySQL database; every tenant table has `company_id`. The company is never taken from the request: `AuthenticateJwt` verifies the access token (audience-specific secret), checks the session is live, re-loads the membership named in the token and confirms it belongs to that user and company, then sets `TenantContext`. Tenant models use the `BelongsToCompany` global scope, which fails closed (returns nothing) when no tenant is set, so another company's ID resolves to 404. Super Admin and company users have separate tables, endpoints, JWT audiences, secrets and refresh cookies. Business logic lives in services (`app/Services`) and framework-free domain classes (`app/Domain`) so the web app, the Flutter app, jobs and imports all share it.

Key docs: [requirements](docs/01-functional-requirements.md) · [ER diagram](docs/database/02-er-diagram.md) · [modules](docs/03-module-dependencies.md) · [API inventory](docs/api/04-api-inventory.md) · [OpenAPI](docs/api/openapi.yaml) · [permissions](docs/05-role-permission-matrix.md) · [pages](docs/06-web-page-inventory.md) · [milestones](docs/07-milestones.md) · [rules & open questions](docs/08-business-rules-and-decisions.md) · [versions](docs/09-tech-stack-versions.md) · [auth flow](docs/workflows/authentication.md) · [deployment](docs/deployment/deployment.md)
