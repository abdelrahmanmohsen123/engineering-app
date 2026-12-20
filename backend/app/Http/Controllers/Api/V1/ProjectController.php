<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BoqItem;
use App\Models\ChangeOrder;
use App\Models\Contract;
use App\Models\DailySiteReport;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\ProjectStage;
use App\Services\ErpTransactionService;
use App\Services\ProjectFinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, ProjectFinancialService $financials): JsonResponse
    {
        $query = Project::with(['customer:id,name', 'branch:id,name', 'siteEngineer:id,name', 'projectManager:id,name'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }

        $projects = $query->get()->map(function (Project $p) use ($financials) {
            $arr = $p->toArray();
            $arr['financials'] = $financials->summary($p);
            return $arr;
        });

        return response()->json(['data' => $projects]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'branch_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'area_sqm' => ['nullable', 'numeric', 'min:0'],
            'original_contract_value' => ['required', 'numeric', 'min:0'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'estimated_cost_to_complete' => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'is_public_portfolio' => ['nullable', 'boolean'],
        ]);

        $seq = Project::count() + 1;
        $validated['code'] = sprintf('PRJ-%s-%03d', now()->year, $seq);
        $validated['budget'] = $validated['budget'] ?? ($validated['estimated_cost'] ?? 0);

        $project = Project::create($validated);

        // Auto-create contract record
        Contract::create([
            'project_id' => $project->id,
            'customer_id' => $project->customer_id,
            'contract_number' => 'CNT-' . $project->code,
            'title' => 'عقد تنفيذ ' . $project->name,
            'contract_value' => $project->original_contract_value,
            'signed_date' => $project->start_date ?? now()->toDateString(),
            'status' => 'active',
        ]);

        return response()->json(['data' => $project->load('customer', 'contracts')], 201);
    }

    public function show(Project $project, ProjectFinancialService $financials): JsonResponse
    {
        $project->load([
            'customer', 'branch', 'projectManager:id,name', 'siteEngineer:id,name',
            'contracts', 'changeOrders', 'stages.responsible:id,name',
            'boqItems.stage:id,name', 'dailyReports.engineer:id,name', 'media',
            'invoices', 'payments.treasury:id,name', 'expenses',
            'materialMovements.material:id,name,unit', 'workerTimesheets.worker:id,name,craft',
            'subcontractorClaims.supplier:id,name',
        ]);

        return response()->json([
            'data' => $project,
            'financials' => $financials->summary($project),
        ]);
    }

    public function financials(Project $project, ProjectFinancialService $financials): JsonResponse
    {
        return response()->json(['data' => $financials->summary($project)]);
    }

    public function storeStage(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'completion_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:pending,in_progress,completed,approved'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $stage = $project->stages()->create($validated);
        $project->recalculateCompletionFromStages();

        return response()->json(['data' => $stage, 'project_completion' => $project->fresh()->completion_percentage], 201);
    }

    public function updateStage(Request $request, Project $project, ProjectStage $stage): JsonResponse
    {
        $validated = $request->validate([
            'completion_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', 'in:pending,in_progress,completed,approved'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if (($validated['status'] ?? null) === 'approved') {
            $validated['approved_by'] = $request->user()->id;
            $validated['approved_at'] = now();
        }

        $stage->update($validated);
        $project->recalculateCompletionFromStages();

        return response()->json(['data' => $stage->fresh(), 'project_completion' => $project->fresh()->completion_percentage]);
    }

    public function storeBoqItem(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'stage_id' => ['nullable', 'integer'],
            'item_name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'estimated_unit_cost' => ['required', 'numeric', 'min:0'],
            'unit_sell_price' => ['required', 'numeric', 'min:0'],
        ]);

        $totalCost = round($validated['quantity'] * $validated['estimated_unit_cost'], 2);
        $totalSell = round($validated['quantity'] * $validated['unit_sell_price'], 2);
        $margin = $totalSell > 0 ? round((($totalSell - $totalCost) / $totalSell) * 100, 2) : 0;

        $item = BoqItem::create([
            ...$validated,
            'project_id' => $project->id,
            'version' => (int) ($project->boqItems()->max('version') ?: 1),
            'total_cost' => $totalCost,
            'total_sell' => $totalSell,
            'expected_margin_pct' => $margin,
        ]);

        return response()->json(['data' => $item], 201);
    }

    public function storeChangeOrder(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $co = ChangeOrder::create([
            ...$validated,
            'project_id' => $project->id,
            'code' => 'CO-' . ($project->changeOrders()->count() + 1),
            'status' => 'pending',
        ]);

        return response()->json(['data' => $co], 201);
    }

    public function approveChangeOrder(Request $request, Project $project, ChangeOrder $changeOrder, ErpTransactionService $erp): JsonResponse
    {
        $co = $erp->approveChangeOrder($changeOrder, $request->user()->id);

        return response()->json(['data' => $co]);
    }

    public function storeDailyReport(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'report_date' => ['required', 'date'],
            'work_summary' => ['required', 'string'],
            'workers_count' => ['nullable', 'integer', 'min:0'],
            'materials_used_summary' => ['nullable', 'string'],
            'issues' => ['nullable', 'string'],
            'photos' => ['nullable', 'array'],
        ]);

        $report = DailySiteReport::create([
            ...$validated,
            'project_id' => $project->id,
            'engineer_id' => $request->user()->id,
        ]);

        return response()->json(['data' => $report], 201);
    }

    public function storeMedia(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:progress,before,after,contract,drawing,document'],
            'file_url' => ['required', 'string'],
            'stage_id' => ['nullable', 'integer'],
            'is_visible_to_client' => ['nullable', 'boolean'],
            'is_public_portfolio' => ['nullable', 'boolean'],
        ]);

        $media = ProjectMedia::create([
            ...$validated,
            'project_id' => $project->id,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $media], 201);
    }
}
