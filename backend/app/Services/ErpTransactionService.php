<?php

namespace App\Services;

use App\Models\ChangeOrder;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\MaterialMovement;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Models\Project;
use App\Models\SubcontractorClaim;
use App\Models\Treasury;
use App\Models\Worker;
use App\Models\WorkerAdvance;
use App\Models\WorkerTimesheet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ErpTransactionService
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly AuditLogService $audit
    ) {}

    public function approveChangeOrder(ChangeOrder $co, ?int $userId = null): ChangeOrder
    {
        if ($co->status === 'approved') {
            return $co;
        }

        return DB::transaction(function () use ($co, $userId) {
            $co->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            $project = Project::withoutGlobalScopes()->lockForUpdate()->findOrFail($co->project_id);
            $newCoTotal = bcadd(
                number_format((float) $project->approved_change_orders_value, 2, '.', ''),
                number_format((float) $co->amount, 2, '.', ''),
                2
            );
            $project->update(['approved_change_orders_value' => $newCoTotal]);

            $this->audit->log('change_order.approved', $co, null, ['amount' => $co->amount]);

            return $co->fresh();
        });
    }

    public function postInvoice(Invoice $invoice, ?int $userId = null): Invoice
    {
        if ($invoice->status !== 'draft') {
            return $invoice;
        }

        return DB::transaction(function () use ($invoice, $userId) {
            $companyId = (int) $invoice->company_id;
            $subtotal = number_format((float) $invoice->subtotal, 2, '.', '');
            $discount = number_format((float) $invoice->discount, 2, '.', '');
            $netRevenue = bcsub($subtotal, $discount, 2);
            $tax = number_format((float) $invoice->tax_amount, 2, '.', '');
            $total = number_format((float) $invoice->total, 2, '.', '');

            if (in_array($invoice->invoice_type, ['sales', 'progress_billing'], true)) {
                $lines = [
                    ['account_code' => '1100', 'debit' => $total, 'credit' => 0, 'project_id' => $invoice->project_id],
                    ['account_code' => '4010', 'debit' => 0, 'credit' => $netRevenue, 'project_id' => $invoice->project_id],
                ];
                if (bccomp($tax, '0.00', 2) > 0) {
                    $lines[] = ['account_code' => '2200', 'debit' => 0, 'credit' => $tax, 'project_id' => $invoice->project_id];
                }
            } elseif ($invoice->invoice_type === 'credit_note') {
                $lines = [
                    ['account_code' => '4010', 'debit' => $netRevenue, 'credit' => 0, 'project_id' => $invoice->project_id],
                    ['account_code' => '1100', 'debit' => 0, 'credit' => $total, 'project_id' => $invoice->project_id],
                ];
                if (bccomp($tax, '0.00', 2) > 0) {
                    $lines[] = ['account_code' => '2200', 'debit' => $tax, 'credit' => 0, 'project_id' => $invoice->project_id];
                }
            } elseif ($invoice->invoice_type === 'purchase') {
                $debitAccount = $invoice->project_id ? '5010' : '1200';
                $lines = [
                    ['account_code' => $debitAccount, 'debit' => $total, 'credit' => 0, 'project_id' => $invoice->project_id],
                    ['account_code' => '2010', 'debit' => 0, 'credit' => $total, 'project_id' => $invoice->project_id],
                ];
            } else {
                throw new InvalidArgumentException("Unsupported invoice type: {$invoice->invoice_type}");
            }

            $je = $this->accounting->postJournalEntry(
                companyId: $companyId,
                entryDate: $invoice->issue_date,
                description: "Invoice {$invoice->invoice_number} ({$invoice->invoice_type})",
                lines: $lines,
                referenceType: 'invoice',
                referenceId: $invoice->id,
                projectId: $invoice->project_id,
                idempotencyKey: 'invoice_post_' . $invoice->id,
                createdBy: $userId
            );

            $invoice->update([
                'status' => 'posted',
                'journal_entry_id' => $je->id,
            ]);

            return $invoice->fresh();
        });
    }

    public function recordPayment(array $data, ?int $userId = null): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            $companyId = (int) $data['company_id'];
            $idempotencyKey = $data['idempotency_key'] ?? null;

            if ($idempotencyKey) {
                $existing = Payment::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $treasury = Treasury::withoutGlobalScopes()->lockForUpdate()->findOrFail($data['treasury_id']);
            $treasuryAccountCode = $treasury->account?->code ?? ($treasury->type === 'bank' ? '1020' : '1010');

            $amount = number_format((float) $data['amount'], 2, '.', '');
            $advanceOffset = number_format((float) ($data['advance_offset'] ?? 0), 2, '.', '');
            $type = $data['payment_type']; // receipt | voucher | refund | worker_settlement
            $projectId = $data['project_id'] ?? null;
            $date = $data['payment_date'] ?? now()->toDateString();

            $lines = [];
            if ($type === 'receipt') {
                $lines = [
                    ['account_code' => $treasuryAccountCode, 'debit' => $amount, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => '1100', 'debit' => 0, 'credit' => $amount, 'project_id' => $projectId],
                ];
                $treasury->current_balance = bcadd((string) $treasury->current_balance, $amount, 2);
            } elseif ($type === 'refund') {
                $lines = [
                    ['account_code' => '1100', 'debit' => $amount, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => $treasuryAccountCode, 'debit' => 0, 'credit' => $amount, 'project_id' => $projectId],
                ];
                $treasury->current_balance = bcsub((string) $treasury->current_balance, $amount, 2);
            } elseif ($type === 'voucher') {
                $payableAccount = ! empty($data['subcontractor_claim_id']) ? '2020' : '2010';
                $lines = [
                    ['account_code' => $payableAccount, 'debit' => $amount, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => $treasuryAccountCode, 'debit' => 0, 'credit' => $amount, 'project_id' => $projectId],
                ];
                $treasury->current_balance = bcsub((string) $treasury->current_balance, $amount, 2);
            } elseif ($type === 'worker_settlement') {
                $grossSettled = bcadd($amount, $advanceOffset, 2);
                $lines = [
                    ['account_code' => '2030', 'debit' => $grossSettled, 'credit' => 0, 'project_id' => $projectId],
                ];
                if (bccomp($amount, '0.00', 2) > 0) {
                    $lines[] = ['account_code' => $treasuryAccountCode, 'debit' => 0, 'credit' => $amount, 'project_id' => $projectId];
                    $treasury->current_balance = bcsub((string) $treasury->current_balance, $amount, 2);
                }
                if (bccomp($advanceOffset, '0.00', 2) > 0) {
                    $lines[] = ['account_code' => '1300', 'debit' => 0, 'credit' => $advanceOffset, 'project_id' => $projectId];
                }
            } else {
                throw new InvalidArgumentException("Unsupported payment type: {$type}");
            }

            $treasury->save();

            $payment = Payment::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'treasury_id' => $treasury->id,
                'project_id' => $projectId,
                'invoice_id' => $data['invoice_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'worker_id' => $data['worker_id'] ?? null,
                'subcontractor_claim_id' => $data['subcontractor_claim_id'] ?? null,
                'payment_type' => $type,
                'amount' => $amount,
                'advance_offset' => $advanceOffset,
                'payment_date' => $date,
                'payment_method' => $data['payment_method'] ?? $treasury->type,
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $userId,
            ]);

            $je = $this->accounting->postJournalEntry(
                companyId: $companyId,
                entryDate: $date,
                description: $data['notes'] ?? "Payment #{$payment->id} ({$type})",
                lines: $lines,
                referenceType: 'payment',
                referenceId: $payment->id,
                projectId: $projectId,
                idempotencyKey: 'payment_je_' . $payment->id,
                createdBy: $userId
            );

            $payment->update(['journal_entry_id' => $je->id]);

            // Update linked invoice paid_amount
            if ($payment->invoice_id) {
                $inv = Invoice::withoutGlobalScopes()->lockForUpdate()->find($payment->invoice_id);
                if ($inv) {
                    $newPaid = bcadd((string) $inv->paid_amount, $amount, 2);
                    $status = bccomp($newPaid, (string) $inv->total, 2) >= 0 ? 'paid' : 'partially_paid';
                    $inv->update(['paid_amount' => $newPaid, 'status' => $status]);
                }
            }

            // Update linked subcontractor claim paid_amount
            if ($payment->subcontractor_claim_id) {
                $claim = SubcontractorClaim::withoutGlobalScopes()->lockForUpdate()->find($payment->subcontractor_claim_id);
                if ($claim) {
                    $newPaid = bcadd((string) $claim->paid_amount, $amount, 2);
                    $status = bccomp($newPaid, (string) $claim->net_amount, 2) >= 0 ? 'paid' : 'partially_paid';
                    $claim->update(['paid_amount' => $newPaid, 'status' => $status]);
                }
            }

            // Settle worker advances if advance_offset > 0
            if ($type === 'worker_settlement' && $payment->worker_id && bccomp($advanceOffset, '0.00', 2) > 0) {
                $remaining = $advanceOffset;
                $openAdvances = WorkerAdvance::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('worker_id', $payment->worker_id)
                    ->whereRaw('amount > settled_amount')
                    ->orderBy('advance_date')
                    ->lockForUpdate()
                    ->get();

                foreach ($openAdvances as $adv) {
                    if (bccomp($remaining, '0.00', 2) <= 0) {
                        break;
                    }
                    $unsettled = bcsub((string) $adv->amount, (string) $adv->settled_amount, 2);
                    $apply = bccomp($remaining, $unsettled, 2) >= 0 ? $unsettled : $remaining;
                    $adv->update(['settled_amount' => bcadd((string) $adv->settled_amount, $apply, 2)]);
                    $remaining = bcsub($remaining, $apply, 2);
                }
            }

            return $payment->fresh();
        });
    }

    public function recordMaterialMovement(array $data, ?int $userId = null): MaterialMovement
    {
        return DB::transaction(function () use ($data, $userId) {
            $companyId = (int) $data['company_id'];
            $material = Material::withoutGlobalScopes()->lockForUpdate()->findOrFail($data['material_id']);
            $type = $data['movement_type'];
            $qty = (float) $data['quantity'];
            $unitCost = isset($data['unit_cost']) ? (float) $data['unit_cost'] : (float) ($material->average_cost ?: $material->last_purchase_price);
            $totalCost = number_format($qty * $unitCost, 2, '.', '');
            $projectId = $data['project_id'] ?? null;
            $date = $data['movement_date'] ?? now()->toDateString();

            $movement = MaterialMovement::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'material_id' => $material->id,
                'project_id' => $projectId,
                'to_project_id' => $data['to_project_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'movement_type' => $type,
                'quantity' => $qty,
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'total_cost' => $totalCost,
                'movement_date' => $date,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $lines = [];
            if ($type === 'purchase_to_stock') {
                // Weighted average cost update; NO project cost recorded yet (zero double-counting!)
                $oldQty = (float) $material->stock_quantity;
                $oldVal = $oldQty * (float) $material->average_cost;
                $newQty = $oldQty + $qty;
                $newAvg = $newQty > 0 ? ($oldVal + ($qty * $unitCost)) / $newQty : $unitCost;

                $material->update([
                    'stock_quantity' => $newQty,
                    'last_purchase_price' => number_format($unitCost, 2, '.', ''),
                    'average_cost' => number_format($newAvg, 2, '.', ''),
                ]);

                $lines = [
                    ['account_code' => '1200', 'debit' => $totalCost, 'credit' => 0, 'project_id' => null],
                    ['account_code' => '2010', 'debit' => 0, 'credit' => $totalCost, 'project_id' => null],
                ];
            } elseif ($type === 'issue_to_project') {
                if ((float) $material->stock_quantity < $qty) {
                    throw new RuntimeException("Insufficient stock for material {$material->name}.");
                }
                $material->decrement('stock_quantity', $qty);
                $lines = [
                    ['account_code' => '5010', 'debit' => $totalCost, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => '1200', 'debit' => 0, 'credit' => $totalCost, 'project_id' => $projectId],
                ];
            } elseif ($type === 'purchase_direct_site') {
                $material->update(['last_purchase_price' => number_format($unitCost, 2, '.', '')]);
                $lines = [
                    ['account_code' => '5010', 'debit' => $totalCost, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => '2010', 'debit' => 0, 'credit' => $totalCost, 'project_id' => $projectId],
                ];
            } elseif ($type === 'return') {
                $material->increment('stock_quantity', $qty);
                $lines = [
                    ['account_code' => '1200', 'debit' => $totalCost, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => '5010', 'debit' => 0, 'credit' => $totalCost, 'project_id' => $projectId],
                ];
            } elseif ($type === 'waste') {
                $material->decrement('stock_quantity', min($qty, (float) $material->stock_quantity));
                $lines = [
                    ['account_code' => '5010', 'debit' => $totalCost, 'credit' => 0, 'project_id' => $projectId],
                    ['account_code' => '1200', 'debit' => 0, 'credit' => $totalCost, 'project_id' => $projectId],
                ];
            } elseif ($type === 'transfer' && ! empty($data['to_project_id'])) {
                $lines = [
                    ['account_code' => '5010', 'debit' => $totalCost, 'credit' => 0, 'project_id' => (int) $data['to_project_id']],
                    ['account_code' => '5010', 'debit' => 0, 'credit' => $totalCost, 'project_id' => $projectId],
                ];
            }

            if (! empty($lines) && bccomp($totalCost, '0.00', 2) > 0) {
                $je = $this->accounting->postJournalEntry(
                    companyId: $companyId,
                    entryDate: $date,
                    description: "Material {$type}: {$material->name} ({$qty} {$material->unit})",
                    lines: $lines,
                    referenceType: 'material_movement',
                    referenceId: $movement->id,
                    projectId: $projectId,
                    idempotencyKey: 'mat_mov_' . $movement->id,
                    createdBy: $userId
                );
                $movement->update(['journal_entry_id' => $je->id]);
            }

            return $movement->fresh();
        });
    }

    public function recordWorkerTimesheet(array $data, ?int $userId = null): WorkerTimesheet
    {
        return DB::transaction(function () use ($data, $userId) {
            $companyId = (int) $data['company_id'];
            $worker = Worker::withoutGlobalScopes()->findOrFail($data['worker_id']);
            $status = $data['attendance_status'] ?? 'present';
            $rate = isset($data['rate_applied']) ? (float) $data['rate_applied'] : (float) $worker->default_rate;
            $units = isset($data['units_completed']) ? (float) $data['units_completed'] : ($status === 'half_day' ? 0.5 : ($status === 'absent' ? 0.0 : 1.0));
            $overtime = (float) ($data['overtime_hours'] ?? 0);
            $bonus = (float) ($data['bonus'] ?? 0);
            $deduction = (float) ($data['deduction'] ?? 0);

            $baseEarn = match ($worker->pay_type) {
                'hourly' => ((float) ($data['hours'] ?? 8)) * $rate,
                'meter', 'piece', 'lump_sum' => $units * $rate,
                default => $units * $rate,
            };
            $overtimePay = $worker->pay_type === 'daily' ? ($overtime * ($rate / 8.0)) : ($overtime * $rate);
            $totalEarned = max(0, round($baseEarn + $overtimePay + $bonus - $deduction, 2));
            $totalEarnedStr = number_format($totalEarned, 2, '.', '');

            $ts = WorkerTimesheet::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'worker_id' => $worker->id,
                'project_id' => $data['project_id'],
                'work_date' => $data['work_date'] ?? now()->toDateString(),
                'attendance_status' => $status,
                'hours' => $data['hours'] ?? ($status === 'half_day' ? 4 : ($status === 'absent' ? 0 : 8)),
                'overtime_hours' => $overtime,
                'units_completed' => $units,
                'rate_applied' => number_format($rate, 2, '.', ''),
                'bonus' => number_format($bonus, 2, '.', ''),
                'deduction' => number_format($deduction, 2, '.', ''),
                'total_earned' => $totalEarnedStr,
                'settlement_status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            if (bccomp($totalEarnedStr, '0.00', 2) > 0) {
                $je = $this->accounting->postJournalEntry(
                    companyId: $companyId,
                    entryDate: $ts->work_date,
                    description: "Labor timesheet: {$worker->name} ({$ts->work_date})",
                    lines: [
                        ['account_code' => '5020', 'debit' => $totalEarnedStr, 'credit' => 0, 'project_id' => $ts->project_id],
                        ['account_code' => '2030', 'debit' => 0, 'credit' => $totalEarnedStr, 'project_id' => $ts->project_id],
                    ],
                    referenceType: 'worker_timesheet',
                    referenceId: $ts->id,
                    projectId: $ts->project_id,
                    idempotencyKey: 'timesheet_' . $ts->id,
                    createdBy: $userId
                );
                $ts->update(['journal_entry_id' => $je->id]);
            }

            return $ts->fresh();
        });
    }

    public function recordWorkerAdvance(array $data, ?int $userId = null): WorkerAdvance
    {
        return DB::transaction(function () use ($data, $userId) {
            $companyId = (int) $data['company_id'];
            $idempotencyKey = $data['idempotency_key'] ?? null;

            if ($idempotencyKey) {
                $existing = WorkerAdvance::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $treasury = Treasury::withoutGlobalScopes()->lockForUpdate()->findOrFail($data['treasury_id']);
            $treasuryAccountCode = $treasury->account?->code ?? ($treasury->type === 'bank' ? '1020' : '1010');
            $amount = number_format((float) $data['amount'], 2, '.', '');
            $date = $data['advance_date'] ?? now()->toDateString();

            $treasury->current_balance = bcsub((string) $treasury->current_balance, $amount, 2);
            $treasury->save();

            $advance = WorkerAdvance::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'worker_id' => $data['worker_id'],
                'project_id' => $data['project_id'] ?? null,
                'treasury_id' => $treasury->id,
                'amount' => $amount,
                'settled_amount' => '0.00',
                'advance_date' => $date,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $userId,
            ]);

            // Advance is an Asset (1300), NOT a Labor Expense (5020)!
            $je = $this->accounting->postJournalEntry(
                companyId: $companyId,
                entryDate: $date,
                description: "Worker advance #{$advance->id}",
                lines: [
                    ['account_code' => '1300', 'debit' => $amount, 'credit' => 0, 'project_id' => $advance->project_id],
                    ['account_code' => $treasuryAccountCode, 'debit' => 0, 'credit' => $amount, 'project_id' => $advance->project_id],
                ],
                referenceType: 'worker_advance',
                referenceId: $advance->id,
                projectId: $advance->project_id,
                idempotencyKey: 'worker_adv_' . $advance->id,
                createdBy: $userId
            );

            $advance->update(['journal_entry_id' => $je->id]);

            return $advance->fresh();
        });
    }

    public function approveSubcontractorClaim(SubcontractorClaim $claim, ?int $userId = null): SubcontractorClaim
    {
        if ($claim->status !== 'draft') {
            return $claim;
        }

        return DB::transaction(function () use ($claim, $userId) {
            $net = number_format((float) $claim->net_amount, 2, '.', '');
            $je = $this->accounting->postJournalEntry(
                companyId: (int) $claim->company_id,
                entryDate: $claim->claim_date,
                description: "Subcontractor claim {$claim->claim_number}: {$claim->title}",
                lines: [
                    ['account_code' => '5030', 'debit' => $net, 'credit' => 0, 'project_id' => $claim->project_id],
                    ['account_code' => '2020', 'debit' => 0, 'credit' => $net, 'project_id' => $claim->project_id],
                ],
                referenceType: 'subcontractor_claim',
                referenceId: $claim->id,
                projectId: $claim->project_id,
                idempotencyKey: 'sub_claim_' . $claim->id,
                createdBy: $userId
            );

            $claim->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'journal_entry_id' => $je->id,
            ]);

            return $claim->fresh();
        });
    }

    public function approveExpense(Expense $expense, ?int $userId = null): Expense
    {
        if ($expense->status === 'approved') {
            return $expense;
        }

        return DB::transaction(function () use ($expense, $userId) {
            $treasury = Treasury::withoutGlobalScopes()->lockForUpdate()->findOrFail($expense->treasury_id);
            $treasuryAccountCode = $treasury->account?->code ?? ($treasury->type === 'bank' ? '1020' : '1010');
            $amount = number_format((float) $expense->amount, 2, '.', '');
            $expenseAccount = $expense->project_id ? '5040' : '5100';

            $treasury->current_balance = bcsub((string) $treasury->current_balance, $amount, 2);
            $treasury->save();

            $je = $this->accounting->postJournalEntry(
                companyId: (int) $expense->company_id,
                entryDate: $expense->expense_date,
                description: "Expense ({$expense->category}): " . ($expense->notes ?? ''),
                lines: [
                    ['account_code' => $expenseAccount, 'debit' => $amount, 'credit' => 0, 'project_id' => $expense->project_id],
                    ['account_code' => $treasuryAccountCode, 'debit' => 0, 'credit' => $amount, 'project_id' => $expense->project_id],
                ],
                referenceType: 'expense',
                referenceId: $expense->id,
                projectId: $expense->project_id,
                idempotencyKey: 'expense_' . $expense->id,
                createdBy: $userId
            );

            $expense->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'approved_at' => now(),
                'journal_entry_id' => $je->id,
            ]);

            return $expense->fresh();
        });
    }

    public function approvePayrollRun(PayrollRun $run, ?int $userId = null): PayrollRun
    {
        if ($run->status !== 'draft') {
            return $run;
        }

        return DB::transaction(function () use ($run, $userId) {
            $net = number_format((float) $run->total_net, 2, '.', '');
            $je = $this->accounting->postJournalEntry(
                companyId: (int) $run->company_id,
                entryDate: now()->toDateString(),
                description: "Payroll Run {$run->period_month}",
                lines: [
                    ['account_code' => '5110', 'debit' => $net, 'credit' => 0, 'project_id' => null],
                    ['account_code' => '2040', 'debit' => 0, 'credit' => $net, 'project_id' => null],
                ],
                referenceType: 'payroll_run',
                referenceId: $run->id,
                projectId: null,
                idempotencyKey: 'payroll_' . $run->id,
                createdBy: $userId
            );

            $run->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'journal_entry_id' => $je->id,
            ]);

            return $run->fresh();
        });
    }
}
