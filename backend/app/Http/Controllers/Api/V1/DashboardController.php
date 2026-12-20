<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\SubcontractorClaim;
use App\Models\Treasury;
use App\Models\WorkerTimesheet;
use App\Services\ProjectFinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(Request $request, ProjectFinancialService $projectFinancials): JsonResponse
    {
        $companyId = (int) $request->user()->company_id;
        $branchId = $request->integer('branch_id') ?: null;
        $projectId = $request->integer('project_id') ?: null;
        $engineerId = $request->integer('engineer_id') ?: null;

        $projectQuery = Project::where('company_id', $companyId);
        if ($branchId) {
            $projectQuery->where('branch_id', $branchId);
        }
        if ($projectId) {
            $projectQuery->where('id', $projectId);
        }
        if ($engineerId) {
            $projectQuery->where('site_engineer_id', $engineerId);
        }

        $projects = $projectQuery->with('customer:id,name')->get();

        $totalContractsValue = 0.0;
        $totalActualProfit = 0.0;
        $totalExpectedProfit = 0.0;
        $overBudgetAlerts = [];
        $projectComparison = [];

        foreach ($projects as $project) {
            $fin = $projectFinancials->summary($project);
            $totalContractsValue += $fin['adjusted_contract_value'];
            $totalActualProfit += $fin['actual_recognized_profit'];
            $totalExpectedProfit += $fin['expected_project_profit'];

            if ($fin['is_over_budget']) {
                $overBudgetAlerts[] = [
                    'project_id' => $project->id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'budget' => $fin['budget'],
                    'forecast_final_cost' => $fin['forecast_final_cost'],
                    'overrun' => round($fin['forecast_final_cost'] - $fin['budget'], 2),
                ];
            }

            $projectComparison[] = [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'status' => $project->status,
                'completion_percentage' => $fin['completion_percentage'],
                'contract_value' => $fin['adjusted_contract_value'],
                'actual_cost' => $fin['actual_recognized_costs'],
                'forecast_cost' => $fin['forecast_final_cost'],
                'expected_profit' => $fin['expected_project_profit'],
                'margin_pct' => $fin['expected_profit_margin_pct'],
            ];
        }

        $monthStart = $request->input('from', now()->startOfMonth()->toDateString());
        $monthEnd = $request->input('to', now()->endOfMonth()->toDateString());

        $monthlyRevenue = (float) Invoice::where('company_id', $companyId)
            ->whereIn('invoice_type', ['sales', 'progress_billing'])
            ->whereIn('status', ['posted', 'partially_paid', 'paid', 'overdue'])
            ->whereBetween('issue_date', [$monthStart, $monthEnd])
            ->sum('total');

        $monthlyExpenses = (float) Expense::where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereBetween('expense_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $customerReceivables = (float) Invoice::where('company_id', $companyId)
            ->whereIn('invoice_type', ['sales', 'progress_billing'])
            ->whereIn('status', ['posted', 'partially_paid', 'overdue'])
            ->sum(DB::raw('total - paid_amount'));

        $supplierPayables = (float) Invoice::where('company_id', $companyId)
            ->where('invoice_type', 'purchase')
            ->whereIn('status', ['posted', 'partially_paid', 'overdue'])
            ->sum(DB::raw('total - paid_amount'));

        $subcontractorPayables = (float) SubcontractorClaim::where('company_id', $companyId)
            ->whereIn('status', ['approved', 'partially_paid'])
            ->sum(DB::raw('net_amount - paid_amount'));

        $workerPayables = (float) WorkerTimesheet::where('company_id', $companyId)
            ->where('settlement_status', 'unpaid')
            ->sum('total_earned');

        $treasuries = Treasury::where('company_id', $companyId)->get(['id', 'name', 'type', 'current_balance']);

        $upcomingInvoices = Invoice::where('company_id', $companyId)
            ->whereIn('invoice_type', ['sales', 'progress_billing'])
            ->whereIn('status', ['posted', 'partially_paid', 'overdue'])
            ->with('customer:id,name', 'project:id,name,code')
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $recentPayments = Payment::where('company_id', $companyId)
            ->with('project:id,name,code', 'customer:id,name', 'supplier:id,name', 'treasury:id,name')
            ->latest('payment_date')
            ->limit(8)
            ->get();

        return response()->json([
            'kpis' => [
                'total_customers' => Customer::where('company_id', $companyId)->count(),
                'active_projects' => $projects->where('status', 'in_progress')->count(),
                'completed_projects' => $projects->whereIn('status', ['completed', 'handed_over'])->count(),
                'delayed_projects' => $projects->filter(fn ($p) => $p->status === 'in_progress' && $p->expected_end_date && $p->expected_end_date < now()->toDateString())->count(),
                'current_contracts_value' => round($totalContractsValue, 2),
                'monthly_revenue' => round($monthlyRevenue, 2),
                'monthly_expenses' => round($monthlyExpenses, 2),
                'actual_profit' => round($totalActualProfit, 2),
                'expected_profit' => round($totalExpectedProfit, 2),
                'customer_receivables' => round($customerReceivables, 2),
                'supplier_payables' => round($supplierPayables + $subcontractorPayables, 2),
                'worker_payables' => round($workerPayables, 2),
                'total_treasury_balance' => round((float) $treasuries->sum('current_balance'), 2),
            ],
            'treasuries' => $treasuries,
            'over_budget_alerts' => $overBudgetAlerts,
            'project_comparison' => array_slice($projectComparison, 0, 10),
            'upcoming_invoices' => $upcomingInvoices,
            'recent_payments' => $recentPayments,
        ]);
    }
}
