# REST API Endpoint Inventory (`/api/v1`)

Legend — **Auth**: `A` admin JWT, `C` company JWT, `P` public, `W` webhook signature. **Status**: ✅ implemented in Phase 1, ⏳ planned (phase number).

All responses use the envelope `{success, message, data, meta}`. Lists accept `page`, `per_page` (≤100), `sort`, `filter[...]`, `search`, and return `meta.pagination {page, per_page, total, last_page}`.

## Super Admin auth
| Method | Path | Auth | Permission | Status |
|---|---|---|---|---|
| POST | /admin/auth/login | P | — (rate limited) | ✅ |
| POST | /admin/auth/refresh | P (refresh cookie/body) | — | ✅ |
| POST | /admin/auth/logout | A | — | ✅ |
| GET | /admin/auth/me | A | — | ✅ |
| GET | /admin/auth/sessions | A | — | ✅ |
| DELETE | /admin/auth/sessions/{sessionId} | A | — | ✅ |

## Company auth
| Method | Path | Auth | Permission | Status |
|---|---|---|---|---|
| POST | /auth/register | P | — | ⏳ P2 |
| POST | /auth/login | P | — (rate limited) | ✅ |
| POST | /auth/refresh | P (refresh cookie/body) | — | ✅ |
| POST | /auth/logout | C | — | ✅ |
| GET | /auth/me | C | — | ✅ |
| GET | /auth/sessions | C | — | ✅ |
| DELETE | /auth/sessions/{sessionId} | C | — | ✅ |
| POST | /auth/forgot-password | P | — (rate limited) | ✅ |
| POST | /auth/reset-password | P | — | ✅ |
| POST | /auth/verify-email | P (signed token) | — | ✅ |
| POST | /auth/resend-verification | C | — | ✅ |

## RBAC
| Method | Path | Auth | Permission | Status |
|---|---|---|---|---|
| GET | /permissions | C | roles.view | ✅ |
| GET | /roles | C | roles.view | ✅ |
| POST | /roles | C | roles.create | ✅ |
| GET | /roles/{id} | C | roles.view | ✅ |
| PUT | /roles/{id} | C | roles.edit | ✅ |
| DELETE | /roles/{id} | C | roles.delete | ✅ |

## Super Admin platform (Phase 2)
`/admin/companies` (index, show, suspend, activate), `/admin/plans` (CRUD, prices, limits, features), `/admin/subscriptions`, `/admin/payments`, `/admin/refunds`, `/admin/industry-templates`, `/admin/settings`, `/admin/audit-logs`, `/admin/dashboard/{summary|charts}`, `/admin/reports/{key}` — all `A`, permission `platform.*`.

## Company resources (Phases 2–5)

| Group | Standard CRUD | Action endpoints | Phase |
|---|---|---|---|
| /dashboard | GET summary, charts, widgets | — | 5 |
| /company | GET, PUT | POST /company/logo | 3 |
| /branches | ✓ | — | 3 |
| /employees | ✓ | POST /employees/{id}/invite, /deactivate, /reset-password | 3 |
| /customers | ✓ + archive | POST /customers/{id}/archive, /restore; GET /customers/duplicates | 3 |
| /customer-locations | ✓ | — | 3 |
| /equipment-categories | ✓ | GET /{id}/custom-fields | 3 |
| /equipment | ✓ | GET /{id}/history; GET /{id}/qr?format=png\|pdf | 3–4 |
| /warranties | ✓ | POST /{id}/claims | 3 |
| /amc-contracts | ✓ | POST /{id}/activate, /cancel, /suspend, /renew, /generate-schedule; GET /{id}/pdf | 3–4 |
| /service-visits | ✓ | POST /{id}/assign, /reschedule, /confirm, /arrive, /start, /complete, /cancel | 4 |
| /complaints | ✓ | POST /{id}/check-coverage, /assign, /status, /close, /reopen | 4 |
| /technicians | GET | GET /technicians/availability; GET /technician/jobs (self) | 4 |
| /checklist-templates | ✓ | POST /{id}/publish (new version) | 4 |
| /service-reports | GET, POST revision | GET /{id}/pdf; POST /{id}/send | 4 |
| /renewals | GET, PUT | POST /{id}/followups; POST /{id}/renew | 5 |
| /quotations | ✓ | POST /{id}/send, /duplicate, /convert; GET /{id}/pdf | 5 |
| /customer-payments | ✓ | GET /{id}/receipt | 5 |
| /notifications | GET | POST /{id}/read, /read-all; GET/PUT /notification-preferences | 5 |
| /reports | GET /reports/{key} | POST /reports/{key}/export | 5 |
| /imports | GET, POST | GET /imports/templates/{type}; POST /{id}/confirm; GET /{id}/errors | 3 |
| /exports | GET | GET /exports/{id}/download (signed) | 5 |
| /subscriptions | GET current, usage | POST /subscriptions/renew, /cancel-auto-renew | 2 |
| /plans | GET (public list) | — | 2 |
| /billing | GET invoices | POST /billing/create-order, /verify-payment; GET /billing/invoices/{id}/pdf | 2 |

