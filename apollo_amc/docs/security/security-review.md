# Security review — Apollo AMC (Phase 6, Dec 2026)

Scope: Laravel API (`backend/`), React web app (`web/`), public pages (QR, quotation link), integrations (Razorpay, WhatsApp), deployment files. Method: code review of every route group, middleware, service and public endpoint against OWASP ASVS L2 / OWASP API Top 10, plus the automated tests listed at the end.

## Summary

| Area | Result |
|---|---|
| Tenant isolation | ✅ `BelongsToCompany` global scope fails closed; IDs from other companies return 404; company_id never accepted from requests (tests: CrossTenantIsolationTest, Core/Field/Commercial cross-tenant cases) |
| Authentication | ✅ separate admin/company JWT audiences and secrets, 15-min access tokens, rotating refresh tokens with reuse detection, lockout + rate limits, HttpOnly refresh cookie + CSRF double-submit |
| Authorisation | ✅ `perm:` middleware on every company route; row-level rules for technicians (own visits/complaints only) and branch restrictions; financial reports behind `reports.financial` |
| Input validation | ✅ every write validated server-side; money in integer paise; GST maths server-side only |
| Files | ✅ uploads stored on the private disk, served only through authenticated endpoints; image/PDF type + size limits; Excel exports formula-injection safe |
| Public endpoints | ✅ QR page and quotation link use unguessable 26-char ids, no customer contact data, rate-limited (10 POST/hour/IP), honeypot, de-duplication |
| Webhooks | ✅ Razorpay and WhatsApp signatures verified with constant-time comparison; idempotent processing |
| Secrets | ✅ none in code; WhatsApp tokens/app secrets encrypted at rest (APP_KEY); never returned by the API |
| Transport/headers | ✅ HSTS (production), nosniff, frame DENY, CSP on API JSON, Permissions-Policy, request id |
| Audit | ✅ append-only audit log (updates/deletes blocked in the model), viewable by company admins (Settings → Activity log) |

## Changes made in this phase

1. **Throttling of expensive endpoints** — new `heavy` limiter (30/min per user) on PDFs, Excel exports, imports, QR images, report submission, WhatsApp test and backups, on top of the general 240/min API limit.
2. **Security headers** — `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` on JSON, `Permissions-Policy`, `X-Request-Id` (also added to every log line for support).
3. **Branch scope** on the complaint coverage lookup (a branch-restricted user could previously preview coverage of equipment in another branch of the same company).
4. **Go-live checks** — `php artisan apollo:doctor --production` fails if debug is on, URLs are not https, cookies are not Secure, JWT secrets are short, CORS is open, mail is not configured, the scheduler is not running, there is no recent backup, or local SSL bypass switches are still set.
5. **Activity log** viewer for company admins (`audit_logs.view`).
6. **Backups** (`apollo:backup`) with retention and Super Admin download; see `docs/deployment/backup-restore.md`.

## Residual risks / recommendations

| # | Risk | Recommendation | Owner |
|---|---|---|---|
| R1 | Backups on the same server by default | Set `BACKUP_DISK=s3` (needs `composer require league/flysystem-aws-s3-v3`) or run `deploy/backup-offsite.sh` nightly | Ops |
| R2 | Mail sent synchronously in the request | Fine at launch volume; switch to a queued mailer + worker when sending > ~200 emails/hour | Dev |
| R3 | No 2-factor login | Add TOTP for Company Admin and Super Admin (planned post-launch) | Dev |
| R4 | Dependency vulnerabilities | Run `composer audit` and `npm audit --omit=dev` before each release; enable GitHub Dependabot | Dev |
| R5 | Customer data retention after subscription ends | Policy says 180 days (`data_retention_days_after_expiry`); add the purge job before the first account reaches that date | Dev |
| R6 | WhatsApp tokens are long-lived | Use a System User token limited to the WhatsApp business account; rotate yearly | Customer |
| R7 | Web CSP allows `'unsafe-inline'` styles | Needed by charts/toasts; scripts remain `'self'` only | — |

## Verification

- `php artisan test` — 80 feature tests incl. tenant isolation, permission boundaries, webhook signatures, public-page privacy, backups.
- `php artisan apollo:doctor --production` on the server — all green before go-live.
- Manual: try another company's IDs in URLs (expect 404), technician opening `/visits/<other id>` (404), expired subscription writes (403 read-only).

## Phase 7 additions (mobile)

* Mobile refresh tokens are returned in the body only when `X-Client-Type: mobile` is sent, stored in Android encrypted shared preferences / iOS Keychain (`flutter_secure_storage`), rotated on every refresh; the old token stops working (covered by `MobileApiTest`).
* Access tokens live in memory only. A 401 triggers one shared refresh; if that fails the app signs out.
* `POST /devices` moves a push token to the signed-in user (a phone belongs to one person); `DELETE /devices` only removes the caller's own token.
* Firebase service-account JSON is read from a path outside the web root; push failures never break the request (logged at info/warning).
* `android:usesCleartextTraffic="true"` is for local testing only — set it to `false` for store builds and use https.

