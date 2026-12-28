# Deployment Guide (Ubuntu 24.04 · Nginx · PHP-FPM 8.3 · MySQL 8 · Redis 7)

Domains are configuration, not code. Example layout:

| Environment | Web | API |
|---|---|---|
| Production | amc.apolloinfotech.com | apiamc.apolloinfotech.com |
| Staging | stagingamc.apolloinfotech.com | stagingapiamc.apolloinfotech.com |

## 1. Server packages

```bash
sudo apt update && sudo apt install -y nginx mysql-server redis-server supervisor unzip git \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash - && sudo apt install -y nodejs
```

MySQL: create database `apollo_amc` (utf8mb4 / utf8mb4_unicode_ci) and a dedicated user with privileges on that schema only.

## 2. Backend

```bash
cd /var/www/apollo-amc/backend
composer install --no-dev --optimize-autoloader
cp .env.production.example .env        # then fill DB_*, REDIS_*, MAIL_*, secrets
php artisan key:generate
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # → JWT_COMPANY_SECRET
php -r "echo base64_encode(random_bytes(48)).PHP_EOL;"   # → JWT_ADMIN_SECRET (must differ)
php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
SUPERADMIN_EMAIL=… SUPERADMIN_PASSWORD=… php artisan db:seed --class=PlatformAdminSeeder --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan event:cache
sudo chown -R www-data:www-data storage bootstrap/cache && sudo chmod -R ug+rwX storage bootstrap/cache
```

Run `PermissionSeeder` after every deployment that adds permissions (it is idempotent).

### Nginx — API

```nginx
server {
    listen 443 ssl http2;
    server_name apiamc.apolloinfotech.com;
    root /var/www/apollo-amc/backend/public;
    index index.php;
    client_max_body_size 20m;

    ssl_certificate     /etc/letsencrypt/live/apiamc.apolloinfotech.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/apiamc.apolloinfotech.com/privkey.pem;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_hide_header X-Powered-By;
    }
    location ~ /\.(?!well-known) { deny all; }
}
server { listen 80; server_name apiamc.apolloinfotech.com; return 301 https://$host$request_uri; }
```

### Queue workers — `/etc/supervisor/conf.d/apollo-amc-worker.conf`

```ini
[program:apollo-amc-worker]
command=php /var/www/apollo-amc/backend/artisan queue:work redis --sleep=1 --tries=3 --backoff=10 --max-time=3600
process_name=%(program_name)s_%(process_num)02d
numprocs=2
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/apollo-amc/backend/storage/logs/worker.log
```

`sudo supervisorctl reread && sudo supervisorctl update`. After each deploy: `php artisan queue:restart`.

### Scheduler — `crontab -u www-data -e`

```cron
* * * * * cd /var/www/apollo-amc/backend && php artisan schedule:run >> /dev/null 2>&1
```

## 3. Web (React SPA)

```bash
cd /var/www/apollo-amc/web
cp .env.example .env.production
# VITE_API_BASE_URL=https://apiamc.apolloinfotech.com/api/v1
npm ci && npm run build      # outputs web/dist
```

```nginx
server {
    listen 443 ssl http2;
    server_name amc.apolloinfotech.com;
    root /var/www/apollo-amc/web/dist;

    ssl_certificate     /etc/letsencrypt/live/amc.apolloinfotech.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/amc.apolloinfotech.com/privkey.pem;

    add_header X-Frame-Options DENY always;
    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    location /assets/ { expires 1y; add_header Cache-Control "public, immutable"; try_files $uri =404; }
    # SPA fallback: refreshing /dashboard, /admin/login etc. must not 404.
    location / { try_files $uri $uri/ /index.html; add_header Cache-Control "no-cache"; }
}
```

### Cross-subdomain auth cookies
With web and API on different subdomains set in the API `.env`:
`AUTH_COOKIE_DOMAIN=.apolloinfotech.com`, `AUTH_COOKIE_SECURE=true`, `CORS_ALLOWED_ORIGINS=https://amc.apolloinfotech.com`, `FRONTEND_URL=https://amc.apolloinfotech.com`.
The refresh cookie stays HttpOnly and path-scoped to `/api/v1/auth`; the CSRF cookie is readable by the web app on the shared parent domain.

## 4. TLS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d amc.apolloinfotech.com -d apiamc.apolloinfotech.com
```

## 5. Backups

Built in: `php artisan apollo:backup` (database + uploaded files → zip) runs nightly at 02:30 through the scheduler and keeps 14 days. Copy backups off the server (`BACKUP_DISK=s3` or `deploy/backup-offsite.sh`). Restore steps: `docs/deployment/backup-restore.md`.

Ready-made server files (Nginx, Supervisor, cron, release script) are in `backend/deploy/`. Before go-live run `php artisan apollo:doctor --production` and work through `docs/deployment/go-live-checklist.md`.

## 6. Staging vs production procedure

1. Merge to `develop` → deploy to staging with `.env.staging.example` values, run migrations, run the full test suite + smoke test (login on both portals, refresh, logout).
2. Tag release on `main` → put production in maintenance (`php artisan down --secret=…`), pull, `composer install --no-dev`, `migrate --force`, seed permissions, cache config/routes, `queue:restart`, build web, `php artisan up`.
3. Roll back: redeploy previous tag; migrations in this project are written with working `down()` methods but prefer forward fixes for data migrations.

## 7. Logging & monitoring
`LOG_STACK=daily`, `LOG_LEVEL=warning` in production; add Sentry/Bugsnag DSN when chosen. Monitor `failed_jobs`, Supervisor worker health and Redis memory. Payment webhooks (Phase 2) must be reachable at `https://apiamc…/api/v1/webhooks/razorpay`.
