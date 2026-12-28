# Role–Permission Matrix

Permission keys are `module.action`. The single source of truth in code is `backend/app/Domain/Rbac/PermissionRegistry.php`; this table mirrors the default system roles seeded by `DefaultRolesProvisioner`.

Actions: **V** view · **C** create · **E** edit · **D** delete · **As** assign · **Ap** approve · **X** export · **P** print · **M** manage

| Module (key) | Company Admin | Service Manager | Office Employee | Technician |
|---|---|---|---|---|
| dashboard | V | V | V | — (uses technician dashboard) |
| company | V E M | V | V | — |
| branches | V C E D M | V | V | — |
| employees | V C E D M | V | — | — |
| roles | V C E D M | — | — | — |
| customers | V C E D X P M | V C E X | V C E X | V¹ |
| customer_locations | V C E D | V C E | V C E | V¹ |
| equipment | V C E D X P M | V C E X P | V C E X | V¹ |
| warranties | V C E D X | V C E | V C E | V¹ |
| amc_contracts | V C E D Ap X P M | V E X P | V C E X P | V¹ (status only) |
| service_visits | V C E D As X P M | V C E As X P | V C | V² E² |
| complaints | V C E D As X P M | V C E As X P | V C E | V² E² |
| technicians | V M | V As | V | — |
| checklists | V C E D M | V C E | V | V |
| service_reports | V C E Ap X P | V Ap X P | V P | V² C² P² |
| renewals | V C E As X M | V | V C E X | — |
| quotations | V C E D Ap X P | V C | V C E X P | — |
| customer_payments | V C E D X P | — | V C X P | — |
| notifications | V M | V | V | V |
| reports | V X P | V³ X³ | V³ X³ | — |
| imports | V C M | — | V C | — |
| subscription | V M | — | — | — |
| audit_logs | V | — | — | — |

¹ Only records linked to the technician's assigned jobs (row-level policy).
² Only visits/complaints assigned to the technician.
³ Operational reports only; financial reports (contract value, payment collection) require `reports.financial` which only Company Admin has by default.

## Platform permissions (Super Admin only, `scope = platform`)

`platform.companies.{view,manage,suspend}`, `platform.plans.manage`, `platform.subscriptions.{view,manage}`, `platform.payments.{view,refund}`, `platform.revenue.view`, `platform.templates.manage`, `platform.settings.manage`, `platform.audit.view`.

These keys have `scope = platform` in the `permissions` table. The role service rejects any attempt to attach them to a company role (HTTP 422), and the company JWT guard never loads them.

## Row-level rules (policies, beyond module permissions)

- Branch-scoped membership (`branch_ids` not null): lists and lookups filtered to those branches; creating a record in another branch → 403.
- Technician: `service_visits`/`complaints` filtered to `technician_user_id = me`; no access to contract value, payments or quotations even if a custom role grants `amc_contracts.view` unless `amc_contracts.view_financials` is also granted.
- Nobody can edit their own roles; the last active Company Admin cannot be removed or downgraded.
