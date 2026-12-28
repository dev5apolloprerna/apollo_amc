# Apollo AMC — Functional Requirements (SRS, Phase 1 baseline)

Product: **Apollo AMC** by Apollo Infotech — multi-tenant AMC and Field Service Management SaaS.
Tagline: *Manage Every Customer. Every Asset. Every Service. Every Renewal.*

This document condenses the master brief into numbered, testable requirements. IDs are referenced from the API inventory, the permission matrix and the test suite.

## 1. Actors

| Actor | Portal | Token audience |
|---|---|---|
| Super Admin (Apollo staff) | `/admin/*` | `apollo-amc:admin` |
| Company Admin | `/dashboard` | `apollo-amc:company` |
| Service Manager | `/dashboard` | `apollo-amc:company` |
| Office Employee | `/dashboard` (permitted modules) | `apollo-amc:company` |
| Technician | `/technician/dashboard` | `apollo-amc:company` |
| End customer (of a company) | Public links only (QR, quotation acceptance) | none — signed public UUID links |

## 2. Platform & tenancy (FR-TEN)

- FR-TEN-01 Shared database; every tenant table carries `company_id` (non-null, indexed, FK).
- FR-TEN-02 The active company is derived from the JWT `cid` claim **and** re-validated against an active `company_memberships` row on every request. A `company_id` in a request body or query is ignored.
- FR-TEN-03 All tenant models use a global scope bound to the request's tenant context; route-model binding resolves only within the tenant (other tenants' IDs return 404, never 403, to avoid existence leaks).
- FR-TEN-04 Child records must reference parents in the same company (validated by `TenantExists` rule and composite FKs `(company_id, id)` where practical).
- FR-TEN-05 Automated cross-tenant tests cover read, update, delete, list, export and nested-ID attacks.

## 3. Authentication (FR-AUTH)

- FR-AUTH-01 Separate login endpoints, token audiences, issuers-checked guards for Super Admin and Company users. Company tokens are rejected on `/api/v1/admin/*` and vice versa.
- FR-AUTH-02 Access token: JWT (HS256 with a 256-bit secret, or RS256 if keys configured), lifetime 15 min (configurable). Claims: `iss, aud, sub, iat, nbf, exp, jti, sid` (+ `cid, mid` for company).
- FR-AUTH-03 Refresh token: opaque 256-bit random value, stored as SHA-256 hash, 30-day sliding session (configurable), rotated on every use. Reuse of a rotated token revokes the entire session family.
- FR-AUTH-04 Web: access token in memory; refresh token in `Secure; HttpOnly; SameSite=Strict` cookie scoped to the refresh path; CSRF double-submit token required on cookie-based refresh/logout. Mobile: refresh token in request body, stored in secure storage.
- FR-AUTH-05 Logout revokes the session; access tokens of revoked sessions are rejected immediately (session check cached ≤ 60 s in Redis, invalidated on revoke).
- FR-AUTH-06 Users can list and revoke their active sessions (device, IP, last used).
- FR-AUTH-07 Login rate limit: 5 attempts / minute per email+IP; progressive lockout after 10 failures in 15 min. Generic error messages (no account enumeration).
- FR-AUTH-08 Passwords hashed with bcrypt/argon2id (Laravel `Hash`), min 8 chars, mixed case + number, checked against a breached-password list when online.
- FR-AUTH-09 Forgot / reset password via single-use hashed token, 60-minute expiry; reset revokes all sessions.
- FR-AUTH-10 Email verification via signed, expiring token; unverified owners cannot start the trial.
- FR-AUTH-11 Account status checks on every request: user active, membership active, company not suspended. Subscription checks are applied per-route in Phase 2.
- FR-AUTH-12 A user may belong to several companies; login requires choosing one when more than one active membership exists.
- FR-AUTH-13 Post-login redirect is decided by the backend `me` payload (`home_route`): technicians → `/technician/dashboard`, everyone else → `/dashboard`.

## 4. Roles & permissions (FR-RBAC)

- FR-RBAC-01 Permissions are `module.action` strings from a fixed registry (modules × actions view/create/edit/delete/assign/approve/export/print/manage).
- FR-RBAC-02 System roles per company: Company Admin, Service Manager, Office Employee, Technician — seeded on company creation, not deletable; Company Admin not editable.
- FR-RBAC-03 Company Admin may create custom roles from the company-scope permission registry only. Platform permissions (`platform.*`) can never be assigned to a company role (enforced server-side).
- FR-RBAC-04 Effective permissions = union of permissions of the membership's roles; cached per membership, busted on role change.
- FR-RBAC-05 Optional branch scoping per membership (`branch_ids`); `null` means all branches.
- FR-RBAC-06 Every permission change is audit-logged with before/after.
- FR-RBAC-07 Frontend hides what the user cannot do, but every endpoint enforces permissions server-side.

## 5. SaaS administration (Phase 2 — summarised)
Registration wizard (5 steps), 7-day trial with configurable limits, dynamic plans with GST-inclusive prices, backend-enforced limits, Razorpay one-time + mandate payments with webhook verification and idempotency, renewal reminders (15/7/3/1/0 days), grace period, GST invoices, Super Admin dashboard with MRR/ARR distinct from cash collections.

## 6. Core AMC (Phase 3), Field service (Phase 4), Renewals & reporting (Phase 5)
See master brief §16–§31. Each module will receive its own requirement section here at the start of its phase; business rules already known are captured in `08-business-rules-and-decisions.md`.

## 7. Non-functional (NFR)

- NFR-01 HTTPS only; HSTS in production.
- NFR-02 Consistent JSON envelope `{success, message, data, meta}` / `{success:false, message, errors}`; no stack traces when `APP_DEBUG=false`.
- NFR-03 Status codes: 200, 201, 400, 401, 403, 404, 409, 422, 429, 500 as specified.
- NFR-04 All money in `DECIMAL(12,2)` in DB and integer paise in calculations.
- NFR-05 Timestamps stored UTC; displayed in company timezone (default Asia/Kolkata).
- NFR-06 Public links use UUIDv7/ULID, never sequential IDs.
- NFR-07 Audit logs for login, employee creation, permission changes, AMC create/cancel, service completion, payment and subscription changes, exports.
- NFR-08 p95 API latency < 300 ms for list endpoints at 10k rows per tenant; all lists paginated (max 100/page).
