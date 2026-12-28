# Module Dependency Structure

```mermaid
flowchart TD
    Core[Core: tenancy, auth, RBAC, audit, API envelope] --> SaaS[SaaS: plans, trial, subscriptions, limits]
    Core --> Company[Company settings & branches]
    SaaS --> Billing[Apollo billing: Razorpay, GST invoices]
    Company --> Employees[Employees & technicians]
    Company --> Customers[Customers & locations]
    Customers --> Equipment[Equipment, custom fields, QR]
    Equipment --> Warranty
    Equipment --> AMC[AMC contracts]
    Customers --> AMC
    AMC --> Schedules[Preventive scheduling]
    Equipment --> Complaints
    Warranty --> Complaints
    AMC --> Complaints
    Employees --> Visits[Service visits & technician portal]
    Schedules --> Visits
    Complaints --> Visits
    Checklists[Checklist builder] --> Reports[Service reports & PDFs]
    Visits --> Reports
    AMC --> Renewals
    Renewals --> Quotations
    Complaints --> Quotations
    Quotations --> AMC
    AMC --> CustPayments[Customer payments & receipts]
    Notifications[Notification engine] -.used by.-> SaaS & AMC & Visits & Renewals & Complaints
    Imports[Excel import] --> Customers & Equipment & AMC
    ReportsMod[Reports & exports] -.reads.-> AMC & Visits & Complaints & Renewals & CustPayments & Billing
```

## Backend layering (enforced in code review)

| Layer | Location | Rule |
|---|---|---|
| HTTP | `app/Http/Controllers`, `Requests`, `Resources` | Validate, authorise, call one service, return resource. No business logic. |
| Application services | `app/Services/<Module>` | Transactions, orchestration, events, audit. Reused by web, mobile, jobs and imports. |
| Domain (framework-free) | `app/Domain/<Module>` | Pure calculations: GST, schedule generation, permission resolution, status transitions. Unit-tested without Laravel. |
| Persistence | `app/Models` | Eloquent, relations, `BelongsToCompany` scope. |
| Async | `app/Jobs`, `app/Console` | Notifications, exports, imports, renewals, schedule rollovers. |

Cross-module calls go through services, never through another module's controller. Events (`AmcActivated`, `VisitCompleted`, `PaymentVerified`) decouple notifications and reporting.
