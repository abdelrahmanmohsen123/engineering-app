# BuildFlow ERP — Demo Accounts (Development & Demo Only)

> **Warning**: These accounts are seeded by `DemoDataSeeder` strictly in `local` and `testing` environments. Do not use default demo credentials in production.

## Company 1: أركان للهندسة والتشطيبات — ARKAN Engineering (`slug: arkan-engineering`)

| Role | Email | Password | Access Scope |
|---|---|---|---|
| **Super Admin** | `superadmin@buildflow.app` | `Demo@12345` | Platform-wide company management |
| **Company Owner** | `owner@arkan.eg` | `Demo@12345` | Full ERP, Accounting, Profit Reports, AI, CMS |
| **Admin** | `admin@arkan.eg` | `Demo@12345` | Operations, Projects, CRM, CMS, Settings |
| **Accountant** | `accountant@arkan.eg` | `Demo@12345` | Double-Entry Accounting, Invoices, Payments, Reports |
| **Project Manager** | `pm@arkan.eg` | `Demo@12345` | Projects, Stages, BOQ, Expense Approvals |
| **Site Engineer** | `engineer@arkan.eg` | `Demo@12345` | Site Reports, Timesheets, Materials, Expenses (No Profit Reports) |
| **HR** | `hr@arkan.eg` | `Demo@12345` | Employees, Payroll Drafts, Workers |
| **Purchasing Officer** | `purchasing@arkan.eg` | `Demo@12345` | Materials, Inventory, Suppliers |
| **Employee** | `employee@arkan.eg` | `Demo@12345` | Assigned projects & expense submissions |
| **Client (Customer Portal)** | `client@arkan.eg` | `Demo@12345` | أحمد محمود — Villa Fifth Settlement (`PRJ-2027-001`) only, zero internal costs |

## Company 2: معمار للمقاولات الحديثة — Mimar Contracting (`slug: mimar-contracting`)

| Role | Email | Password | Purpose |
|---|---|---|---|
| **Company Owner** | `owner@mimar.eg` | `Demo@12345` | Verify strict Multi-Tenant Isolation against ARKAN Engineering |
