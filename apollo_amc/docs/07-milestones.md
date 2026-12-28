# Development Milestones

| # | Phase | Exit criteria (a module is "done" only when its main workflow is tested) |
|---|---|---|
| M1 | Architecture & foundation | Planning docs approved; migrations for identity/RBAC; JWT with admin/company audiences, refresh rotation + reuse detection, logout/revoke, sessions; tenant scope; custom roles; login portals; auth tests and cross-tenant tests green in CI. |
| M2 | SaaS administration | Registration wizard + email verify → 7-day trial; plans/prices/limits editor; limit enforcement middleware; Razorpay order → verify → webhook (idempotent) → activation; auto-renew mandates; reminder jobs; GST invoice PDF; Super Admin dashboard on real data. |
| M3 | Core AMC | Company settings, branches, employees, customers (+locations, duplicates), equipment (+custom fields), warranty, AMC contracts (multi-asset, overlap detection, PDF), Excel import with preview/error report. |
| M4 | Field service | Preventive schedule generator; visit lifecycle; complaints with coverage check; technician web portal; checklist builder with versions; service report PDF with revisions; QR (private + limited public). |
| M5 | Renewals & reporting | Renewal pipeline + one-click renewal; quotations + acceptance link; customer payments & receipts; notification engine (email, WhatsApp, in-app) with queues; company dashboard; 35 reports with .xlsx/PDF export (background for large). |
| M6 | Hardening & web launch | OWASP checklist, tenant-isolation suite across all modules, payment & GST test matrix, responsive QA, E2E (Playwright), deployment docs, staging sign-off. |
| M7 | Flutter Android | Starts only after M6. Auth, role dashboards, technician flow with offline drafts, QR, photo compression, signature, FCM, signed AAB. |

Each milestone ends with an updated `PROJECT_STATUS.md`, an OpenAPI diff, and a staging deployment.
