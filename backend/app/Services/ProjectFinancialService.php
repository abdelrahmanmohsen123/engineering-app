<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

class ProjectFinancialService
{
    public function summary(Project $project): array
    {
        $companyId = (int) $project->company_id;
        $projectId = (int) $project->id;

        $originalContract = number_format((float) $project->original_contract_value, 2, '.', '');
        $approvedChangeOrders = number_format((float) $project->approved_change_orders_value, 2, '.', '');
        $adjustedContract = bcadd($originalContract, $approvedChangeOrders, 2);

        // Net posted sales/progress invoices minus credit notes
        $salesInvoicesTotal = (string) DB::table('invoices')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->whereIn('invoice_type', ['sales', 'progress_billing'])
            ->whereIn('status', ['posted', 'partially_paid', 'paid', 'overdue'])
            ->sum('total');

        $creditNotesTotal = (string) DB::table('invoices')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->where('invoice_type', 'credit_note')
            ->whereIn('status', ['posted', 'paid'])
            ->sum('total');

        $netPostedInvoices = bcsub(
            number_format((float) $salesInvoicesTotal, 2, '.', ''),
            number_format((float) $creditNotesTotal, 2, '.', ''),
            2
        );

        // Customer cash inflows (receipts - refunds)
        $receipts = (string) DB::table('payments')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->where('payment_type', 'receipt')
            ->sum('amount');

        $refunds = (string) DB::table('payments')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->where('payment_type', 'refund')
            ->sum('amount');

        $customerPayments = bcsub(
            number_format((float) $receipts, 2, '.', ''),
            number_format((float) $refunds, 2, '.', ''),
            2
        );

        $customerReceivable = bcsub($netPostedInvoices, $customerPayments, 2);
        $unbilledContractValue = bcsub($adjustedContract, $netPostedInvoices, 2);

        // Cost breakdown directly from posted double-entry journal lines for this project cost center
        $costByCode = DB::table('journal_entry_lines as l')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.company_id', $companyId)
            ->where('l.project_id', $projectId)
            ->whereIn('a.code', ['4010', '5010', '5020', '5030', '5040'])
            ->select('a.code', DB::raw('COALESCE(SUM(l.debit), 0) as d'), DB::raw('COALESCE(SUM(l.credit), 0) as c'))
            ->groupBy('a.code')
            ->get()
            ->keyBy('code');

        $netDebit = function (string $code) use ($costByCode): string {
            $row = $costByCode->get($code);
            if (! $row) {
                return '0.00';
            }
            return bcsub(number_format((float) $row->d, 2, '.', ''), number_format((float) $row->c, 2, '.', ''), 2);
        };

        $netCredit = function (string $code) use ($costByCode): string {
            $row = $costByCode->get($code);
            if (! $row) {
                return '0.00';
            }
            return bcsub(number_format((float) $row->c, 2, '.', ''), number_format((float) $row->d, 2, '.', ''), 2);
        };

        $recognizedRevenue = $netCredit('4010');
        $materialsCost = $netDebit('5010');
        $laborCost = $netDebit('5020');
        $subcontractorCost = $netDebit('5030');
        $otherDirectExpenses = $netDebit('5040');

        $actualRecognizedCosts = bcadd(
            bcadd($materialsCost, $laborCost, 2),
            bcadd($subcontractorCost, $otherDirectExpenses, 2),
            2
        );

        // Project cash outflows (vouchers + worker settlements + worker advances + approved project expenses)
        $paymentOutflows = (string) DB::table('payments')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->whereIn('payment_type', ['voucher', 'worker_settlement'])
            ->sum('amount');

        $advanceOutflows = (string) DB::table('worker_advances')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->sum('amount');

        $expenseOutflows = (string) DB::table('expenses')
            ->where('company_id', $companyId)
            ->where('project_id', $projectId)
            ->where('status', 'approved')
            ->sum('amount');

        $paidProjectCosts = bcadd(
            bcadd(number_format((float) $paymentOutflows, 2, '.', ''), number_format((float) $advanceOutflows, 2, '.', ''), 2),
            number_format((float) $expenseOutflows, 2, '.', ''),
            2
        );

        $unpaidProjectLiabilities = bcsub($actualRecognizedCosts, $paidProjectCosts, 2);
        if (bccomp($unpaidProjectLiabilities, '0.00', 2) < 0) {
            $unpaidProjectLiabilities = '0.00';
        }

        $estimatedCostToComplete = number_format((float) $project->estimated_cost_to_complete, 2, '.', '');
        $forecastFinalCost = bcadd($actualRecognizedCosts, $estimatedCostToComplete, 2);
        $expectedProjectProfit = bcsub($adjustedContract, $forecastFinalCost, 2);

        $expectedProfitMarginPct = bccomp($adjustedContract, '0.00', 2) > 0
            ? round(((float) $expectedProjectProfit / (float) $adjustedContract) * 100, 2)
            : 0.0;

        $actualRecognizedProfit = bcsub($recognizedRevenue, $actualRecognizedCosts, 2);
        $netCashFlow = bcsub($customerPayments, $paidProjectCosts, 2);

        $budget = number_format((float) $project->budget, 2, '.', '');
        $budgetVariance = bcsub($budget, $forecastFinalCost, 2);
        $isOverBudget = bccomp($budget, '0.00', 2) > 0 && bccomp($forecastFinalCost, $budget, 2) > 0;

        return [
            'project_id' => $projectId,
            'project_code' => $project->code,
            'project_name' => $project->name,
            'completion_percentage' => (float) $project->completion_percentage,
            'original_contract_value' => (float) $originalContract,
            'approved_change_orders_value' => (float) $approvedChangeOrders,
            'adjusted_contract_value' => (float) $adjustedContract,
            'net_posted_invoices' => (float) $netPostedInvoices,
            'customer_payments' => (float) $customerPayments,
            'customer_receivable' => (float) $customerReceivable,
            'unbilled_contract_value' => (float) $unbilledContractValue,
            'cost_breakdown' => [
                'materials' => (float) $materialsCost,
                'labor' => (float) $laborCost,
                'subcontractors' => (float) $subcontractorCost,
                'other_direct' => (float) $otherDirectExpenses,
            ],
            'actual_recognized_costs' => (float) $actualRecognizedCosts,
            'paid_project_costs' => (float) $paidProjectCosts,
            'unpaid_project_liabilities' => (float) $unpaidProjectLiabilities,
            'recognized_revenue' => (float) $recognizedRevenue,
            'actual_recognized_profit' => (float) $actualRecognizedProfit,
            'estimated_cost_to_complete' => (float) $estimatedCostToComplete,
            'forecast_final_cost' => (float) $forecastFinalCost,
            'expected_project_profit' => (float) $expectedProjectProfit,
            'expected_profit_margin_pct' => $expectedProfitMarginPct,
            'cash_inflows' => (float) $customerPayments,
            'cash_outflows' => (float) $paidProjectCosts,
            'net_cash_flow' => (float) $netCashFlow,
            'budget' => (float) $budget,
            'budget_variance' => (float) $budgetVariance,
            'is_over_budget' => $isOverBudget,
        ];
    }
}
