<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    public function leads(Request $request): JsonResponse
    {
        $query = Lead::query()->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        return response()->json(['data' => $query->paginate(25)]);
    }

    public function storeLead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'source' => ['nullable', 'string', 'max:60'],
            'request_type' => ['nullable', 'in:quotation,inspection,contact'],
            'project_type' => ['nullable', 'string', 'max:60'],
            'location' => ['nullable', 'string', 'max:255'],
            'estimated_area' => ['nullable', 'numeric', 'min:0'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $lead = Lead::create($validated);

        return response()->json(['data' => $lead], 201);
    }

    public function convertLead(Lead $lead, AuditLogService $audit): JsonResponse
    {
        if ($lead->converted_customer_id) {
            return response()->json(['data' => $lead->convertedCustomer]);
        }

        $customer = Customer::create([
            'branch_id' => $lead->branch_id,
            'name' => $lead->name,
            'phone' => $lead->phone,
            'whatsapp' => $lead->whatsapp ?? $lead->phone,
            'email' => $lead->email,
            'address' => $lead->location,
            'source' => $lead->source,
            'notes' => $lead->notes,
        ]);

        $lead->update([
            'status' => 'converted',
            'converted_customer_id' => $customer->id,
        ]);

        $audit->log('lead.converted', $lead, null, ['customer_id' => $customer->id]);

        return response()->json(['data' => $customer, 'lead' => $lead->fresh()], 201);
    }

    public function customers(Request $request): JsonResponse
    {
        $query = Customer::withCount('projects')->latest();
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        return response()->json(['data' => $query->paginate(30)]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'type' => ['nullable', 'in:individual,company'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $customer = Customer::create($validated);

        return response()->json(['data' => $customer], 201);
    }

    public function showCustomer(Customer $customer): JsonResponse
    {
        $customer->load(['projects', 'invoices', 'payments']);

        $totalContracts = (float) $customer->projects->sum(fn ($p) => (float) $p->original_contract_value + (float) $p->approved_change_orders_value);
        $totalInvoiced = (float) $customer->invoices->whereIn('invoice_type', ['sales', 'progress_billing'])->whereIn('status', ['posted', 'partially_paid', 'paid', 'overdue'])->sum('total');
        $totalPaid = (float) $customer->payments->where('payment_type', 'receipt')->sum('amount');
        $totalRefunded = (float) $customer->payments->where('payment_type', 'refund')->sum('amount');

        return response()->json([
            'data' => $customer,
            'financial_summary' => [
                'total_contracts' => round($totalContracts, 2),
                'total_invoiced' => round($totalInvoiced, 2),
                'total_paid' => round($totalPaid, 2),
                'total_refunded' => round($totalRefunded, 2),
                'current_receivable' => round($totalInvoiced - ($totalPaid - $totalRefunded), 2),
                'unbilled_contracts' => round($totalContracts - $totalInvoiced, 2),
            ],
        ]);
    }

    public function customerStatement(Customer $customer): JsonResponse
    {
        $invoices = Invoice::where('customer_id', $customer->id)
            ->whereIn('invoice_type', ['sales', 'progress_billing', 'credit_note'])
            ->whereIn('status', ['posted', 'partially_paid', 'paid', 'overdue'])
            ->orderBy('issue_date')
            ->get();

        $payments = Payment::where('customer_id', $customer->id)
            ->whereIn('payment_type', ['receipt', 'refund'])
            ->orderBy('payment_date')
            ->get();

        $entries = [];
        foreach ($invoices as $inv) {
            $isCredit = $inv->invoice_type === 'credit_note';
            $entries[] = [
                'date' => $inv->issue_date,
                'reference' => $inv->invoice_number,
                'description' => $isCredit ? 'إشعار دائن' : 'فاتورة مشروع',
                'debit' => $isCredit ? 0 : (float) $inv->total,
                'credit' => $isCredit ? (float) $inv->total : 0,
            ];
        }
        foreach ($payments as $pay) {
            $isRefund = $pay->payment_type === 'refund';
            $entries[] = [
                'date' => $pay->payment_date,
                'reference' => $pay->reference_number ?? ('PAY-' . $pay->id),
                'description' => $isRefund ? 'استرداد مبلغ للعميل' : 'إيصال قبض من العميل',
                'debit' => $isRefund ? (float) $pay->amount : 0,
                'credit' => $isRefund ? 0 : (float) $pay->amount,
            ];
        }

        usort($entries, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $running = 0.0;
        foreach ($entries as &$e) {
            $running += ($e['debit'] - $e['credit']);
            $e['balance'] = round($running, 2);
        }

        return response()->json([
            'customer' => $customer->only(['id', 'name', 'phone', 'whatsapp', 'email']),
            'closing_balance' => round($running, 2),
            'entries' => $entries,
        ]);
    }
}
