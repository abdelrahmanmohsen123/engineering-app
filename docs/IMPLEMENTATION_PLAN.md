# BuildFlow ERP — Implementation Plan

## Phased Execution Roadmap

1. **Phase 1 — Architecture, Database, Tenancy, Auth & Permissions**
   - Monorepo setup, Laravel 12 backend, MySQL configuration, Sanctum auth.
   - Multi-tenant middleware, `BelongsToCompany` trait & global scope, role/permission RBAC, branch/project scoping, and Audit Log.
2. **Phase 2 — CRM, Projects, Contracts, BOQ & Execution Stages**
   - Leads (with public capture & conversion), Customers with statements.
   - Projects (`PRJ-YYYY-NNN`), Contracts, Change Orders (approval required before modifying contract value), versioned BOQ, weighted stages, daily site reports, and media.
3. **Phase 3 — Materials, Suppliers, Subcontractors, Workers, HR & Expenses**
   - Material catalog, stock movements (purchase/issue/transfer/return/waste), average cost, zero double-counting.
   - Suppliers & Subcontractors (with progress claims and retentions).
   - Workers with Excel-style bulk timesheets, advances settled against wages.
   - HR employees, payroll runs, and approval-gated expenses.
4. **Phase 4 — Double-Entry Accounting, Invoices, Payments & Reports**
   - Chart of Accounts seeding per tenant, strictly balanced transactional Journal Entries, idempotency, reversal entries.
   - Quotations, Sales/Purchase Invoices, Progress Billing, Receipts, Vouchers, Credit Notes, Refunds.
   - Project Cost-Center Financial Engine & 19 operational/financial reports + Arabic RTL PDF/CSV exports.
5. **Phase 5 — Admin Dashboard (Vue 3 + TypeScript) & CMS**
   - RTL Arabic / LTR English UI with Navy/Slate/Warm White/Teal palette and Cairo font.
   - Full CRUD & workflows for all modules, Excel-style timesheet grid, charts, CMS editor, and Super Admin panel.
6. **Phase 6 — Public Website (Nuxt 3) & Customer Portal**
   - Dynamic tenant website driven by CMS API, lead capture to CRM, portfolio with before/after, and authenticated Customer Portal.
7. **Phase 7 — Flutter Mobile Application**
   - Role-based mobile UI, quick site engineer actions, offline draft queue with idempotency keys, AI assistant, and client views.
8. **Phase 8 — AI Assistant (Read-Only Tool-Calling)**
   - Provider-agnostic service layer, tenant/permission-checked backend tools, citation of periods/sources, and explicit Demo Mode.
9. **Phase 9 — Demo Data, Automated Testing & UI/UX Verification**
   - Realistic Egyptian demo data (`ARKAN Engineering`) + second tenant for isolation tests, exact Villa Fifth Settlement reference verification, full PHPUnit suite.
10. **Phase 10 — Deployment Documentation & Final Review**
    - Docker Compose, Nginx config, VPS guide, `README.md`, `DEMO_ACCOUNTS.md`, `IMPLEMENTATION_STATUS.md`.
