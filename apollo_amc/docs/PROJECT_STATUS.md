# PROJECT_STATUS — Apollo AMC

_Last updated: 9 Dec 2026 · Current phase: **Phase 7 – Flutter mobile app (code complete; all 7 planned phases delivered)**. Next: run the tests, build the app on a phone, then production deployment (go-live checklist) and a pilot._

## Completed (Phase 1)

| Area | Delivered |
|---|---|
| Planning | Functional requirements, ER diagram (all phases), module dependencies, API endpoint inventory, role–permission matrix, web page inventory, milestones, business rules + 12 open questions, dependency versions, auth workflow, deployment guide |
| Project setup | `backend/`, `web/`, `mobile/`, `docs/` layout; `.env.example` (+ staging/production templates) with no secrets |
| Multi-tenancy | `TenantContext` (request-scoped), `BelongsToCompany` global scope that fails closed, immutable `company_id`, 404 for foreign IDs, per-company unique keys |
| JWT auth | Separate admin/company audiences **and** secrets; 15-min access tokens; opaque refresh tokens (hashed) with rotation + reuse detection; session revocation honoured on every request; device/session list & remote sign-out; login rate limit + account lockout; timing-safe unknown-email handling; forgot/reset password (revokes all sessions); email verification |
| RBAC | Permission registry (23 company modules + 12 platform keys), 4 seeded system roles, custom roles CRUD, platform permissions blocked from company roles, cached effective permissions, audit trail of permission changes |
| API conventions | `/api/v1`, standard success/error envelope, consistent status codes, JSON-only, security headers, no stack traces when `APP_DEBUG=false`, CORS with credentials |
| Web | Design tokens (navy/teal), UI kit, responsive collapsible shell, separate Super Admin and company auth contexts, in-memory access tokens, cookie refresh with CSRF + cross-tab lock, route guards, login (with company picker), forgot/reset/verify pages, roles list + permission-matrix editor, signed-in devices page, role-based landing pages, 403/404 pages |
| Ahead of schedule | `GstCalculator` (GST-inclusive extraction, CGST/SGST/IGST, integer paise) — used in Phase 2 |

## Completed (Phase 2 — SaaS administration)

| Area | Delivered |
|---|---|
| Registration | 4-step wizard (account, company, business, confirm) → email verification → company activated → 7-day trial. Indian mobile/PIN/GSTIN validation, GSTIN–state match, duplicate email/mobile/GSTIN and disposable-email blocking, 10/hour/IP limit. Industry template copied in (equipment categories, custom fields, AMC types, service types, checklists). Local dev shows a "verify now" link (no mail server needed). |
| Trial & subscription rules | Trial limits/length from settings; effective status computed from dates (trial, active, expiring soon, grace, expired); read-only after expiry (`subscribed` middleware ready for Phase 3 write routes); usage vs limits; daily sweep + 15/7/3/1/0-day reminder emails (sample companies skipped). |
| Plans & checkout | Public pricing page and in-app subscription page; GST-inclusive prices from DB with taxable/GST breakup; Razorpay Checkout (server-side order, signature + payment verification, auto-capture); local payment simulator when keys are absent; downgrade blocked if usage exceeds the new plan. |
| Activation | Single idempotent activation service (order row lock; duplicate webhooks/double clicks safe); same-plan renewal extends from paid-through; plan switch credits unused days; renewal logs; audit entries. |
| GST invoices | Numbered AI/SAAS/2026-27/00001 per financial year; CGST+SGST or IGST by place of supply; PDF with amount in words; company and admin download. |
| Webhooks | `/webhooks/razorpay` HMAC-verified, stored with unique event id, idempotent; payment.failed recorded. |
| Super Admin | Dashboard (12 cards incl. MRR/ARR excl. GST vs cash collections; 8 interactive charts with drill-down; date/industry/plan filters); companies list/search/filter/detail; suspend (signs out users) / activate / manual extension; plan price, limit and status editor; trial settings; payments list with invoice PDFs. |

## Completed (Phase 3 — Core AMC)

