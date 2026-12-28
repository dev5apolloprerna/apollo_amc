# Business Rules & Unresolved Decisions

## A. Business rules captured from the brief (to be enforced server-side)

### Tenancy & security
1. Tenant derived from JWT `cid` + active membership; request-supplied `company_id` ignored.
2. Cross-tenant IDs return **404**.
3. Company tokens can never call `/admin/*`; platform permissions can never be granted to company roles.

### Subscription & trial
4. Displayed prices are GST-inclusive; tax is *extracted*, never added: `taxable = round(price / (1 + rate))`, `gst = price − taxable`. Integer-paise arithmetic, half-up rounding. ₹799 @18% → ₹677.12 + ₹121.88.
5. CGST/SGST split when supplier state = place of supply, else IGST. CGST gets the rounded half, SGST the remainder (so they always sum exactly).
6. Trial: 7 days, 25 customers, 50 AMCs, 50 equipment, 2 extra staff — configurable by Super Admin.
7. After expiry: login works, read-only + export allowed, new operational records and scheduled automations disabled, data retained.
8. Active manual renewal extends from current `paid_through`; expired renewal starts on activation date (unless inside disclosed grace period).
9. Subscriptions are activated only from server-verified payment (signature verify or webhook), never from the frontend callback. Webhooks are idempotent by `event_id`; order activation is idempotent by order row lock.
10. Expired AMC contracts do not count toward the active-AMC limit.

### AMC & service
11. Contract end ≥ start; equipment must belong to the contract's customer.
12. Overlapping active contracts on the same asset are blocked unless explicitly approved with differing coverage.
13. Renewal creates a new contract (new number, `renewed_from_id`), never mutates the old one; duplicate renewal prevented by unique `(company_id, renewed_from_id)` for non-cancelled renewals.
14. Preventive visits generated from first-visit date + frequency, clipped to validity; regeneration never touches completed visits; generation is idempotent per (contract, sequence).
15. Complaint coverage is checked per equipment & complaint category, not assumed from "customer has an active AMC".
16. Completed service reports are immutable; changes create a numbered revision with audit trail; the checklist version used is frozen.
17. A quotation never activates an AMC; acceptance and activation are separate steps.
18. Apollo SaaS invoices and companies' customer invoices live in different tables, number series and tax settings.
19. Demo / sample data never sends real email, SMS or WhatsApp (`is_sample` flag checked in the notification dispatcher).

## B. Decisions taken in Phase 1 (change requests welcome)

| # | Decision | Rationale |
|---|---|---|
| D1 | `firebase/php-jwt` for JWT; HS256 by default, RS256 when key files are configured. Admin and company tokens use **different secrets** as well as different `aud`. | Maintained, minimal; separate secrets make cross-audience forgery impossible even if `aud` validation regressed. |
| D2 | Refresh tokens are opaque random strings stored hashed, not JWTs. | Revocable, rotatable, no algorithm risk. |
| D3 | Pivot `membership_roles` instead of `user_roles`. | Same user can work for two companies with different roles. |
| D4 | Laravel 12, React 18.3 + Vite 6, Tailwind 3.4, React Router 6 (see `09-tech-stack-versions.md`). | Mature, mutually compatible set. |
| D5 | Money in paise (int) in code, `DECIMAL(12,2)` in DB. | No `bcmath` dependency; exact. |
| D6 | Tenant isolation via global scope + `TenantContext` singleton + 404 on foreign IDs; plus composite unique keys per company. | Defense in depth. |

## C. Open questions for Apollo Infotech

1. **GST rate & SAC code** for SaaS (18% assumed, SAC 998314?) — needs accounting confirmation.
2. **Apollo's GST state** (for CGST/SGST vs IGST determination) — assumed Gujarat (24) from the example addresses; please confirm.
3. **Grace period length** after subscription expiry (proposal: 7 days, read-only stays forever, data retention 180 days after expiry before deletion notice).
4. **Trial abuse rules**: one trial per verified email + mobile + GSTIN? Block disposable email domains?
5. **Mobile OTP verification** provider (MSG91 / Twilio / Razorpay?) or disable at launch.
6. **WhatsApp BSP** choice (Meta Cloud API direct, Gupshup, Interakt…) and who pays per-message charges (message credits add-on?).
7. **Invoice numbering** format for Apollo SaaS invoices (e.g. `AI/SAAS/2026-27/00001`), reset per financial year?
8. **Refund policy** for annual plans cancelled mid-term.
9. **Staff count semantics**: does "2 additional staff accounts" include technicians? (Assumed: yes, every non-owner membership counts; technicians have a separate limit only on plans that define one.)
10. **Data residency**: hosting region (assumed AWS/DigitalOcean Mumbai) for DPDP Act compliance.
11. **Enterprise plan** limits — manual per-company overrides by Super Admin (proposed).
12. Should company users be allowed to belong to **multiple companies** with one login (designed for, but UI hides switcher unless >1)?
