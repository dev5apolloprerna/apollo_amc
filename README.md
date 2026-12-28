# Apollo AMC — Laravel 12 REST API

## Quick start (Windows / WAMP or any PC)

```bash
composer install
php artisan apollo:install --demo     # fixes .env, JWT secrets, cache/queue, migrates, seeds, creates logins
php artisan serve                     # or double-click start-api.bat
```

Then start the web app (folder `web/`): `start-web.bat`, or `npm install` and `npm run dev`. Open <http://localhost:5173/login>.

When something isn't working, run `php artisan apollo:doctor`. It lists each problem and how to fix it. You can also open <http://127.0.0.1:8000/api/v1/health> in a browser.
To create a Super Admin or reset its password: `php artisan apollo:super-admin you@example.com`.

> This Laravel app is the API only. Opening `http://127.0.0.1:8000/login` in a browser redirects you to the web app.
> API endpoints live under `/api/v1/...`, and most of them only accept POST/PUT, so opening them in a browser tab shows an error.

## Setting up the database: choose one route

### Route A: import the SQL file (phpMyAdmin, MySQL Workbench or the CLI)

```bash
mysql -u root -p -e "CREATE DATABASE apollo_amc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p apollo_amc < database/sql/apollo_amc_schema.sql      # all 89 tables + reference data
mysql -u root -p apollo_amc < database/sql/apollo_amc_demo_data.sql   # optional: demo logins (local/staging only)
```

The schema file also fills Laravel's `migrations` table. After the import, `php artisan migrate` reports *Nothing to migrate*, and any migrations added later run normally.

### Route B: Laravel migrations

```bash
php artisan migrate --seed     # PermissionSeeder + ReferenceDataSeeder + PlatformAdminSeeder (+ demo data when APP_ENV=local)
```

Both routes produce the same schema. `tests/Unit/SchemaSyncTest.php` fails if the SQL file and the migrations drift apart.

## Running the app

```bash
composer install                 # downloads vendor/ (not included in the zip)
cp .env.example .env && php artisan key:generate
# set DB_*; generate the two JWT secrets (they must be different):
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # JWT_COMPANY_SECRET
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # JWT_ADMIN_SECRET
php artisan serve
php artisan queue:work
```

Demo logins (from `apollo_amc_demo_data.sql`):

| Portal | Email | Password |
|---|---|---|
| Super Admin `/admin/login` | admin@apolloamc.test | Admin@Demo2026! |
| Company `/login` | owner@ / manager@ / office@ / tech@demo.apolloamc.test | Password@123 |

## Where things live

| Path | Contents |
|---|---|
| `app/Domain` | Framework-free business rules (permission registry, GST calculator) |
| `app/Services` | Auth (JWT, sessions, recovery), RBAC, audit, tenant provisioning |
| `app/Http` | Controllers, form requests, resources, middleware (`jwt:company`, `jwt:admin`, `perm:*`) |
| `app/Models` | 81 Eloquent models. Tenant models use `BelongsToCompany`; public-link models use `HasPublicId` |
| `database/migrations` | 9 migration files covering all 89 tables |
| `database/sql` | Importable MySQL schema and demo data |
| `database/seeders` | Permissions, reference data (`data/reference.json`), Super Admin, demo company |
| `tests` | Feature tests (auth, tenancy, RBAC) and unit tests (GST, permissions, schema sync) |

## Tests

```bash
php artisan test                 # full suite (SQLite in memory)
php tests/standalone/run.php     # unit tests without Composer
```
# apollo_amc
