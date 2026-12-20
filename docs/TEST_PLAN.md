# BuildFlow ERP — Test Plan & Acceptance Criteria

## 1. Automated Backend Tests (PHPUnit / Laravel Feature & Unit)
1. **Tenant Isolation Test (`TenantIsolationTest`)**:
   - User from Company B cannot read, update, or export Projects, Customers, Invoices, Expenses, or AI queries belonging to Company A.
   - Forging `company_id` in request payloads is ignored/blocked.
2. **Double-Entry & Financial Integrity Test (`AccountingIntegrityTest`)**:
   - Every generated journal entry has `SUM(debit) == SUM(credit)`.
   - Unbalanced entries are rejected.
   - Posted entries cannot be deleted; reversal creates an offsetting balanced entry.
   - Duplicate `idempotency_key` does not double-post payments or journal entries.
3. **Villa Fifth Settlement Reference Benchmark (`VillaReferenceFinancialTest`)**:
   - Runs the full Demo Seeder through real Business Services and asserts exact values for `PRJ-2027-001`:
     - Contract: `850,000.00`, Net Posted Invoices: `650,000.00`, Paid: `500,000.00`, Receivable: `150,000.00`, Unbilled: `200,000.00`
     - Costs: Materials `300,000.00`, Labor `100,000.00`, Subcontractors `50,000.00`, Other `20,000.00` -> Total Actual `470,000.00`
     - Paid Costs: `390,000.00`, Unpaid Liabilities: `80,000.00`
     - ETC: `210,000.00`, Forecast Final Cost: `680,000.00`, Expected Profit: `170,000.00`, Margin: `20.00%`, Cash Flow: `110,000.00`
4. **End-to-End Business Workflows (`ErpWorkflowTest`)**:
   - Lead -> Customer -> Project -> Contract -> BOQ -> Change Order approval.
   - Material purchase to stock + issue to project (verify no double cost).
   - Worker timesheet bulk entry + worker advance + settlement (verify advance is not counted as expense).
   - Expense submission + approval workflow.
   - Subcontractor progress claim + partial payment.
   - Customer invoice + partial payment + customer statement + printable RTL invoice.
5. **RBAC & Customer Portal Isolation (`PermissionsAndPortalTest`)**:
   - Site Engineer can add daily reports, timesheets, and expenses, but cannot approve payroll or view profit reports.
   - Client in Customer Portal sees only own projects and invoices, and response payload strictly omits internal costs, worker wages, and profit margins.
   - Public website endpoint strictly excludes non-public projects and all financial fields.
6. **AI Assistant & Security (`AiAssistantTest`)**:
   - Demo mode answers Villa profitability, overdue customers, plumbing materials spend, weekly worker payables, and budget overruns using live DB queries.
   - Respects tenant isolation and user permissions (unauthorized roles cannot query profit).
   - Structural safety questions return a disclaimer advising review by a licensed structural engineer.

## 2. Frontend & Website Build Verification
- `dashboard/`: TypeScript type check + `npm.cmd run build` (Vite production bundle) must succeed with zero errors.
- `website/`: `npm.cmd run build` (Nuxt 3 production build) must succeed with zero errors.
