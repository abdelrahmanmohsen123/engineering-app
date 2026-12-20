<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Material;
use App\Models\MaterialMovement;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SubcontractorClaim;
use App\Models\Supplier;
use App\Models\Worker;
use App\Models\WorkerAdvance;
use App\Models\WorkerTimesheet;
use App\Services\ErpTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function materials(): JsonResponse
    {
        return response()->json(['data' => Material::with('defaultSupplier:id,name')->orderBy('name')->get()]);
    }

    public function storeMaterial(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'default_supplier_id' => ['nullable', 'integer'],
            'last_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['average_cost'] = $validated['last_purchase_price'] ?? 0;

        return response()->json(['data' => Material::create($validated)], 201);
    }

    public function materialMovements(): JsonResponse
    {
        return response()->json([
            'data' => MaterialMovement::with('material:id,name,unit', 'project:id,name,code', 'supplier:id,name')
                ->latest('movement_date')
                ->limit(100)
                ->get(),
        ]);
    }

    public function storeMaterialMovement(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'project_id' => ['nullable', 'integer'],
            'to_project_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'movement_type' => ['required', 'in:purchase_to_stock,purchase_direct_site,issue_to_project,transfer,return,waste,adjustment'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'movement_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['company_id'] = $request->user()->company_id;
        $movement = $erp->recordMaterialMovement($validated, $request->user()->id);

        return response()->json(['data' => $movement], 201);
    }

    public function suppliers(Request $request): JsonResponse
    {
        $query = Supplier::query()->orderBy('name');
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        return response()->json(['data' => $query->get()]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:supplier,subcontractor'],
            'specialty' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'bank_account' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => Supplier::create($validated)], 201);
    }

    public function subcontractorClaims(): JsonResponse
    {
        return response()->json([
            'data' => SubcontractorClaim::with('project:id,name,code', 'supplier:id,name')->latest('claim_date')->get(),
        ]);
    }

    public function storeSubcontractorClaim(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'title' => ['required', 'string', 'max:255'],
            'gross_amount' => ['required', 'numeric', 'gt:0'],
            'retention_amount' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'claim_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $retention = (float) ($validated['retention_amount'] ?? 0);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $net = max(0, round((float) $validated['gross_amount'] - $retention - $deductions, 2));

        $claim = SubcontractorClaim::create([
            ...$validated,
            'claim_number' => 'CLM-' . now()->year . '-' . str_pad((string) (SubcontractorClaim::count() + 1), 4, '0', STR_PAD_LEFT),
            'retention_amount' => $retention,
            'deductions' => $deductions,
            'net_amount' => $net,
            'status' => 'draft',
        ]);

        return response()->json(['data' => $claim], 201);
    }

    public function approveSubcontractorClaim(Request $request, SubcontractorClaim $claim, ErpTransactionService $erp): JsonResponse
    {
        return response()->json(['data' => $erp->approveSubcontractorClaim($claim, $request->user()->id)]);
    }

    public function workers(): JsonResponse
    {
        $workers = Worker::orderBy('name')->get()->map(function (Worker $w) {
            $earned = (float) $w->timesheets()->sum('total_earned');
            $advances = (float) $w->advances()->sum('amount');
            $settledAdv = (float) $w->advances()->sum('settled_amount');
            $paid = (float) $w->payments()->where('payment_type', 'worker_settlement')->sum('amount');
            $offset = (float) $w->payments()->where('payment_type', 'worker_settlement')->sum('advance_offset');
            return [
                ...$w->toArray(),
                'total_earned' => round($earned, 2),
                'open_advances' => round(max(0, $advances - $settledAdv), 2),
                'total_paid' => round($paid, 2),
                'balance_due' => round(max(0, $earned - ($paid + $offset)), 2),
            ];
        });

        return response()->json(['data' => $workers]);
    }

    public function storeWorker(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'craft' => ['required', 'string', 'max:60'],
            'pay_type' => ['required', 'in:daily,hourly,meter,piece,lump_sum'],
            'default_rate' => ['required', 'numeric', 'min:0'],
        ]);

        return response()->json(['data' => Worker::create($validated)], 201);
    }

    public function workerTimesheets(Request $request): JsonResponse
    {
        $query = WorkerTimesheet::with('worker:id,name,craft,pay_type', 'project:id,name,code')->latest('work_date');
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }
        return response()->json(['data' => $query->limit(200)->get()]);
    }

    public function bulkWorkerTimesheets(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.worker_id' => ['required', 'integer', 'exists:workers,id'],
            'rows.*.project_id' => ['required', 'integer', 'exists:projects,id'],
            'rows.*.work_date' => ['required', 'date'],
            'rows.*.attendance_status' => ['nullable', 'in:present,half_day,absent'],
            'rows.*.hours' => ['nullable', 'numeric', 'min:0'],
            'rows.*.overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'rows.*.units_completed' => ['nullable', 'numeric', 'min:0'],
            'rows.*.rate_applied' => ['nullable', 'numeric', 'min:0'],
            'rows.*.bonus' => ['nullable', 'numeric', 'min:0'],
            'rows.*.deduction' => ['nullable', 'numeric', 'min:0'],
            'rows.*.notes' => ['nullable', 'string'],
        ]);

        $created = [];
        foreach ($validated['rows'] as $row) {
            $row['company_id'] = $request->user()->company_id;
            $created[] = $erp->recordWorkerTimesheet($row, $request->user()->id);
        }

        return response()->json(['data' => $created, 'count' => count($created)], 201);
    }

    public function storeWorkerAdvance(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'integer', 'exists:workers,id'],
            'project_id' => ['nullable', 'integer'],
            'treasury_id' => ['required', 'integer', 'exists:treasuries,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'advance_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['company_id'] = $request->user()->company_id;
        return response()->json(['data' => $erp->recordWorkerAdvance($validated, $request->user()->id)], 201);
    }

    public function settleWorkerWages(Request $request, ErpTransactionService $erp): JsonResponse
    {
        $validated = $request->validate([
            'worker_id' => ['required', 'integer', 'exists:workers,id'],
            'project_id' => ['nullable', 'integer'],
            'treasury_id' => ['required', 'integer', 'exists:treasuries,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'advance_offset' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['company_id'] = $request->user()->company_id;
        $validated['payment_type'] = 'worker_settlement';

        $payment = $erp->recordPayment($validated, $request->user()->id);

        WorkerTimesheet::where('worker_id', $validated['worker_id'])
            ->where('settlement_status', 'unpaid')
            ->when(! empty($validated['project_id']), fn ($q) => $q->where('project_id', $validated['project_id']))
            ->update(['settlement_status' => 'settled']);

        return response()->json(['data' => $payment], 201);
    }

    public function employees(): JsonResponse
    {
        return response()->json(['data' => Employee::with('branch:id,name')->orderBy('name')->get()]);
    }

    public function storeEmployee(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:80'],
            'department' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'hire_date' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        return response()->json(['data' => Employee::create($validated)], 201);
    }

    public function payrollRuns(): JsonResponse
    {
        return response()->json(['data' => PayrollRun::with('items.employee:id,name,job_title')->latest('period_month')->get()]);
    }

    public function storePayrollRun(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $employees = Employee::where('is_active', true)->get();
        $run = PayrollRun::create([
            'period_month' => $validated['period_month'],
            'status' => 'draft',
        ]);

        $totalGross = 0;
        $totalNet = 0;
        foreach ($employees as $emp) {
            $gross = (float) $emp->basic_salary + (float) $emp->allowances;
            PayrollItem::create([
                'payroll_run_id' => $run->id,
                'employee_id' => $emp->id,
                'basic_salary' => $emp->basic_salary,
                'allowances' => $emp->allowances,
                'net_salary' => $gross,
            ]);
            $totalGross += $gross;
            $totalNet += $gross;
        }

        $run->update(['total_gross' => $totalGross, 'total_net' => $totalNet]);

        return response()->json(['data' => $run->load('items.employee')], 201);
    }

    public function approvePayrollRun(Request $request, PayrollRun $payrollRun, ErpTransactionService $erp): JsonResponse
    {
        return response()->json(['data' => $erp->approvePayrollRun($payrollRun, $request->user()->id)]);
    }

    public function expenses(Request $request): JsonResponse
    {
        $query = Expense::with('project:id,name,code', 'responsible:id,name')->latest('expense_date');
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        return response()->json(['data' => $query->limit(150)->get()]);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'treasury_id' => ['required', 'integer', 'exists:treasuries,id'],
            'category' => ['required', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'receipt_url' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['responsible_user_id'] = $request->user()->id;
        $validated['status'] = 'pending';

        return response()->json(['data' => Expense::create($validated)], 201);
    }

    public function approveExpense(Request $request, Expense $expense, ErpTransactionService $erp): JsonResponse
    {
        return response()->json(['data' => $erp->approveExpense($expense, $request->user()->id)]);
    }

    public function rejectExpense(Expense $expense): JsonResponse
    {
        $expense->update(['status' => 'rejected']);
        return response()->json(['data' => $expense->fresh()]);
    }
}
