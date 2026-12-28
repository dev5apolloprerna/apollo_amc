# Go-live checklist

Tick every line before announcing the launch.

## Server & domains
- [ ] Two DNS records: web (`amc.…`) and API (`api.amc.…`) pointing at the server; HTTPS certificates issued (`certbot --nginx`).
- [ ] Nginx sites from `backend/deploy/nginx/` installed; `nginx -t` passes; http redirects to https.
- [ ] PHP 8.2+ with extensions: pdo_mysql, mbstring, openssl, fileinfo, gd, zip, intl, curl, xml; `upload_max_filesize=16M`, `post_max_size=64M`, `memory_limit=512M`.
- [ ] MySQL 8 database + dedicated user (not root), utf8mb4.

## Application
- [ ] `.env` from `.env.production.example`; `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`/`FRONTEND_URL` https.
- [ ] New `APP_KEY` and two different 48-byte JWT secrets — stored in the password manager.
- [ ] `AUTH_COOKIE_SECURE=true`, `AUTH_COOKIE_DOMAIN=.yourdomain`, `CORS_ALLOWED_ORIGINS=https://amc.…`.
- [ ] `php artisan migrate --force`, `db:seed --class=PermissionSeeder`, Super Admin created with a strong password.
- [ ] Web built with `VITE_API_BASE_URL=https://api.amc.…/api/v1`.
- [ ] Demo data **not** loaded on production (no `apollo_amc_demo_data.sql`).

## Email, payments, WhatsApp
- [ ] SMTP / SES configured (`MAIL_MAILER=smtp`), SPF + DKIM + DMARC records for the sending domain; test: Forgot password email arrives.
- [ ] Razorpay **live** keys + webhook `https://api.amc.…/api/v1/webhooks/razorpay` with the secret in `RAZORPAY_WEBHOOK_SECRET`; one real ₹ payment tested and refunded.
- [ ] No `*_LOCAL_SKIP_SSL_VERIFY` lines in `.env`.
- [ ] WhatsApp (optional per customer company): see `docs/integrations/whatsapp-setup.md`.

## Operations
- [ ] Cron for the scheduler installed (`backend/deploy/crontab.txt`); queue worker under Supervisor.
- [ ] `php artisan apollo:backup` works; off-site copy configured; one restore practised on a test database.
- [ ] Log rotation: `LOG_STACK=daily`, `LOG_LEVEL=warning`; disk usage alert at 80 %.
- [ ] Uptime monitor on `https://api.amc.…/api/v1/health` (expects 200) and the web URL.
- [ ] `php artisan apollo:doctor --production` → no ✘.

## Final functional smoke test (15 minutes)
- [ ] Register a new company → verify email → trial dashboard.
- [ ] Add customer → equipment → AMC contract → activate → visits planned.
- [ ] Complaint → assign → technician completes on a phone with photo + signature → report PDF.
- [ ] Quotation → customer accepts from the link → contract; invoice → payment → receipt PDF.
- [ ] Super Admin: dashboard figures, companies list, backups page.