## Public & webhooks
| Method | Path | Auth | Phase |
|---|---|---|---|
| GET | /public/equipment/{publicId} | P (limited fields) | 4 |
| POST | /public/equipment/{publicId}/service-request | P + captcha + rate limit | 4 |
| GET/POST | /public/quotations/{publicId}[/accept\|/reject] | P (signed) | 5 |
| POST | /webhooks/razorpay | W (X-Razorpay-Signature) | 2 |

OpenAPI 3.1 spec lives in `docs/api/openapi.yaml` and is extended each phase; Swagger UI is served by `darkaonline/l5-swagger` at `/api/documentation` in non-production environments.

## Phase 2 — implemented (✅)

| Method | Path | Auth | Permission / notes |
|---|---|---|---|
| GET | /public/registration-options | P | Industries for the sign-up form |
| POST | /auth/register | P | 10/hour per IP. Creates user + company (pending) + roles + industry template; sends verification email |
| POST | /auth/resend-verification-email | P | No account enumeration |
| POST | /auth/verify-email | P | Activates owned companies and starts the trial |
| GET | /plans | P | GST-inclusive catalogue from the database |
| GET | /subscriptions/current | C | subscription.view — summary, usage, plans, payment mode |
| POST | /billing/create-order | C | subscription.manage — server-side order (Razorpay or local simulator) |
| POST | /billing/verify-payment | C | subscription.manage — checkout signature + payment status verified server-side |
| POST | /billing/simulate-payment | C | subscription.manage — APP_ENV=local and no Razorpay keys only |
| GET | /billing/orders/{publicId} | C | subscription.view |
| GET | /billing/invoices, /billing/invoices/{id}/pdf | C | subscription.view — tenant-scoped GST invoices |
| POST | /webhooks/razorpay | W | X-Razorpay-Signature; idempotent by event id; payment.captured, order.paid, payment.failed |
| GET | /admin/dashboard | A | platform.revenue.view — range/industry/plan filters, 12 cards, 8 chart datasets |
| GET | /admin/companies, /admin/companies/{publicId} | A | platform.companies.view |
| POST | /admin/companies/{publicId}/suspend, /activate | A | platform.companies.suspend — suspend signs out all company users |
| POST | /admin/companies/{publicId}/extend | A | platform.subscriptions.manage — manual extension with reason |
| GET | /admin/plans · PUT /admin/plans/{id} | A | platform.plans.manage |
| PUT | /admin/settings/trial | A | platform.settings.manage |
| GET | /admin/payments · /admin/invoices/{id}/pdf | A | platform.payments.view |
| GET | /admin/industry-templates | A | platform.templates.manage |

## Phase 3 — implemented (✅)

All company routes need a company access token. Writes also need an active subscription (`subscribed` → 403 `errors.subscription[0]='read_only'` once expired) and respect plan limits (422 with the limit key, e.g. `errors.customers`).

