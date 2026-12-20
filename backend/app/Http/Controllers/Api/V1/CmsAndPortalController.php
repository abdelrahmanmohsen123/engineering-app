<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\ClientInquiry;
use App\Models\CmsItem;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Project;
use App\Services\ErpTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CmsAndPortalController extends Controller
{
    // --- Admin CMS ---
    public function cmsIndex(Request $request): JsonResponse
    {
        $query = CmsItem::orderBy('sort_order');
        if ($request->filled('item_type')) {
            $query->where('item_type', $request->input('item_type'));
        }
        return response()->json(['data' => $query->get()]);
    }

    public function cmsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'in:service,team,testimonial,faq,blog'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort_order' => ['nullable', 'integer'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return response()->json(['data' => CmsItem::create($validated)], 201);
    }

    // --- Public Website (No Auth, Zero Financial Data!) ---
    public function publicSite(string $companySlug): JsonResponse
    {
        $company = Company::where('slug', $companySlug)->where('is_active', true)->firstOrFail();

        $cms = CmsItem::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('item_type');

        // Security: Only public-approved projects and strictly non-financial fields!
        $publicProjects = Project::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_public_portfolio', true)
            ->select([
                'id', 'code', 'name', 'type', 'location', 'area_sqm',
                'completion_percentage', 'description',
                'cover_image_url', 'before_image_url', 'after_image_url',
            ])
            ->get();

        return response()->json([
            'company' => $company->only([
                'name', 'name_en', 'slug', 'logo_url', 'primary_color', 'secondary_color',
                'accent_color', 'phone', 'whatsapp', 'email', 'address', 'cms_settings',
            ]),
            'services' => $cms->get('service', []),
            'team' => $cms->get('team', []),
            'testimonials' => $cms->get('testimonial', []),
            'faqs' => $cms->get('faq', []),
            'blog' => $cms->get('blog', []),
            'portfolio' => $publicProjects,
        ]);
    }

    public function publicSubmitLead(string $companySlug, Request $request): JsonResponse
    {
        $company = Company::where('slug', $companySlug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'request_type' => ['nullable', 'in:quotation,inspection,contact'],
            'project_type' => ['nullable', 'string', 'max:60'],
            'location' => ['nullable', 'string', 'max:255'],
            'estimated_area' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $lead = Lead::withoutGlobalScopes()->create([
            ...$validated,
            'company_id' => $company->id,
            'source' => 'website',
            'status' => 'new',
        ]);

        return response()->json(['message' => 'تم استلام طلبك بنجاح وسيتواصل معك فريقنا قريبًا.', 'lead_id' => $lead->id], 201);
    }

    // --- Customer Portal (Authenticated Client Only — Zero Internal Cost/Profit Leakage!) ---
    public function portalProjects(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->customer_id) {
            return response()->json(['data' => []]);
        }

        $projects = Project::where('customer_id', $user->customer_id)
            ->select([
                'id', 'code', 'name', 'type', 'status', 'location', 'area_sqm',
                'original_contract_value', 'approved_change_orders_value',
                'completion_percentage', 'start_date', 'expected_end_date',
                'cover_image_url', 'before_image_url', 'after_image_url',
            ])
            ->get();

        return response()->json(['data' => $projects]);
    }

    public function portalProjectShow(Request $request, int $projectId): JsonResponse
    {
        $user = $request->user();
        $project = Project::where('id', $projectId)
            ->where('customer_id', $user->customer_id)
            ->firstOrFail();

        $invoices = Invoice::where('project_id', $project->id)
            ->whereIn('invoice_type', ['sales', 'progress_billing', 'credit_note'])
            ->whereIn('status', ['posted', 'partially_paid', 'paid', 'overdue'])
            ->select(['id', 'invoice_number', 'invoice_type', 'issue_date', 'due_date', 'total', 'paid_amount', 'status'])
            ->get();

        $payments = Payment::where('project_id', $project->id)
            ->whereIn('payment_type', ['receipt', 'refund'])
            ->select(['id', 'payment_type', 'amount', 'payment_date', 'payment_method', 'reference_number'])
            ->get();

        $contractValue = (float) $project->original_contract_value + (float) $project->approved_change_orders_value;
        $totalInvoiced = (float) $invoices->where('invoice_type', '!=', 'credit_note')->sum('total')
            - (float) $invoices->where('invoice_type', 'credit_note')->sum('total');
        $totalPaid = (float) $payments->where('payment_type', 'receipt')->sum('amount')
            - (float) $payments->where('payment_type', 'refund')->sum('amount');

        // Strictly omit internal costs, worker wages, material costs, subcontractor costs, and profit margins!
        return response()->json([
            'project' => [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'type' => $project->type,
                'status' => $project->status,
                'location' => $project->location,
                'completion_percentage' => (float) $project->completion_percentage,
                'contract_value' => round($contractValue, 2),
                'total_invoiced' => round($totalInvoiced, 2),
                'total_paid' => round($totalPaid, 2),
                'remaining_due' => round($totalInvoiced - $totalPaid, 2),
                'remaining_contract' => round($contractValue - $totalPaid, 2),
                'cover_image_url' => $project->cover_image_url,
                'before_image_url' => $project->before_image_url,
                'after_image_url' => $project->after_image_url,
            ],
            'stages' => $project->stages()->select(['id', 'name', 'sort_order', 'completion_percentage', 'status', 'start_date', 'end_date'])->get(),
            'media' => $project->media()->where('is_visible_to_client', true)->select(['id', 'title', 'category', 'file_url', 'created_at'])->get(),
            'contracts' => $project->contracts()->select(['id', 'contract_number', 'title', 'contract_value', 'signed_date', 'status', 'file_url'])->get(),
            'change_orders' => $project->changeOrders()->select(['id', 'code', 'title', 'description', 'amount', 'status', 'client_approved_at'])->get(),
            'invoices' => $invoices,
            'payments' => $payments,
        ]);
    }

    public function portalApproveChangeOrder(Request $request, ChangeOrder $changeOrder, ErpTransactionService $erp): JsonResponse
    {
        $project = Project::where('id', $changeOrder->project_id)
            ->where('customer_id', $request->user()->customer_id)
            ->firstOrFail();

        $changeOrder->update(['client_approved_at' => now()]);
        $approved = $erp->approveChangeOrder($changeOrder, $request->user()->id);

        return response()->json(['data' => $approved]);
    }

    public function portalStoreInquiry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        $inquiry = ClientInquiry::create([
            ...$validated,
            'customer_id' => $request->user()->customer_id,
            'status' => 'open',
        ]);

        return response()->json(['data' => $inquiry], 201);
    }
}