| Area | Delivered |
|---|---|
| Company & branches | Profile, GSTIN/state, time zone, financial-year start, date format, logo upload (served through a public id), document prefix, bank details, terms, PDF footer, default AMC GST rate. Branch CRUD with plan limit; delete blocked while in use. |
| Employees | Add (new or existing Apollo user), roles, branch restriction, designation/code; owner keeps Company Admin; last active admin protected; deactivate signs out all sessions; admin password reset; welcome email; staff plan limit. |
| Customers | Codes CUST-00001; business/individual; Indian mobile, GSTIN (state auto-filled), PIN validation; live duplicate warning (mobile/email/GSTIN) and server-side 409 with "save anyway"; multiple locations and contacts; archive/restore; delete only when unused; branch scoping; filters and sorting. |
| Equipment | Asset codes EQ-00001 with QR id; types with custom fields (text/number/date/drop-down/yes-no/long text, required, units, ordering); location must belong to the customer; warranty periods with active/expiring (30 days)/expired status; AMC coverage shown per asset; filters by warranty and AMC coverage. |
| AMC contracts | AMC types; numbered AMC/2026-27/00001; multi-asset; GST exclusive/inclusive/exempt pricing in paise with live preview; overlap detection with approval + coverage notes; draft → activate (active-AMC plan limit) → expiring soon → expired; suspend/resume/cancel with reason; only terms/manager/notes editable after activation; branded A4 PDF with amount in words; daily status sweep. |
| Excel import | Templates for customers, customer locations, equipment and AMC contracts; upload → validate every row → preview (new/update/skip/problem) → confirm; skip or update duplicates; plan-capacity check; problem-row Excel report (formula-safe); history. Max 5,000 rows / 10 MB. |
| Web | Company & branches, Employees, Customers (list/form/detail with tabs), Equipment types, Equipment (list/form with dynamic fields/detail), AMC types, AMC contracts (list/form/detail), Excel import wizard; new AMC menu section; write buttons hidden when the subscription is read-only or the role lacks permission. |

## Completed (Phase 4 — Field service)

| Area | Delivered |
|---|---|
| Visit planning | Activating an AMC contract plans its preventive visits across the period (calendar months for monthly/quarterly/half-yearly/yearly, Sunday → Monday, past dates skipped). Re-plan replaces only open future visits without a report. Contract suspend → visits on hold; resume → back; cancel → future visits cancelled. Numbering SV/2026-27/00001. |
| Visits | List with filters, month calendar, bulk assign, technician workload per day, assign/reassign (history kept), reschedule with reason, customer confirmed, cancel, overdue sweep (daily + on first view each day), status history. |
| Complaints | CMP/2026-27/00001; AMC + warranty coverage check (breakdown-visit allowance, parts coverage), chargeable flag; response deadline from the contract's response time or priority (4/8/24/48 h); assign creates/moves the breakdown visit; status flow with reasons for reopen/cancel; photos/PDF attachments; deadline badges; sorted by urgency. |
| Technician app (mobile web) | My jobs (today, in progress, overdue, next 7 days), call/directions, start visit with GPS, checklist (yes/no, pass/fail, good/average/poor, readings with normal range, choices, text, N/A, remarks), work notes, parts, before/after photos (compressed on the phone), customer signature or verbal OK, follow-up flag, draft kept on the device until submitted. |
| Service reports | SR/2026-27/00001 created in one transaction with the visit completion and complaint update; detail view with flagged answers, parts, photos, signature; manager approval; branded PDF. |
| Checklists | Versioned templates per equipment type/service type; default per equipment type; editing questions publishes a new version so old reports stay intact; service types. |
| QR | Printable QR sticker per equipment; public page shows company, coverage and last service (no customer data) and accepts a service request (rate-limited, honeypot, 12 h de-duplication). |
| Dashboard | Live operations panel: visits today/overdue/unassigned, open & overdue complaints, active and expiring AMCs, today's visits, urgent complaints. |

## Completed (Phase 5 — Renewals, billing, notifications, reports)

| Area | Delivered |
|---|---|
| Renewals | Contracts ending within 90 days enter the pipeline automatically (owner = service manager / account manager); statuses from not contacted to renewed/lost; follow-up log with next date; proposed value; one-click renewal quotation or direct renewal (draft contract starting the day after, same equipment and terms); activating it marks the renewal "renewed" and the old contract "renewed" when it ends. |
| Quotations | QT/2026-27/00001; line items with HSN/SAC, quantity, rate, line and overall discount, GST 0–28%; GST-exclusive or inclusive; CGST+SGST vs IGST from place of supply; live totals; send by email with a customer link (copy / WhatsApp share); customer views, accepts (name + consent) or declines online; expiry; convert to draft AMC contract (new/renewal) or to an invoice. PDF. |
| Invoices | Company prefix (Settings → document prefix) or INV; issued with number at creation; from AMC contract (one click), quotation or manual; due date; cancel only while unpaid (number kept); PDF with GST split and amount in words. |
| Payments | RCPT numbers; UPI/bank/cash/cheque/card; cannot exceed invoice balance; invoice and contract paid/partly paid status follow payments; bounced/refunded/cancelled reverse automatically; receipt PDF. |
| Notifications | 13 events (job assigned, visit reminder, service completed, overdue visit, complaint registered/escalated, AMC expiring/expired, renewal follow-up, quotation, invoice, payment receipt, payment reminder); email + in-app bell; per-event on/off; editable wording with variables; delivery log; hourly reminder job with de-duplication and 08:00–20:00 window for customers. WhatsApp/SMS: not connected yet (logged as skipped). |
| Reports | Period KPIs (money, contracts, renewal rate, visits on time, complaint deadlines), 12-month charts, technician performance, receivables ageing, top customers; Excel exports (contracts, renewals, visits, complaints, invoices, payments, outstanding) with formula-injection protection; financial figures only for roles with reports.financial. |

