# BuildFlow ERP — REST API Documentation (OpenAPI Summary)

Base URL: `/api/v1`
Authentication: `Bearer <sanctum_token>` (except Public Website & Auth login endpoints).

## 1. Authentication & Tenant Context
- `POST /auth/login` — Authenticate user, returns Sanctum token, user profile, roles, permissions, and company branding.
- `POST /auth/logout` — Revoke current token.
- `GET /auth/me` — Current user, permissions, company settings.

## 2. Super Admin (Platform Level)
- `GET /super-admin/companies` — List tenant companies & subscription plans.
- `POST /super-admin/companies` — Provision a new company with default Chart of Accounts & owner account.
- `PATCH /super-admin/companies/{company}` — Update plan, status, limits.

## 3. Dashboard & Analytics
- `GET /dashboard/summary` — Live DB-computed KPIs (customers, active/completed/delayed projects, monthly revenue/expenses, actual & expected profit, receivables, payables, treasury balances, budget-overrun alerts, charts). Supports `from`, `to`, `branch_id`, `project_id`, `engineer_id`.

## 4. CRM (Leads & Customers)
- `GET|POST /leads`, `PATCH /leads/{lead}`, `POST /leads/{lead}/convert`
- `GET|POST /customers`, `GET|PATCH|DELETE /customers/{customer}`
- `GET /customers/{customer}/statement` — Chronological statement (JSON / CSV / Printable Arabic RTL HTML/PDF).

## 5. Projects, Contracts, BOQ, Stages & Daily Reports
- `GET|POST /projects`, `GET|PATCH /projects/{project}`
- `GET /projects/{project}/financials` — Authoritative Project Cost-Center Financial Summary.
- `GET|POST /projects/{project}/stages`, `PATCH /projects/{project}/stages/{stage}`
- `GET|POST /projects/{project}/boq`, `POST /projects/{project}/boq/approve`
- `GET|POST /projects/{project}/change-orders`, `POST /projects/{project}/change-orders/{changeOrder}/approve`
- `GET|POST /projects/{project}/daily-reports`
- `GET|POST /projects/{project}/media`

## 6. Materials, Inventory & Purchasing
- `GET|POST /materials`, `PATCH /materials/{material}`
- `GET|POST /material-movements` — `purchase_to_stock`, `purchase_direct_site`, `issue_to_project`, `transfer`, `return`, `waste`, `adjustment`.
- `GET|POST /purchase-invoices`, `POST /purchase-invoices/{invoice}/approve`

## 7. Suppliers & Subcontractors
- `GET|POST /suppliers` (`type=supplier|subcontractor`)
- `GET /suppliers/{supplier}/statement`
- `GET|POST /subcontractor-claims`, `POST /subcontractor-claims/{claim}/approve`

## 8. Workers & Excel-Style Timesheets
- `GET|POST /workers`, `PATCH /workers/{worker}`
- `GET /workers/{worker}/statement`
- `GET|POST /worker-timesheets`, `POST /worker-timesheets/bulk` (Excel-style batch save)
- `POST /worker-advances` — Record advance (asset, not expense)
- `POST /worker-settlements` — Settle worker wages & deduct advances

## 9. HR & Payroll
- `GET|POST /employees`, `PATCH /employees/{employee}`
- `GET|POST /payroll-runs`, `POST /payroll-runs/{run}/approve`

## 10. Expenses
- `GET|POST /expenses`, `POST /expenses/{expense}/approve`, `POST /expenses/{expense}/reject`

## 11. Invoices, Payments & Treasuries
- `GET|POST /quotations`, `POST /quotations/{quotation}/approve`
- `GET|POST /invoices`, `POST /invoices/{invoice}/post`, `POST /invoices/{invoice}/credit-note`, `GET /invoices/{invoice}/print`
- `GET|POST /payments` (requires `idempotency_key`)
- `GET|POST /treasuries`

## 12. Accounting & Reports
- `GET /accounts`, `GET|POST /journal-entries`, `POST /journal-entries/{entry}/reverse`
- `GET /reports/trial-balance`
- `GET /reports/income-statement`
- `GET /reports/balance-sheet`
- `GET /reports/cash-flow`
- `GET /reports/project-profitability`
- `GET /reports/budget-vs-actual`
- `GET /reports/receivables-payables`
- `GET /reports/export/{reportType}` (CSV/Excel-compatible UTF-8 BOM & RTL Printable PDF)

## 13. AI Assistant (Read-Only)
- `POST /ai/chat` — Natural language Arabic/English query using tenant-scoped, permission-checked read-only tools. Supports `Demo Mode` without API key and pluggable LLM providers (`openai`, `gemini`, `demo`).
- `GET /ai/conversations`

## 14. Public Website (CMS) & Customer Portal
- `GET /public/{companySlug}/site` — Company branding, services, team, public projects (zero financial data), testimonials, FAQs, blog.
- `POST /public/{companySlug}/leads` — Captures quote/inspection/contact request into CRM.
- `GET /portal/projects` — Authenticated client's projects only.
- `GET /portal/projects/{project}` — Client-safe progress, stages, photos, contracts, invoices, payments (internal costs & profit strictly excluded).
- `POST /portal/change-orders/{changeOrder}/approve` — Client approval of change orders.
- `POST /portal/inquiries` — Client inquiry / change request.

## 15. OpenAPI Spec
Full machine-readable OpenAPI 3.0 specification is served at `GET /api/v1/openapi.json` and stored in `docs/openapi.json`.
