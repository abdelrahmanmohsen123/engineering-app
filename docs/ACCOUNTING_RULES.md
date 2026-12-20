# BuildFlow ERP — Accounting Rules & Financial Engine

## 1. Fundamental Principles
1. **Double-Entry Accounting**: Every approved financial transaction posts a balanced `JournalEntry` where `SUM(debit) === SUM(credit)` to the cent (`bccomp(..., 2) === 0`).
2. **Immutability**: Posted journal entries cannot be edited or deleted. Corrections require a reversal journal entry referencing `reversed_entry_id`.
3. **Decimal Precision**: All amounts are stored in `DECIMAL(15,2)` and computed using `bcmath` (2-decimal scale) in PHP—never floating point.
4. **Idempotency & Concurrency**: Every financial posting accepts an `idempotency_key` (unique per company) and runs inside `DB::transaction()` with row locking (`lockForUpdate()`).
5. **Strict Separation of Concepts**:
   - **Contract Value** ≠ **Invoiced Amount** ≠ **Recognized Revenue** ≠ **Cash Collected**.
   - **Cash Flow** ≠ **Accounting Profit**.
   - Signing a contract does **not** recognize revenue.

## 2. Standard Chart of Accounts (Per Tenant)
| Code | Account Name (AR) | Account Name (EN) | Type |
|---|---|---|---|
| `1010` | الخزينة الرئيسية | Main Cash Treasury | Asset |
| `1020` | الحساب البنكي | Bank Account | Asset |
| `1100` | العملاء والمدينون | Accounts Receivable | Asset |
| `1200` | مخزون الخامات | Materials Inventory | Asset |
| `1300` | سلف العمال والموظفين | Worker & Employee Advances | Asset |
| `2010` | الموردون والدائنون | Accounts Payable (Suppliers) | Liability |
| `2020` | مستحقات مقاولي الباطن | Subcontractor Payables | Liability |
| `2030` | مستحقات العمال | Worker Wages Payable | Liability |
| `2040` | مستحقات الموظفين | Salaries Payable | Liability |
| `2100` | دفعات مقدمة من العملاء | Customer Unearned Revenue | Liability |
| `2200` | ضريبة القيمة المضافة | VAT Payable | Liability |
| `3010` | رأس المال | Owner Equity | Equity |
| `3020` | الأرباح المحتجزة | Retained Earnings | Equity |
| `4010` | إيرادات المشروعات | Project Revenue | Revenue |
| `5010` | تكلفة خامات المشروعات | Project Materials Cost | Expense (COGS) |
| `5020` | تكلفة عمالة المشروعات | Project Labor Cost | Expense (COGS) |
| `5030` | تكلفة مقاولي الباطن | Subcontractor Cost | Expense (COGS) |
| `5040` | مصروفات مشروعات مباشرة أخرى | Other Direct Project Expenses | Expense (COGS) |
| `5100` | مصروفات إدارية وعمومية | Administrative Expenses | Expense |
| `5110` | مرتبات الموظفين الإداريين | Administrative Salaries | Expense |

## 3. Automated Posting Rules (Zero Double-Counting)
- **Material Purchase to Inventory**: `DR 1200 Materials Inventory` / `CR 2010 Accounts Payable` (no project cost yet).
- **Material Issued from Inventory to Project**: `DR 5010 Project Materials Cost (project_id)` / `CR 1200 Materials Inventory`.
- **Direct Material Purchase to Site (Bypass Inventory)**: `DR 5010 Project Materials Cost (project_id)` / `CR 2010 Accounts Payable` (posted once only—never double-counted).
- **Worker Advance**: `DR 1300 Worker Advances` / `CR 1010/1020 Cash/Bank` (Asset transfer, NOT a labor expense).
- **Worker Timesheet Accrual**: `DR 5020 Project Labor Cost (project_id)` / `CR 2030 Worker Wages Payable`.
- **Worker Settlement (with Advance Deduction)**: `DR 2030 Worker Wages Payable` / `CR 1300 Worker Advances` (for advance portion) + `CR 1010/1020 Cash/Bank` (for net cash paid).
- **Subcontractor Progress Claim Approved**: `DR 5030 Subcontractor Cost (project_id)` / `CR 2020 Subcontractor Payables`.
- **Direct Project Expense Approved**: `DR 5040 Other Direct Project Expenses (project_id)` / `CR 1010/1020 Cash/Bank` (or Payable).
- **Sales Invoice / Progress Billing Posted**: `DR 1100 Accounts Receivable` / `CR 4010 Project Revenue` (+ `CR 2200 VAT Payable` if tax applies).
- **Customer Payment Received**: `DR 1010/1020 Cash/Bank` / `CR 1100 Accounts Receivable`.

## 4. Project Financial Formulas (Reference Verification)
- `Adjusted Contract Value = Original Contract + Approved Change Orders`
- `Customer Receivable = Net Posted Invoices - Allocated Customer Payments`
- `Unbilled Contract Value = Adjusted Contract Value - Net Posted Invoices`
- `Actual Recognized Costs = Materials Cost + Labor Cost + Subcontractor Cost + Equipment + Other Direct Expenses + Allocated Overhead`
- `Forecast Final Cost = Actual Recognized Costs + Estimated Cost To Complete`
- `Expected Project Profit = Adjusted Contract Value - Forecast Final Cost`
- `Expected Profit Margin (%) = (Expected Project Profit / Adjusted Contract Value) * 100`
- `Actual Recognized Profit = Recognized Project Revenue - Actual Recognized Costs`
- `Project Cash Flow = Project Cash Inflows - Project Cash Outflows`

### Reference Benchmark (Villa Fifth Settlement — `PRJ-2027-001`)
| Metric | Reference Value (EGP) |
|---|---:|
| Adjusted Contract Value | `850,000.00` |
| Net Posted Invoices | `650,000.00` |
| Customer Payments | `500,000.00` |
| Customer Receivable | `150,000.00` |
| Unbilled Contract Value | `200,000.00` |
| Materials Cost | `300,000.00` |
| Labor Cost | `100,000.00` |
| Subcontractor Cost | `50,000.00` |
| Other Direct Expenses | `20,000.00` |
| Actual Recognized Costs | `470,000.00` |
| Paid Project Costs | `390,000.00` |
| Unpaid Project Liabilities | `80,000.00` |
| Estimated Cost To Complete | `210,000.00` |
| Forecast Final Cost | `680,000.00` |
| Expected Project Profit | `170,000.00` |
| Expected Profit Margin | `20.00%` |
| Net Project Cash Flow | `110,000.00` |
