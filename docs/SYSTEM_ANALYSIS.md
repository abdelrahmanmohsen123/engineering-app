# BuildFlow ERP — System Analysis & Architecture

## 1. Executive Summary
**BuildFlow ERP** is a Multi-Tenant SaaS ERP & CRM platform purpose-built for engineering offices, contracting companies, interior design studios, finishing firms, and engineering consultancies.

### Core Modules
1. **Multi-Tenancy & Super Admin**: Strict tenant isolation (`company_id`), branch scoping, company branding, currency/tax settings, subscription plans (`Basic`, `Professional`, `Premium`, `Enterprise`).
2. **CRM & Leads**: Leads, inspection/quotation requests from the public website, conversion to Customers (individual/company), contracts, statements, WhatsApp/PDF/Excel sharing.
3. **Project Management & Cost Centers**: Auto-coded projects (`PRJ-YYYY-NNN`), weighted execution stages, daily site engineer reports, progress photos (before/after), BOQ & Change Orders (versioned, immutable once approved).
4. **Materials, Inventory & Purchasing**: Material catalog, average cost tracking, purchase orders, supplier invoices, stock movements (in/out/transfer/return/waste), zero double-counting of material costs.
5. **Suppliers & Subcontractors**: Distinct ledgers for suppliers vs. subcontractors, contracts, progress claims (مستخلصات), retentions, deductions, advances, and partial payments.
6. **Workers & Excel-Style Timesheets**: Multi-craft labor management (daily/hourly/meter/piece/lump-sum), fast grid entry, advances treated as balance-sheet receivables settled against wages (never double-counted as labor expense), daily/weekly/monthly settlements.
7. **HR & Payroll**: Administrative staff and engineers, salaries, attendance, leaves, overtime, advances, payroll runs, optional cost allocation to projects without double-counting.
8. **Expenses & Approval Workflow**: Project and administrative expenses with receipt uploads and role/amount-based approval workflow.
9. **Double-Entry Accounting Engine**: Chart of Accounts, strictly balanced Journal Entries (`DECIMAL(15,2)`), immutable posted entries (reversals only), idempotency keys, cash/bank treasuries, Trial Balance, Income Statement, Balance Sheet, Cash Flow.
10. **Project Financial Accounting**: Independent cost-center reporting separating Contract Value, Approved Change Orders, Recognized Revenue, Net Posted Invoices, Customer Collections, Actual Costs, Forecast Final Cost, Expected Profit, and Cash Flow.
11. **Public Website (Nuxt.js) & CMS**: Dynamic company branding, services, portfolio (only public-approved projects, zero financial leakage), before/after showcase, reviews, FAQ, blog, and lead capture.
12. **Customer Portal**: Secure client-only view of owned projects, progress, photos, contracts, invoices, payments, quotation/change-order approvals, and inquiries—strictly hiding internal costs and profit margins.
13. **Flutter Mobile App**: Role-based access, site engineer quick-entry flows, camera uploads, offline draft queue with idempotency keys.
14. **Read-Only AI Assistant**: Arabic/English natural language assistant powered by a provider-agnostic service layer with strict read-only backend tool calling, tenant/role enforcement, and an explicit Demo Mode.

## 2. Monorepo Structure
```text
buildflow-erp/
├── backend/      # Laravel 12 REST API, Sanctum, Double-Entry Accounting, AI Service, Tests
├── dashboard/    # Vue.js 3 + TypeScript + Vite Admin Dashboard (RTL Arabic / LTR English)
├── website/      # Nuxt 3 Public Website + Customer Portal
├── mobile/       # Flutter Mobile App (Role-Based + Offline Draft Queue)
├── docs/         # Architecture, ERD, Accounting Rules, API Spec, Test Plan, Demo Accounts
└── deployment/   # Docker Compose, Nginx, VPS deployment guide
```

## 3. Architectural Principles
- **Single Source of Truth**: All financial calculations, validations, and accounting postings execute exclusively in the Laravel Backend. Frontend/Mobile never compute authoritative balances.
- **Tenant Isolation**: Every tenant-owned table includes `company_id` indexed with foreign keys. Tenant context is resolved from the authenticated user (never blindly trusted from request payloads) and enforced globally via middleware, global scopes, and policies.
- **Financial Integrity**: `DECIMAL(15,2)` columns, `DB::transaction()` with row locking, idempotency keys on financial mutations, balanced journal entries (`SUM(debit) == SUM(credit)`), and reversal entries instead of hard deletes.
