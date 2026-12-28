# Apollo AMC — Entity Relationship Diagram

Conventions
- Every tenant table: `id BIGINT UNSIGNED PK`, `company_id BIGINT UNSIGNED NOT NULL FK companies.id`, `created_at`, `updated_at`; soft-deletable tables add `deleted_at`.
- Composite index `(company_id, <main filter>)` on every tenant table; unique business numbers are unique per company: `UNIQUE(company_id, contract_no)`.
- Public-facing rows carry `public_id CHAR(26)` (ULID) — QR codes, quotation acceptance links, report downloads.
- Money: `DECIMAL(12,2)`; tax rates `DECIMAL(5,2)`.
- Phase 1 tables are implemented as migrations now (marked ✅). Others are designed here and migrated in their phase.

## 1. Platform, identity and RBAC ✅

```mermaid
erDiagram
    platform_admins ||--o{ refresh_tokens : "owns (subject_type=admin)"
    users ||--o{ company_memberships : has
    companies ||--o{ company_memberships : has
    companies ||--o{ branches : has
    companies ||--o{ roles : defines
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : in
    company_memberships ||--o{ membership_roles : has
    roles ||--o{ membership_roles : assigned
    users ||--o{ refresh_tokens : "owns (subject_type=user)"
    users ||--o{ login_logs : produces
    companies ||--o{ audit_logs : scopes

    platform_admins {
        bigint id PK
        string name
        string email UK
        string password
        enum status
        datetime last_login_at
    }
    companies {
        bigint id PK
        char26 public_id UK
        string name
        string slug UK
        string industry_code
        string gstin
        string email
        string phone
        json address
        string timezone
        string currency
        tinyint fy_start_month
        string date_format
        enum status
        datetime suspended_at
        string suspension_reason
    }
    branches {
        bigint id PK
        bigint company_id FK
        string name
        string code
        json address
        string contact_person
        string phone
        string email
        enum status
    }
    users {
        bigint id PK
        string name
        string email UK
        string mobile
        string password
        datetime email_verified_at
        enum status
        int token_version
        datetime last_login_at
    }
    company_memberships {
        bigint id PK
        bigint company_id FK
        bigint user_id FK
        bool is_owner
        enum status
        json branch_ids
        datetime joined_at
    }
    roles {
        bigint id PK
        bigint company_id FK
        string name
        string slug
        bool is_system
        string description
    }
    permissions {
        bigint id PK
        string key UK
        string module
        string action
        enum scope "platform|company"
    }
    role_permissions {
        bigint role_id FK
        bigint permission_id FK
    }
    membership_roles {
        bigint membership_id FK
        bigint role_id FK
    }
    refresh_tokens {
        bigint id PK
        string subject_type
        bigint subject_id
        bigint company_id
        char26 session_id
        char64 token_hash UK
        char26 family_id
        datetime expires_at
        datetime used_at
        datetime revoked_at
        string revoked_reason
        string ip
        string user_agent
        string device_name
        datetime last_used_at
    }
    password_reset_tokens {
        string email PK
        string audience PK
        char64 token_hash
        datetime created_at
    }
    login_logs {
        bigint id PK
        string audience
        string email
        bigint subject_id
        bool success
        string failure_reason
        string ip
        string user_agent
    }
    audit_logs {
        bigint id PK
        bigint company_id
        string actor_type
        bigint actor_id
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        string ip
        string user_agent
    }
```

> Brief named the pivot `user_roles`; it is modelled as `membership_roles` because a user can hold different roles in different companies.

## 2. SaaS subscription (Phase 2)

```mermaid
erDiagram
    plans ||--o{ plan_prices : "priced as"
    plans ||--o{ plan_features : enables
    plans ||--o{ plan_limits : caps
    companies ||--o{ subscriptions : holds
    subscriptions ||--o{ subscription_items : "addons"
    subscriptions ||--o{ subscription_usage : meters
    companies ||--o{ subscription_orders : places
    subscription_orders ||--o{ subscription_payments : "paid by"
    subscription_payments ||--o| subscription_invoices : invoices
    subscription_invoices ||--o{ subscription_invoice_items : lines
    subscriptions ||--o| payment_mandates : "auto-renew"
    subscriptions ||--o{ subscription_renewal_logs : logs
    subscription_payments ||--o{ refunds : refunded
    coupons ||--o{ subscription_orders : discounts

    plans {
        bigint id PK
        string code UK
        string name
        bool is_custom
        bool trial_eligible
        enum status
    }
    plan_prices {
        bigint id PK
        bigint plan_id FK
        enum cycle "monthly|days_180|annual"
        int duration_days
        decimal inclusive_price
        decimal tax_rate
        bool discount_eligible
        enum status
    }
    plan_limits {
        bigint plan_id FK
        string limit_key "customers|active_amcs|equipment|staff|technicians|branches|storage_mb"
        int value
    }
    plan_features {
        bigint plan_id FK
        string feature_key
    }
    subscriptions {
        bigint id PK
        bigint company_id FK
        bigint plan_price_id FK
        enum status
        date starts_on
        date paid_through
        date grace_until
        bool auto_renew
        json limits_snapshot
    }
    subscription_orders {
        bigint id PK
        bigint company_id FK
        string gateway_order_id UK
        decimal amount
        decimal taxable
        decimal tax
        enum status
        string idempotency_key UK
    }
    subscription_payments {
        bigint id PK
        bigint order_id FK
        string gateway_payment_id UK
        decimal amount
        enum status
        string method
    }
    payment_webhook_events {
        bigint id PK
        string event_id UK
        string type
        json payload
        datetime processed_at
    }
    subscription_invoices {
        bigint id PK
        bigint company_id FK
        string invoice_no UK
        date invoice_date
        string gstin
        string place_of_supply
        decimal taxable
        decimal cgst
        decimal sgst
        decimal igst
        decimal total
    }
```