| Area | Endpoints | Permission |
|---|---|---|
| Company profile | `GET/PUT /company`, `POST /company/logo`, public `GET /public/company-logo/{publicId}` | company.view / company.edit |
| Branches | `GET/POST /branches`, `PUT/DELETE /branches/{id}` (409 when in use) | branches.* |
| Employees | `GET /employees`, `GET /employees/options?role=`, `GET/POST /employees`, `PUT /employees/{id}`, `POST /employees/{id}/deactivate|activate|reset-password` | employees.view/create/edit/manage |
| Customers | `GET /customers` (search, status, type, branch_id, city, assigned_user_id, sort), `GET /customers/options`, `GET /customers/duplicates`, `GET/POST /customers`, `PUT/DELETE /customers/{id}`, `POST /customers/{id}/archive|restore` (409 `errors.duplicates` unless `ignore_duplicates=true`) | customers.* |
| Customer locations | `GET/POST /customers/{id}/locations`, `PUT/DELETE /customer-locations/{id}` | customer_locations.* |
| Equipment types | `GET/POST /equipment-categories`, `PUT/DELETE /equipment-categories/{id}` (custom fields synced by `field_key`) | equipment.view / equipment.manage |
| Equipment | `GET /equipment` (customer_id, location_id, category_id, status, warranty=active|expiring|expired|none, amc=covered|not_covered), `GET/POST /equipment`, `PUT/DELETE /equipment/{id}` | equipment.* |
| Warranties | `GET /warranties?status=&days=`, `POST /equipment/{id}/warranties`, `PUT/DELETE /warranties/{id}` | warranties.* |
| AMC types | `GET/POST /amc-types`, `PUT/DELETE /amc-types/{id}` | amc_contracts.view / manage |
| AMC contracts | `GET /amc-contracts` (status incl. `current`, expiring_within, customer_id, amc_type_id, payment_status, from/to, sort), `POST /amc-contracts/pricing`, `POST /amc-contracts/overlaps`, `GET/POST /amc-contracts`, `PUT/DELETE /amc-contracts/{id}` (draft only for price/dates/equipment), `POST /amc-contracts/{id}/activate|cancel|suspend|resume`, `GET /amc-contracts/{id}/pdf` | amc_contracts.view/create/edit/delete/approve/print |
| Excel import | `GET /imports/types`, `GET /imports/templates/{type}`, `GET/POST /imports` (multipart: type, duplicate_strategy, file), `GET /imports/{id}`, `POST /imports/{id}/confirm`, `GET /imports/{id}/errors` | imports.view / imports.create |

Scheduler: `apollo:amc:sweep` daily 00:05 moves contracts to expiring_soon / expired.

## Phase 4 — implemented (✅)

Technicians (no `technicians.view`) only ever see visits and complaints assigned to them; branch limits apply to everyone.

| Area | Endpoints | Permission |
|---|---|---|
| Operations dashboard | `GET /dashboard/operations`, `GET /technician/summary` | dashboard.view / service_visits.view |
| Technicians | `GET /technicians/workload?date=` (people + visits that day + open complaints) | technicians.view |
| Visit planning | `POST /amc-contracts/{id}/plan-visits` (first_visit_date, technician_id, visits_count, replace). Runs automatically on activation. | service_visits.create |
| Visits | `GET /service-visits` (status incl. `open`, date=today/upcoming, from/to, kind, technician_id, unassigned, mine, customer_id, amc_contract_id, complaint_id, search), `GET /service-visits/calendar?from&to`, `GET /service-visits/{id}`, `POST /service-visits`, `POST /service-visits/bulk-assign`, `POST /service-visits/{id}/assign|reschedule|confirm|cancel` | service_visits.view/create/assign/edit |
| Technician job | `GET /service-visits/{id}/job` (visit + contacts + checklist questions), `POST /service-visits/{id}/start` (lat/lng), `POST /service-visits/{id}/report` (multipart: `payload` JSON + `before[]`/`after[]` photos; signature as PNG data URL) | service_visits.edit / service_reports.create |
| Complaints | `GET /complaints` (status incl. `open`/`resolved`, priority, sla=breached, source, unassigned, technician_id, customer_id, equipment_id, coverage, from/to, search; default sort by priority then deadline), `GET /complaints/coverage?equipment_id=`, `GET/POST /complaints`, `PUT /complaints/{id}`, `POST /complaints/{id}/assign` (creates/moves the breakdown visit), `POST /complaints/{id}/status`, `POST /complaints/{id}/attachments`, `GET /complaints/{id}/attachments/{aid}` | complaints.* |
| Service reports | `GET /service-reports`, `GET /service-reports/{id}`, `GET /service-reports/{id}/pdf`, `GET /service-reports/{id}/files/photo/{fid}`, `GET /service-reports/{id}/files/signature`, `POST /service-reports/{id}/approve` | service_reports.* |
| Checklists | `GET/POST /checklists`, `GET/PUT/DELETE /checklists/{id}` (question changes publish a new version), `GET/POST /service-types`, `PUT /service-types/{id}` | checklists.* |
| Equipment QR | `GET /equipment/{id}/qr` (SVG); public `GET /public/equipment/{publicId}`, `POST /public/equipment/{publicId}/complaints` (10/hour/IP, honeypot, de-duplicated for 12 h) | equipment.view / public |

Scheduler: `apollo:visits:sweep` daily 00:10 marks missed visits overdue.

