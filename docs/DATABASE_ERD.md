# BuildFlow ERP — Database ERD & Schema Design

## 1. Core Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    companies ||--o{ branches : has
    companies ||--o{ users : employs
    companies ||--o{ customers : owns
    companies ||--o{ projects : manages
    companies ||--o{ accounts : defines
    companies ||--o{ journal_entries : records

    customers ||--o{ projects : commissions
    projects ||--o{ contracts : governed_by
    projects ||--o{ project_stages : divided_into
    projects ||--o{ boq_items : estimated_by
    projects ||--o{ change_orders : modified_by
    projects ||--o{ daily_site_reports : logged_by
    projects ||--o{ invoices : billed_via
    projects ||--o{ expenses : incurs
    projects ||--o{ worker_timesheets : consumes_labor
    projects ||--o{ material_movements : consumes_materials
    projects ||--o{ subcontractor_claims : claims

    suppliers ||--o{ purchase_invoices : issues
    suppliers ||--o{ subcontractor_claims : submits
    materials ||--o{ material_movements : tracks
    workers ||--o{ worker_timesheets : logs
    workers ||--o{ worker_advances : receives

    employees ||--o{ payroll_items : paid_via
    payroll_runs ||--o{ payroll_items : contains

    journal_entries ||--o{ journal_entry_lines : details
    accounts ||--o{ journal_entry_lines : referenced_by
    treasuries ||--o{ payments : processes
```

## 2. Key Tables & Indexing Strategy

| Domain | Tables | Key Indexes & Constraints |
|---|---|---|
| **Tenancy & Auth** | `companies`, `branches`, `users`, `roles`, `permissions`, `role_permission`, `user_project_access`, `audit_logs` | `companies.slug` UNIQUE; `users(company_id, email)` UNIQUE; `audit_logs(company_id, created_at)` |
| **CRM** | `leads`, `customers`, `customer_attachments` | `(company_id, status)`, `(company_id, phone)` |
| **Projects & BOQ** | `projects`, `contracts`, `change_orders`, `project_stages`, `boq_items`, `daily_site_reports`, `project_media` | `projects(company_id, code)` UNIQUE; `boq_items(company_id, project_id, version)` |
| **Materials & Inventory** | `materials`, `purchase_orders`, `purchase_invoices`, `purchase_invoice_items`, `material_movements` | `materials(company_id, sku)`; `material_movements(company_id, project_id, type)` |
| **Suppliers & Subcontractors** | `suppliers`, `subcontractor_claims` | `suppliers(company_id, type)` (`supplier` \| `subcontractor`) |
| **Workers & HR** | `workers`, `worker_timesheets`, `worker_advances`, `employees`, `payroll_runs`, `payroll_items` | `worker_timesheets(company_id, project_id, work_date)` |
| **Expenses** | `expenses` | `expenses(company_id, project_id, status)` |
| **Invoicing & Payments** | `quotations`, `invoices`, `invoice_items`, `payments`, `treasuries` | `invoices(company_id, invoice_number)` UNIQUE; `payments(company_id, idempotency_key)` UNIQUE |
| **Accounting** | `accounts`, `journal_entries`, `journal_entry_lines`, `fiscal_periods` | `accounts(company_id, code)` UNIQUE; `journal_entries(company_id, idempotency_key)` UNIQUE |
| **CMS & Website** | `cms_settings`, `cms_services`, `cms_testimonials`, `cms_faqs`, `cms_blog_posts`, `cms_team_members` | `(company_id, is_published)` |
| **AI & Notifications** | `ai_conversations`, `ai_messages`, `notifications` | `(company_id, user_id)` |

## 3. Financial Precision Standard
- All monetary columns use `DECIMAL(15, 2)` (supporting up to 9,999,999,999,999.99).
- Quantities and unit rates use `DECIMAL(15, 4)` where fractional units apply.
- No `FLOAT` or `DOUBLE` columns are used for financial values.