## Completed (Phase 6 — Hardening & launch)

| Area | Delivered |
|---|---|
| WhatsApp | Meta WhatsApp Cloud API per company (own number): connection check, encrypted token/app secret, per-event approved-template mapping with ordered values, sending for every notification event (customers and staff), test message, delivery/read status webhook with signature check, message log and monthly usage; plan feature (Business/Enterprise, all during trial). |
| Backups | `apollo:backup` — mysqldump (auto-detected, incl. WAMP) or built-in PHP dump + private files → zip; nightly 02:30; retention; Super Admin page to run/download; off-site options (S3 disk / rclone script); restore guide. |
| Security | Review document (docs/security/security-review.md); heavy-endpoint rate limit; CSP/Permissions-Policy/X-Request-Id headers; branch scope fix on complaint coverage; activity log viewer; `apollo:doctor --production` go-live checks (debug, https, secure cookies, secrets, CORS, mail, scheduler heartbeat, backups, SSL bypass). |
| Deployment | `backend/deploy/`: Nginx (API + web with CSP), Supervisor worker, cron, release script (`deploy.sh`), off-site backup script; go-live checklist; WhatsApp setup guide; updated deployment guide. |
| Local | START.bat also starts the scheduler ("Reminders" window). |

## Completed (Phase 7 — Flutter mobile app)