## 3. Customers, equipment, warranty (Phase 3)

```mermaid
erDiagram
    customers ||--o{ customer_locations : "serviced at"
    customers ||--o{ customer_contacts : has
    customer_locations ||--o{ equipment : hosts
    equipment_categories ||--o{ equipment : classifies
    equipment_categories ||--o{ equipment_custom_fields : defines
    equipment ||--o{ equipment_custom_field_values : has
    equipment_custom_fields ||--o{ equipment_custom_field_values : typed
    equipment ||--o{ equipment_documents : has
    equipment ||--|| equipment_qr_codes : tagged
    equipment ||--o{ warranties : covered
    warranties ||--o{ warranty_claims : claims
    branches ||--o{ customers : owns

    customers {
        bigint id PK
        bigint company_id FK
        bigint branch_id FK
        string customer_code
        enum type
        string name
        string company_name
        string mobile
        string email
        string gstin
        json billing_address
        bigint assigned_user_id
        enum status
    }
    customer_locations {
        bigint id PK
        bigint company_id FK
        bigint customer_id FK
        string name
        json address
        decimal lat
        decimal lng
    }
    equipment {
        bigint id PK
        bigint company_id FK
        bigint customer_id FK
        bigint location_id FK
        bigint category_id FK
        string asset_code
        string name
        string brand
        string model_no
        string serial_no
        int quantity
        date installed_on
        enum status
    }
    equipment_qr_codes {
        bigint equipment_id FK
        char26 public_id UK
    }
```

## 4. AMC, scheduling, complaints, reports (Phases 3–4)

```mermaid
erDiagram
    customers ||--o{ amc_contracts : signs
    amc_types ||--o{ amc_contracts : types
    amc_contracts ||--o{ amc_contract_equipment : covers
    equipment ||--o{ amc_contract_equipment : "covered by"
    amc_contracts ||--o{ amc_contract_documents : attaches
    amc_contracts ||--o| amc_contracts : "renewed_from"
    amc_contracts ||--o{ service_schedules : plans
    service_schedules ||--o{ service_visits : generates
    complaints ||--o{ service_visits : "breakdown visit"
    service_visits ||--o{ service_visit_assignments : assigned
    service_visits ||--o{ service_visit_status_logs : logs
    complaints ||--o{ complaint_assignments : assigned
    complaints ||--o{ complaint_status_logs : logs
    checklist_templates ||--o{ checklist_template_versions : versions
    checklist_template_versions ||--o{ checklist_questions : contains
    service_visits ||--o| service_reports : "reported in"
    service_reports ||--o{ service_report_versions : revisions
    service_reports }o--|| checklist_template_versions : "used version"
    service_reports ||--o{ service_checklist_answers : answers
    service_reports ||--o{ service_attachments : photos
    service_reports ||--o{ service_parts_used : parts
    service_reports ||--o| customer_signatures : signed

    amc_contracts {
        bigint id PK
        bigint company_id FK
        string contract_no
        bigint customer_id FK
        bigint amc_type_id FK
        date start_date
        date end_date
        decimal contract_value
        decimal discount
        enum gst_treatment
        decimal total_amount
        enum frequency
        int preventive_visits
        int breakdown_visits
        int response_hours
        enum status
        enum payment_status
        bigint renewed_from_id
        bigint manager_user_id
    }
    service_visits {
        bigint id PK
        bigint company_id FK
        enum kind "preventive|breakdown"
        bigint amc_contract_id
        bigint complaint_id
        date scheduled_date
        enum status
        bigint technician_user_id
        datetime arrived_at
        datetime started_at
        datetime completed_at
        string idempotency_key UK
    }
    complaints {
        bigint id PK
        bigint company_id FK
        string complaint_no
        bigint customer_id
        bigint equipment_id
        enum priority
        enum source
        enum amc_coverage
        enum warranty_coverage
        enum status
    }
```

## 5. Renewals, commercial, notifications, system (Phase 5)

```mermaid
erDiagram
    amc_contracts ||--o| amc_renewals : "renewal opp"
    amc_renewals ||--o{ renewal_followups : followups
    amc_renewals ||--o| quotations : quoted
    quotations ||--o{ quotation_items : lines
    quotations ||--o| amc_contracts : "converted to"
    customers ||--o{ customer_invoices : billed
    customer_invoices ||--o{ customer_invoice_items : lines
    customer_invoices ||--o{ customer_payments : settled
    amc_contracts ||--o{ customer_payments : "paid against"
    notification_templates ||--o{ notifications : renders
    notifications ||--o{ notification_logs : delivery
    notifications ||--o{ whatsapp_message_logs : whatsapp
    users ||--o{ device_tokens : push
    companies ||--o{ import_jobs : imports
    companies ||--o{ export_jobs : exports
    companies ||--o{ company_settings : settings
    industry_templates }o--o{ companies : "applied at onboarding"
```

Remaining tables (`tax_settings`, `system_settings`, `industry_templates`) are platform-level key/value or JSON-config tables without `company_id`, except `tax_settings` which has both a platform row (Apollo billing) and per-company rows (company AMC billing) — kept strictly separate per §12 of the brief.
