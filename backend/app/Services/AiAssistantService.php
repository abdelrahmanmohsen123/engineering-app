<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MaterialMovement;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkerTimesheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AiAssistantService
{
    public function __construct(
        private readonly ProjectFinancialService $projectFinancials,
        private readonly AccountingService $accounting
    ) {}

    public function chat(User $user, string $message, ?int $conversationId = null): array
    {
        $companyId = (int) $user->company_id;

        $conversation = $conversationId
            ? AiConversation::where('company_id', $companyId)->where('user_id', $user->id)->findOrFail($conversationId)
            : AiConversation::create([
                'company_id' => $companyId,
                'user_id' => $user->id,
                'title' => mb_substr($message, 0, 80),
            ]);

        AiMessage::create([
            'company_id' => $companyId,
            'ai_conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $message,
        ]);

        // Enforce Read-Only guard
        if ($this->isMutationRequest($message)) {
            $reply = 'المساعد الذكي يعمل في وضع القراءة فقط (Read-Only) ولا يسمح له بتنفيذ مدفوعات أو حذف أو تعديل أي بيانات مالية. يرجى تنفيذ العملية من الشاشة المختصة حسب صلاحياتك.';
            $meta = ['mode' => $this->activeMode(), 'tool_used' => 'read_only_guard', 'read_only' => true];
            return $this->storeAndReturn($conversation, $reply, $meta);
        }

        // Structural safety disclaimer check
        if ($this->isStructuralSafetyQuery($message)) {
            $reply = "ملاحظة هندسية هامة: لا يمكن للمساعد الذكي إصدار أي اعتماد تصميم إنشائي أو تقييم لسلامة المباني تلقائيًا. يجب مراجعة مهندس إنشائي معتمد وإجراء الفحوصات والحسابات الهندسية اللازمة وفق الكود المصري والمواصفات الفنية قبل التنفيذ.\n\nبشكل عام، يُنصح بتوثيق المخططات الإنشائية في تبويب المستندات داخل المشروع واعتمادها من الاستشاري المختص.";
            $meta = ['mode' => $this->activeMode(), 'tool_used' => 'engineering_safety_guard', 'disclaimer' => true];
            return $this->storeAndReturn($conversation, $reply, $meta);
        }

        // Route to safe, tenant-isolated, permission-checked read-only backend tools
        $toolResult = $this->executeReadOnlyTool($user, $message);

        if ($toolResult['forbidden'] ?? false) {
            $reply = 'عذرًا، لا تملك الصلاحية المطلوبة للاطلاع على هذه البيانات المالية (يتطلب صلاحية عرض الأرباح أو التقارير المالية).';
            $meta = ['mode' => $this->activeMode(), 'tool_used' => $toolResult['tool'], 'forbidden' => true];
            return $this->storeAndReturn($conversation, $reply, $meta);
        }

        $provider = $this->activeMode();
        $reply = $toolResult['formatted_reply'];

        // Optional live OpenAI formatting if explicitly configured with an API key
        if ($provider === 'openai' && env('OPENAI_API_KEY')) {
            $llmReply = $this->callOpenAiWithToolContext($message, $toolResult);
            if ($llmReply) {
                $reply = $llmReply;
            }
        }

        $meta = [
            'mode' => $provider,
            'is_demo_mode' => $provider === 'demo',
            'mode_notice' => $provider === 'demo'
                ? 'وضع العرض التجريبي (Demo Mode): تم استخراج الأرقام مباشرة من قاعدة بيانات الشركة عبر أدوات القراءة الآمنة دون استدعاء نموذج ذكاء اصطناعي خارجي.'
                : 'Live AI Provider (' . $provider . ')',
            'tool_used' => $toolResult['tool'],
            'period' => $toolResult['period'] ?? 'حتى تاريخ ' . now()->toDateString(),
            'source' => $toolResult['source'] ?? 'BuildFlow ERP Database',
            'links' => $toolResult['links'] ?? [],
            'data' => $toolResult['data'] ?? [],
        ];

        return $this->storeAndReturn($conversation, $reply, $meta);
    }

    private function activeMode(): string
    {
        $configured = env('AI_PROVIDER', 'demo');
        if ($configured === 'openai' && ! empty(env('OPENAI_API_KEY'))) {
            return 'openai';
        }
        return 'demo';
    }

    private function isMutationRequest(string $msg): bool
    {
        return (bool) preg_match('/(احذف|امسح|حول فلوس|ادفع فاتورة|سجل دفعة|عدل القيد|delete|drop|update|pay invoice|transfer money)/iu', $msg);
    }

    private function isStructuralSafetyQuery(string $msg): bool
    {
        return (bool) preg_match('/(تصميم\s+إنشائي|التصميم\s+الإنشائي|سلامة\s+المباني|اعتماد\s+إنشائي|عمود\s+خرساني|أعمدة\s+خرسانية|تسليح|structural\s+design|building\s+safety|load\s+bearing)/iu', $msg);
    }

    private function executeReadOnlyTool(User $user, string $message): array
    {
        $companyId = (int) $user->company_id;
        $m = mb_strtolower($message);

        // 1. Project profitability / Villa profit / liquidity
        if (preg_match('/(ربح|هيكسب|سيولة|فيلا|التجمع|profit|margin|cash flow|villa)/iu', $m)) {
            if (! $user->hasPermission('profit.view') && ! $user->hasPermission('reports.view')) {
                return ['tool' => 'project_profitability', 'forbidden' => true];
            }

            $project = Project::where('company_id', $companyId)
                ->where(function ($q) use ($m) {
                    if (str_contains($m, 'فيلا') || str_contains($m, 'التجمع') || str_contains($m, 'villa')) {
                        $q->where('code', 'PRJ-2027-001')->orWhere('name', 'like', '%التجمع%');
                    }
                })
                ->first() ?? Project::where('company_id', $companyId)->first();

            if (! $project) {
                return ['tool' => 'project_profitability', 'formatted_reply' => 'لا توجد مشروعات مسجلة حاليًا في الشركة.'];
            }

            $fin = $this->projectFinancials->summary($project);
            $fmt = fn ($v) => number_format((float) $v, 0) . ' ج.م';

            if (preg_match('/(سيولة|تدفق|cash|liquidity)/iu', $m)) {
                $reply = sprintf(
                    'التدفق النقدي لمشروع "%s" (%s): إجمالي تحصيلات العميل %s، وإجمالي المدفوع من تكاليف المشروع %s، وبالتالي صافي التدفق النقدي الحالي %s (%s).',
                    $project->name,
                    $project->code,
                    $fmt($fin['cash_inflows']),
                    $fmt($fin['cash_outflows']),
                    $fmt($fin['net_cash_flow']),
                    $fin['net_cash_flow'] >= 0 ? 'سيولة موجبة' : 'عجز نقدي'
                );
            } else {
                $reply = sprintf(
                    'ملخص ربحية مشروع "%s" (%s): قيمة التعاقد المعدلة %s، التكلفة الفعلية حتى الآن %s، التكلفة النهائية المتوقعة %s، صافي الربح النهائي المتوقع %s بهامش ربح %s%%. كما يبلغ المتبقي المستحق من الفواتير %s والجزء غير المفوتر %s.',
                    $project->name,
                    $project->code,
                    $fmt($fin['adjusted_contract_value']),
                    $fmt($fin['actual_recognized_costs']),
                    $fmt($fin['forecast_final_cost']),
                    $fmt($fin['expected_project_profit']),
                    $fin['expected_profit_margin_pct'],
                    $fmt($fin['customer_receivable']),
                    $fmt($fin['unbilled_contract_value'])
                );
            }

            return [
                'tool' => 'project_profitability',
                'source' => "مشروع {$project->name} ({$project->code})",
                'links' => [["label" => $project->name, "path" => "/projects/{$project->id}"]],
                'data' => $fin,
                'formatted_reply' => $reply,
            ];
        }

        // 2. Overdue / Customer Receivables
        if (preg_match('/(العملاء|مستحقات|عليه كام|مديونية|receivable|customers|owed)/iu', $m)) {
            $rows = DB::table('invoices as i')
                ->join('customers as c', 'c.id', '=', 'i.customer_id')
                ->where('i.company_id', $companyId)
                ->whereIn('i.invoice_type', ['sales', 'progress_billing'])
                ->whereIn('i.status', ['posted', 'partially_paid', 'overdue'])
                ->select('c.id', 'c.name', DB::raw('SUM(i.total - i.paid_amount) as due_amount'))
                ->groupBy('c.id', 'c.name')
                ->having('due_amount', '>', 0)
                ->orderByDesc('due_amount')
                ->limit(10)
                ->get();

            if ($rows->isEmpty()) {
                return ['tool' => 'customer_receivables', 'formatted_reply' => 'لا توجد مستحقات متأخرة على العملاء حاليًا.'];
            }

            $totalDue = $rows->sum('due_amount');
            $topLines = $rows->take(5)->map(fn ($r) => "• {$r->name}: " . number_format((float) $r->due_amount, 0) . ' ج.م')->implode("\n");

            return [
                'tool' => 'customer_receivables',
                'source' => 'دفتر العملاء والفواتير المعتمدة',
                'links' => $rows->take(5)->map(fn ($r) => ['label' => $r->name, 'path' => "/customers/{$r->id}"])->all(),
                'data' => ['total_receivables' => (float) $totalDue, 'top_customers' => $rows],
                'formatted_reply' => "إجمالي مستحقات العملاء الحالية من الفواتير المعتمدة: " . number_format((float) $totalDue, 0) . " ج.م.\nأبرز العملاء:\n{$topLines}",
            ];
        }

        // 3. Materials spending (e.g. plumbing / السباكة / خامات)
        if (preg_match('/(خامات|السباكة|كهرباء|مواد|materials|plumbing)/iu', $m)) {
            $query = MaterialMovement::where('company_id', $companyId)
                ->whereIn('movement_type', ['issue_to_project', 'purchase_direct_site'])
                ->with('material');

            $filterLabel = 'جميع الخامات';
            if (preg_match('/(سباكة|السباكة|plumbing)/iu', $m)) {
                $filterLabel = 'خامات السباكة';
                $query->whereHas('material', fn ($q) => $q->where('category', 'like', '%سباكة%')->orWhere('category', 'like', '%plumbing%')->orWhere('name', 'like', '%سباكة%'));
            } elseif (preg_match('/(كهرباء|الكهرباء|electrical)/iu', $m)) {
                $filterLabel = 'خامات الكهرباء';
                $query->whereHas('material', fn ($q) => $q->where('category', 'like', '%كهرباء%')->orWhere('category', 'like', '%electrical%'));
            }

            $total = (float) $query->sum('total_cost');
            $count = $query->count();

            return [
                'tool' => 'materials_spending',
                'source' => "حركات صرف وشراء الخامات ({$filterLabel})",
                'links' => [['label' => 'الخامات والمشتريات', 'path' => '/materials']],
                'data' => ['category' => $filterLabel, 'total_cost' => $total, 'movements_count' => $count],
                'formatted_reply' => "إجمالي المنصرف الفعلي على {$filterLabel} عبر {$count} حركة توريد/صرف هو " . number_format($total, 0) . ' ج.م.',
            ];
        }

        // 4. Worker payables
        if (preg_match('/(العمال|يوميات|workers|labor|wages)/iu', $m)) {
            $unpaid = (float) WorkerTimesheet::where('company_id', $companyId)
                ->where('settlement_status', 'unpaid')
                ->sum('total_earned');
            $totalEarned = (float) WorkerTimesheet::where('company_id', $companyId)->sum('total_earned');

            return [
                'tool' => 'worker_payables',
                'source' => 'سجلات يوميات وحضور العمال',
                'links' => [['label' => 'العمال واليوميات', 'path' => '/workers']],
                'data' => ['unpaid_wages' => $unpaid, 'total_wages_accrued' => $totalEarned],
                'formatted_reply' => 'مستحقات العمال غير المسددة حاليًا تبلغ ' . number_format($unpaid, 0) . ' ج.م (من إجمالي يوميات مستحقة ' . number_format($totalEarned, 0) . ' ج.م).',
            ];
        }

        // 5. Budget overrun
        if (preg_match('/(تجاوز|الميزانية|budget|overrun)/iu', $m)) {
            if (! $user->hasPermission('profit.view') && ! $user->hasPermission('reports.view')) {
                return ['tool' => 'budget_overrun', 'forbidden' => true];
            }
            $projects = Project::where('company_id', $companyId)->get();
            $over = [];
            foreach ($projects as $p) {
                $fin = $this->projectFinancials->summary($p);
                if ($fin['is_over_budget']) {
                    $over[] = [
                        'id' => $p->id,
                        'name' => $p->name,
                        'code' => $p->code,
                        'budget' => $fin['budget'],
                        'forecast_final_cost' => $fin['forecast_final_cost'],
                        'overrun' => round($fin['forecast_final_cost'] - $fin['budget'], 2),
                    ];
                }
            }
            usort($over, fn ($a, $b) => $b['overrun'] <=> $a['overrun']);

            if (empty($over)) {
                return ['tool' => 'budget_overrun', 'formatted_reply' => 'جميع المشروعات الحالية ضمن الميزانية المخططة ولا توجد تجاوزات.'];
            }

            $top = $over[0];
            return [
                'tool' => 'budget_overrun',
                'source' => 'تحليل الميزانية مقابل التكلفة المتوقعة',
                'links' => [['label' => $top['name'], 'path' => "/projects/{$top['id']}"]],
                'data' => ['over_budget_projects' => $over],
                'formatted_reply' => sprintf(
                    'أكثر مشروع تجاوز الميزانية هو "%s" (%s): الميزانية %s ج.م والتكلفة المتوقعة %s ج.م بتجاوز قدره %s ج.م. إجمالي المشروعات المتجاوزة للميزانية: %d.',
                    $top['name'], $top['code'], number_format($top['budget'], 0), number_format($top['forecast_final_cost'], 0), number_format($top['overrun'], 0), count($over)
                ),
            ];
        }

        // 6. Monthly financial summary / default company overview
        if (! $user->hasPermission('reports.view') && ! $user->hasPermission('accounting.view')) {
            return [
                'tool' => 'general_guidance',
                'source' => 'BuildFlow AI Knowledge',
                'formatted_reply' => 'يمكنك سؤالي عن الخامات أو يوميات العمال أو متابعة المشروعات المسندة إليك، أو الاستفسار عن مفاهيم إدارة المشروعات الهندسية والـ BOQ.',
            ];
        }

        $income = $this->accounting->incomeStatement($companyId);
        $activeProjects = Project::where('company_id', $companyId)->where('status', 'in_progress')->count();
        $totalCustomers = Customer::where('company_id', $companyId)->count();

        return [
            'tool' => 'company_financial_summary',
            'source' => 'قائمة الدخل وموقف المشروعات الحالي',
            'links' => [['label' => 'التقارير المالية', 'path' => '/reports']],
            'data' => [
                'active_projects' => $activeProjects,
                'total_customers' => $totalCustomers,
                'income_statement' => $income,
            ],
            'formatted_reply' => sprintf(
                'الملخص المالي للشركة: عدد العملاء %d، المشروعات الجارية %d، إجمالي الإيرادات المعترف بها %s ج.م، إجمالي التكاليف والمصروفات %s ج.م، صافي الدخل المحاسبي %s ج.م.',
                $totalCustomers,
                $activeProjects,
                number_format($income['total_revenue'], 0),
                number_format($income['total_expense'], 0),
                number_format($income['net_income'], 0)
            ),
        ];
    }

    private function callOpenAiWithToolContext(string $question, array $toolResult): ?string
    {
        try {
            $resp = Http::withToken(env('OPENAI_API_KEY'))
                ->timeout(15)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'temperature' => 0.2,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are BuildFlow AI, a read-only engineering ERP financial assistant. Answer strictly using the provided verified JSON tool output. Never invent numbers. Respond in the same language as the user (Arabic or English).',
                        ],
                        [
                            'role' => 'user',
                            'content' => "Question: {$question}\nVerified Tool Output: " . json_encode($toolResult['data'] ?? [], JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ]);

            return $resp->successful() ? $resp->json('choices.0.message.content') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function storeAndReturn(AiConversation $conversation, string $reply, array $meta): array
    {
        $msg = AiMessage::create([
            'company_id' => $conversation->company_id,
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $reply,
            'metadata' => $meta,
        ]);

        return [
            'conversation_id' => $conversation->id,
            'message_id' => $msg->id,
            'reply' => $reply,
            'metadata' => $meta,
        ];
    }
}
