<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Treasury;
use App\Services\AccountingService;
use App\Services\ErpTransactionService;
use App\Services\ProjectFinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    public function quotations(): JsonResponse
    {
        return response()->json(['data' => Quotation::with('customer:id,name', 'project:id,name,code')->latest()->get()]);
    }

    public function storeQuotation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'project_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $subtotal = array_reduce($validated['items'], fn ($c, $i) => $c + ((float) ($i['quantity'] ?? 1) * (float) ($i['unit_price'] ?? 0)), 0.0);
        $discount = (float) ($validated['discount'] ?? 0);
        $taxRate = (float) ($validated['tax_rate'] ?? 0);
        $tax = round(($subtotal - $discount) * ($taxRate / 100), 2);
        $total = round($subtotal - $discount + $tax, 2);

        $q = Quotation::create([
            ...$validated,
            'quotation_number' => 'QT-' . now()->year . '-' . str_pad((string) (Quotation::count() + 1), 4, '0', STR_PAD_LEFT),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax_amount' => $tax,
            'total' => $total,
            'status' => 'sent',
        ]);

        return response()->json(['data' => $q], 201);
    }

    public function invoices(Request $request): JsonResponse
    {
        $query = Invoice::with('customer:id,name', 'supplier:id,name', 'project:id,name,code', 'items')->latest('issue_date');
        if ($request->filled('invoice_type')) {
            $query->where('invoice_type', $request->input('invoice_type'));
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }
        return response()->json(['data' => $query->limit(150)->get()]);
    }

    public function storeInvoice(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'invoice_type' => ['required', 'in:sales,purchase,progress_billing,credit_note'],
            'project_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'auto_post' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($validated, $request) {
            $subtotal = 0.0;
            foreach ($validated['items'] as $it) {
                $subtotal += ((float) $it['quantity'] * (float) $it['unit_price']);
            }
            $discount = (float) ($validated['discount'] ?? 0);
            $taxRate = (float) ($validated['tax_rate'] ?? 0);
            $tax = round(($subtotal - $discount) * ($taxRate / 100), 2);
            $total = round($subtotal - $discount + $tax, 2);

            $prefix = match ($validated['invoice_type']) {
                'purchase' => 'PINV',
                'credit_note' => 'CN',
                default => $request->user()->company?->invoice_prefix ?? 'INV',
            };

            $inv = Invoice::create([
                'project_id' => $validated['project_id'] ?? null,
                'customer_id' => $validated['customer_id'] ?? null,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'invoice_type' => $validated['invoice_type'],
                'invoice_number' => $prefix . '-' . now()->year . '-' . str_pad((string) (Invoice::count() + 1), 4, '0', STR_PAD_LEFT),
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'] ?? $validated['issue_date'],
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'tax_amount' => $tax,
                'total' => $total,
                'status' => 'draft',
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['items'] as $it) {
                InvoiceItem::create([
                    'invoice_id' => $inv->id,
                    'description' => $it['description'],
                    'unit' => $it['unit'] ?? 'unit',
                    'quantity' => $it['quantity'],
                    'unit_price' => $it['unit_price'],
                    'line_total' => round((float) $it['quantity'] * (float) $it['unit_price'], 2),
                ]);
            }

            return $inv;
        });

        if (! empty($validated['auto_post'])) {
            $invoice = $erp->postInvoice($invoice, $request->user()->id);
        }

        return response()->json(['data' => $invoice->load('items')], 201);
    }

    public function postInvoice(Request $request, Invoice $invoice, ErpTransactionService $erp): JsonResponse
    {
        return response()->json(['data' => $erp->postInvoice($invoice, $request->user()->id)]);
    }

    public function printInvoice(Invoice $invoice): Response
    {
        $invoice->load('items', 'customer', 'project', 'company');
        $company = $invoice->company;
        $rowsHtml = '';
        foreach ($invoice->items as $idx => $item) {
            $rowsHtml .= sprintf(
                '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                $idx + 1,
                e($item->description),
                e($item->unit),
                number_format((float) $item->quantity, 2),
                number_format((float) $item->unit_price, 2),
                number_format((float) $item->line_total, 2)
            );
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<title>فاتورة {$invoice->invoice_number}</title>
<style>
  body { font-family: 'Cairo', Tahoma, Arial, sans-serif; color: #0F2942; padding: 32px; background: #fff; }
  .header { display: flex; justify-content: space-between; border-bottom: 3px solid {$company->primary_color}; padding-bottom: 16px; margin-bottom: 24px; }
  h1 { margin: 0; color: {$company->primary_color}; }
  table { width: 100%; border-collapse: collapse; margin-top: 20px; }
  th, td { border: 1px solid #cbd5e1; padding: 10px; text-align: right; }
  th { background: {$company->primary_color}; color: #fff; }
  .totals { margin-top: 20px; width: 320px; margin-right: auto; }
  .totals td { font-weight: bold; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>
  <div class="header">
    <div>
      <h1>{$company->name}</h1>
      <div>{$company->address} | {$company->phone}</div>
    </div>
    <div>
      <h2>فاتورة رقم: {$invoice->invoice_number}</h2>
      <div>تاريخ الإصدار: {$invoice->issue_date}</div>
      <div>تاريخ الاستحقاق: {$invoice->due_date}</div>
    </div>
  </div>
  <div><strong>العميل:</strong> {$invoice->customer?->name} | <strong>المشروع:</strong> {$invoice->project?->name}</div>
  <table>
    <thead><tr><th>#</th><th>البند</th><th>الوحدة</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr></thead>
    <tbody>{$rowsHtml}</tbody>
  </table>
  <table class="totals">
    <tr><td>المجموع الفرعي</td><td>{$invoice->subtotal} {$company->currency}</td></tr>
    <tr><td>الخصم</td><td>{$invoice->discount} {$company->currency}</td></tr>
    <tr><td>الضريبة</td><td>{$invoice->tax_amount} {$company->currency}</td></tr>
    <tr><td>الإجمالي المستحق</td><td>{$invoice->total} {$company->currency}</td></tr>
    <tr><td>المدفوع</td><td>{$invoice->paid_amount} {$company->currency}</td></tr>
  </table>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public function payments(): JsonResponse
    {
        return response()->json([
            'data' => Payment::with('treasury:id,name', 'project:id,name,code', 'customer:id,name', 'supplier:id,name', 'worker:id,name')
                ->latest('payment_date')
                ->limit(150)
                ->get(),
        ]);
    }

    public function storePayment(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'treasury_id' => ['required', 'integer', 'exists:treasuries,id'],
            'project_id' => ['nullable', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'worker_id' => ['nullable', 'integer'],
            'subcontractor_claim_id' => ['nullable', 'integer'],
            'payment_type' => ['required', 'in:receipt,voucher,refund,worker_settlement'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'advance_offset' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['company_id'] = $request->user()->company_id;
        return response()->json(['data' => $erp->recordPayment($validated, $request->user()->id)], 201);
    }

    public function treasuries(): JsonResponse
    {
        return response()->json(['data' => Treasury::with('account:id,code,name_ar')->get()]);
    }

    public function accounts(): JsonResponse
    {
        return response()->json(['data' => Account::orderBy('code')->get()]);
    }

    public function journalEntries(): JsonResponse
    {
        return response()->json([
            'data' => JournalEntry::with('lines.account:id,code,name_ar,name_en', 'project:id,name,code')
                ->latest('entry_date')
                ->limit(100)
                ->get(),
        ]);
    }

    public function storeJournalEntry(Request $request, AccountingService $accounting): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'integer'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_code' => ['required', 'string'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string'],
        ]);

        $je = $accounting->postJournalEntry(
            companyId: (int) $request->user()->company_id,
            entryDate: $validated['entry_date'],
            description: $validated['description'],
            lines: $validated['lines'],
            referenceType: 'manual',
            projectId: $validated['project_id'] ?? null,
            idempotencyKey: $validated['idempotency_key'] ?? null,
            createdBy: $request->user()->id
        );

        return response()->json(['data' => $je], 201);
    }

    public function reverseJournalEntry(Request $request, JournalEntry $journalEntry, AccountingService $accounting): JsonResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $rev = $accounting->reverseJournalEntry($journalEntry, $validated['reason'], $request->user()->id);

        return response()->json(['data' => $rev], 201);
    }

    public function trialBalance(Request $request, AccountingService $accounting): JsonResponse
    {
        return response()->json($accounting->trialBalance(
            (int) $request->user()->company_id,
            $request->input('from'),
            $request->input('to')
        ));
    }

    public function incomeStatement(Request $request, AccountingService $accounting): JsonResponse
    {
        return response()->json($accounting->incomeStatement(
            (int) $request->user()->company_id,
            $request->input('from'),
            $request->input('to')
        ));
    }

    public function balanceSheet(Request $request, AccountingService $accounting): JsonResponse
    {
        return response()->json($accounting->balanceSheet(
            (int) $request->user()->company_id,
            $request->input('as_of')
        ));
    }

    public function projectProfitabilityReport(ProjectFinancialService $financials): JsonResponse
    {
        $rows = Project::with('customer:id,name')->get()->map(fn (Project $p) => [
            'customer_name' => $p->customer?->name,
            'status' => $p->status,
            ...$financials->summary($p),
        ]);

        return response()->json(['data' => $rows]);
    }

    public function exportCsv(string $reportType, Request $request, AccountingService $accounting, ProjectFinancialService $financials): Response
    {
        $companyId = (int) $request->user()->company_id;
        $csv = "\xEF\xBB\xBF"; // UTF-8 BOM for Arabic Excel compatibility

        if ($reportType === 'trial-balance') {
            $tb = $accounting->trialBalance($companyId);
            $csv .= "Code,Account AR,Account EN,Type,Debit,Credit,Balance\n";
            foreach ($tb['items'] as $r) {
                $csv .= sprintf("\"%s\",\"%s\",\"%s\",\"%s\",%.2f,%.2f,%.2f\n", $r['code'], $r['name_ar'], $r['name_en'], $r['type'], $r['debit'], $r['credit'], $r['balance']);
            }
        } else {
            $csv .= "Code,Project,Contract Value,Actual Cost,Forecast Final Cost,Expected Profit,Margin %,Cash Flow\n";
            foreach (Project::all() as $p) {
                $f = $financials->summary($p);
                $csv .= sprintf("\"%s\",\"%s\",%.2f,%.2f,%.2f,%.2f,%.2f,%.2f\n", $p->code, $p->name, $f['adjusted_contract_value'], $f['actual_recognized_costs'], $f['forecast_final_cost'], $f['expected_project_profit'], $f['expected_profit_margin_pct'], $f['net_cash_flow']);
            }
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"buildflow-{$reportType}.csv\"",
        ]);
    }
}