## Phase 5 — implemented (✅)

| Area | Endpoints | Permission |
|---|---|---|
| Renewals | `GET /renewals` (status incl. `open`, follow_up=due, ending_within, assigned_user_id, mine, search), `GET /renewals/summary`, `GET/PUT /renewals/{id}`, `POST /renewals/{id}/followups`, `POST /renewals/{id}/quotation`, `POST /renewals/{id}/renew`, `POST /amc-contracts/{id}/renewal` | renewals.* (+ quotations.create / amc_contracts.create) |
| Quotations | `POST /quotations/calculate` (live GST totals), `GET/POST /quotations`, `GET/PUT/DELETE /quotations/{id}`, `POST /quotations/{id}/send|accept|reject|convert`, `GET /quotations/{id}/pdf`; public `GET /public/quotations/{publicId}`, `GET …/pdf`, `POST …/respond` | quotations.* |
| Invoices | `GET/POST /invoices`, `GET /invoices/{id}`, `GET /invoices/{id}/pdf`, `POST /invoices/{id}/cancel`, `POST /amc-contracts/{id}/invoice` | customer_payments.* |
| Payments | `GET /payments` (meta.total_received), `POST /payments`, `POST /payments/{id}/status` (bounced/refunded/cancelled), `GET /payments/{id}/receipt` | customer_payments.* |
| Reports | `GET /reports/summary?from&to` (finance block only with reports.financial), `GET /reports/export/{contracts|renewals|visits|complaints|invoices|payments|outstanding}` | reports.view / reports.export |
| Notifications | `GET /notifications`, `GET /notifications/unread`, `POST /notifications/read-all`, `POST /notifications/{id}/read` (any signed-in user); `GET/PUT /notification-settings`, `PUT /notification-templates/{event}`, `GET /notification-logs` | notifications.manage |

Scheduler: `apollo:notifications:run` hourly (:15) — quotation expiry, renewal pipeline sync, reminders (visit tomorrow, AMC expiring 30/7 days, expired, overdue invoices weekly, renewal follow-ups due, overdue visits, complaints past deadline). Every reminder is de-duplicated; customer emails only 08:00–20:00.

## Phase 6 — implemented (✅)

| Area | Endpoints | Permission |
|---|---|---|
| WhatsApp | `GET/PUT /whatsapp` (connection; token/app secret write-only, encrypted), `PUT /whatsapp/templates/{event}` (template name, language, ordered values), `POST /whatsapp/test`, `GET /whatsapp/log` | notifications.manage |
| WhatsApp webhook | `GET /webhooks/whatsapp/{companyPublicId}` (hub.verify_token), `POST /webhooks/whatsapp/{companyPublicId}` (X-Hub-Signature-256) | public, signed |
| Activity log | `GET /activity-log` (area, user_id, from/to, search) | audit_logs.view |
| Backups (Super Admin) | `GET /admin/backups`, `POST /admin/backups`, `GET /admin/backups/{name}` | platform.settings.manage |

Also: `heavy` rate limit (30/min/user) on PDFs, exports, imports, QR, report submission, WhatsApp test and backups; `X-Request-Id`, CSP and Permissions-Policy headers on API responses. Commands: `apollo:backup [--list]` (nightly 02:30), `apollo:doctor --production`.

## Phase 7 — implemented (✅) — mobile app

| Area | Endpoints | Permission |
|---|---|---|
| App start (public) | `GET /app-config` → `min_version`, `latest_version`, `update_url`, `push_enabled` | — |
| Push devices | `POST /devices` `{token, platform: android\|ios\|web}`, `DELETE /devices` `{token}` | signed in |

The Flutter app (`mobile/`) uses the existing endpoints: `/auth/login` + `/auth/refresh` with `X-Client-Type: mobile` (refresh token in the body), `/auth/me`, `/technician/summary`, `/dashboard/operations`, `/service-visits` (`mine=1`, `date=today|upcoming`, `status`, `unassigned`), `/service-visits/{id}/job`, `/start`, `/report` (multipart), `/assign`, `/technicians/workload`, `/complaints` (+ `coverage`, `assign`, `status`), `/customers/options`, `/equipment?customer_id=`, `/notifications` (+ `unread`, `read`, `read-all`).
In-app notifications are also pushed to registered phones through Firebase Cloud Messaging (HTTP v1) when `FIREBASE_CREDENTIALS` is set; tokens Firebase reports as unregistered are deleted automatically.