| Area | Delivered |
|---|---|
| App (`mobile/`) | Flutter app for Android (iOS-ready): sign-in with company choice, secure refresh token, automatic token refresh, server address setting, read-only notice, role-based tabs. |
| Technician | My jobs with counts and filters, job details with call/directions, start with GPS, complete job (checklist of every question type with N/A, work notes, parts, before/after photos from camera/gallery, customer signature/verbal/none, next service date, follow-up), photos kept until upload, **offline queue** that uploads automatically. |
| Manager / office | Overview (today, overdue, unassigned, SLA breached, expiring AMCs, today's visits, urgent complaints), all visits with Unassigned filter + assign with workload, complaints search/filters, new complaint with live AMC/warranty coverage, assign/reassign, status changes. |
| Alerts | In-app alerts with unread badge, open the job/complaint from an alert, mark all read. |
| Server | `POST/DELETE /devices` (push tokens), public `GET /app-config` (version gate), Firebase Cloud Messaging HTTP v1 push for every in-app notification when `FIREBASE_CREDENTIALS` is set; dead tokens removed. Docs: `mobile/README.md`, `docs/integrations/mobile-app.md`. |

## Database changes
**4 Dec 2026 — full schema for all phases.** 89 tables in 9 migration files (platform & identity, RBAC, auth & audit, SaaS billing, customers & equipment, AMC & service, renewals & commercial, notifications & system, Laravel queue/cache), matching `backend/database/sql/apollo_amc_schema.sql` exactly (importable MySQL 8 script with reference data and a pre-filled `migrations` table) and `apollo_amc_demo_data.sql` (demo logins, local/staging only).
- 70 new Eloquent models (fillable, casts, belongsTo/hasMany relations, `BelongsToCompany` tenant scope, `HasPublicId` ULIDs for public links).
- Reference data (permissions, 4 plans with GST-inclusive prices/limits/features, Apollo 18% GST settings, trial/grace/reminder settings, 16 industry templates, 17 email templates) in `database/seeders/data/reference.json` + `ReferenceDataSeeder`, identical to the SQL file.
- Verified: SQL loads cleanly with foreign keys enforced (SQLite check); `SchemaSyncTest` guards SQL ↔ migrations drift.
- Controllers/services for Phase 2–5 modules are **not** written yet — the tables and models are ready for them.

## Available API endpoints
Admin: `POST /admin/auth/login|refresh|logout`, `GET /admin/auth/me|sessions`, `DELETE /admin/auth/sessions/{id}`
Company: `POST /auth/login|refresh|logout|forgot-password|reset-password|verify-email|resend-verification`, `GET /auth/me|sessions`, `DELETE /auth/sessions/{id}`
RBAC: `GET /permissions`, `GET|POST /roles`, `GET|PUT|DELETE /roles/{id}`
Phase 2: plans, subscription, checkout, invoices, Super Admin platform. Phase 3: company, branches, employees, customers, locations, equipment types, equipment, warranties, AMC types, AMC contracts, imports — full list in `docs/api/04-api-inventory.md` (120 routes).
Spec: `docs/api/openapi.yaml`.

## Test results

| Suite | Status |
|---|---|
| Unit tests incl. schema sync (`php tests/standalone/run.php`) | ✅ 11/11 passing |
| Phase 7 feature tests (mobile login + body refresh token rotation, /app-config, device registration, FCM push on job assignment with unregistered-token clean-up) | ⏳ Written (2 tests), run with `php artisan test` |
| Flutter app | ⏳ Written; no Flutter SDK in the build workspace — run `flutter create .`, `flutter pub get`, `flutter analyze`, `flutter run` locally (see `mobile/README.md`) |
| Phase 6 feature tests (WhatsApp connect/send/webhook signature/verify, backup zip contents + admin download + path safety, activity log + security headers + permissions) | ⏳ Written (3 tests), run with `php artisan test` |
| Phase 5 feature tests (quotation GST intra/inter-state + send + public accept + convert, invoice/payments/overpay/bounce/cancel rules + PDFs, renewal pipeline → renewed, notifications inbox/preferences/template override/idempotent reminders, reports + export + permissions) | ⏳ Written (5 tests), run with `php artisan test` |
| Phase 4 feature tests (visit planning/re-plan/suspend, complaint coverage + assignment + technician-only visibility + report with signature + PDF + approval + close/reopen rules, required checklist answers + versioning, overdue sweep + dashboard, public QR page privacy + request de-duplication, cross-tenant visits) | ⏳ Written (6 tests), run with `php artisan test` |
| Phase 3 feature tests (customer codes/duplicates/archive, equipment ownership + warranty status, AMC pricing/overlap/activation/PDF, cross-customer and cross-tenant isolation, Excel import, read-only after expiry) | ⏳ Written (6 tests), run with `php artisan test` |
| Phase 2 feature tests (registration flow & validation, GST catalogue, idempotent activation, renewal extension, IGST, webhook signature/duplicates, invoice tenant isolation, read-only after expiry, Super Admin companies/dashboard/suspend/plan edit) | ⏳ Written (13 tests), run with `php artisan test` |
| Web syntax (esbuild) + partial type-check | ✅ all files parse; no type errors in app code (library types unavailable in build workspace) |
| PHP syntax lint (all backend files) | ✅ clean |
| OpenAPI YAML parse | ✅ valid |
| Laravel feature tests (36 tests: login, lockout, rate limit, expiry, refresh rotation/reuse, logout revocation, cookie+CSRF, password reset, sessions, admin/company boundary, forged tokens, cross-tenant list/show/update/delete, ignored `company_id`, fail-closed scope, RBAC) | ⏳ **Written, not yet run** — the build workspace had no network for `composer install`. Run `php artisan test` locally/CI. |
| Web typecheck / vitest (refresh single-flight, CSRF header) | ⏳ Written, not yet run (`npm install` unavailable in build workspace) |

Phase 1 is not marked done until both ⏳ rows are green.

## Known issues / notes
- First `composer install` / `npm install` may surface minor version-compatibility fixes; the chosen versions are listed in `docs/09-tech-stack-versions.md`.
- Redis is optional: local/WAMP uses the database cache and queue (`predis/predis` included); production can switch to `ext-redis` with `REDIS_CLIENT=phpredis`.
- Multi-tab refresh relies on `navigator.locks` (all evergreen browsers); older browsers fall back to per-tab single-flight.
- Database: **no new migrations in Phases 3–7** — all tables existed since Phase 1.
- Emails: set real SMTP in `.env` (`MAIL_MAILER=smtp`, host/port/user/password) to send; with `MAIL_MAILER=log` they are written to `storage/logs/laravel.log`.
- Reminders need the Laravel scheduler running (`php artisan schedule:work` locally, cron `* * * * * php artisan schedule:run` on the server).
- Service photos, signatures and complaint files are stored on the private `local` disk under `storage/app/private/service` and `.../complaints`; they are served only through authenticated endpoints.
- Email/WhatsApp notifications for assignments and complaint updates come with the notifications module in Phase 5.
- Logos and import files are stored on the private `local` disk (`storage/app/private`).

## Pending modules
None of the 7 planned phases. Post-launch backlog below.

## Next development tasks (launch)
1. Run `php artisan test` (82 tests) locally; fix anything reported. Build the mobile app (`mobile/README.md`) and test both technician and manager logins on a phone.
2. Set up the production server with `backend/deploy/` and `docs/deployment/go-live-checklist.md`; `apollo:doctor --production` all green.
3. Configure SMTP (with SPF/DKIM), Razorpay live keys + webhook, off-site backups; practise one restore.
4. Pilot with 2–3 AMC companies for two weeks; collect feedback.
5. Mobile: add Firebase (push) and publish to the Play Store with a signed release build; set `MOBILE_MIN_VERSION` when forcing updates.
6. Post-launch: 2-factor login, customer portal, data-retention purge job.
