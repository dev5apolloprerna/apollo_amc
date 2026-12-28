# Web Page Inventory

Status: ✅ built in Phase 1 · ⏳ planned (phase).

## Public / auth
| Route | Page | Guard | Status |
|---|---|---|---|
| /login | Company & employee login (company picker if multiple memberships) | guest | ✅ |
| /admin/login | Super Admin login | guest | ✅ |
| /forgot-password | Request reset link | guest | ✅ |
| /reset-password?token&email | Set new password | guest | ✅ |
| /verify-email?token | Email verification result | any | ✅ |
| /register | 5-step company registration wizard | guest | ⏳ P2 |
| /subscription-plans | Public plan comparison (API-driven prices) | any | ⏳ P2 |
| /unauthorized, * (404) | Error pages | any | ✅ |
| /q/:publicId | Public equipment QR page | public | ⏳ P4 |
| /quote/:publicId | Quotation acceptance | public | ⏳ P5 |

## Super Admin (`/admin`, admin audience)
| Route | Page | Status |
|---|---|---|
| /admin/dashboard | KPI cards + 8 charts with drill-down | ✅ shell, ⏳ P2 data |
| /admin/companies, /admin/companies/:id | Company list/detail, suspend/activate | ⏳ P2 |
| /admin/plans | Plan & price editor, limits, features | ⏳ P2 |
| /admin/subscriptions, /admin/payments, /admin/refunds | Billing operations | ⏳ P2 |
| /admin/templates | Industry templates | ⏳ P2 |
| /admin/reports/:key | 13 platform reports | ⏳ P5 |
| /admin/audit-logs, /admin/settings, /admin/profile | | ⏳ P2 |

## Company portal (company audience)
| Route | Page | Permission | Status |
|---|---|---|---|
| /dashboard | Company dashboard (onboarding checklist during trial) | dashboard.view | ✅ shell, ⏳ P5 data |
| /settings/company, /settings/branches | Company profile, branches | company.view / branches.view | ⏳ P3 |
| /settings/roles, /settings/roles/:id | Role list & permission editor | roles.view | ✅ |
| /settings/sessions | My active sessions | — | ✅ |
| /employees[/:id] | Employees | employees.view | ⏳ P3 |
| /customers[/:id] (10 tabs) | Customers | customers.view | ⏳ P3 |
| /equipment[/:id], /equipment-categories | Equipment & custom fields | equipment.view | ⏳ P3 |
| /warranties | Warranties | warranties.view | ⏳ P3 |
| /amc[/:id], /amc/new | AMC contracts | amc_contracts.view | ⏳ P3 |
| /schedule (calendar/list/technician/branch views) | Service visits | service_visits.view | ⏳ P4 |
| /complaints[/:id] | Complaints | complaints.view | ⏳ P4 |
| /checklists[/:id] | Checklist builder | checklists.view | ⏳ P4 |
| /service-reports[/:id] | Reports & revisions | service_reports.view | ⏳ P4 |
| /renewals | Renewal pipeline (kanban + table) | renewals.view | ⏳ P5 |
| /quotations[/:id] | Quotations | quotations.view | ⏳ P5 |
| /payments | Customer payments | customer_payments.view | ⏳ P5 |
| /reports/:key | 22 company reports | reports.view | ⏳ P5 |
| /imports | Import wizard & history | imports.view | ⏳ P3 |
| /subscription | Plan, usage, invoices, renew | subscription.view | ⏳ P2 |
| /notifications | Notification centre | — | ⏳ P5 |
| /profile | My profile, password | — | ⏳ P3 |

## Technician portal (responsive web, company audience)
| Route | Page | Status |
|---|---|---|
| /technician/dashboard | Today / upcoming / high-priority jobs | ✅ shell, ⏳ P4 data |
| /technician/jobs/:id | Job execution flow (arrive → checklist → parts → photos → signature → submit) | ⏳ P4 |
| /technician/scan | QR lookup | ⏳ P4 |
