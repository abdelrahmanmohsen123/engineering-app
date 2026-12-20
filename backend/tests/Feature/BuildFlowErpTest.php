<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\Material;
use App\Models\Project;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Worker;
use App\Services\AccountingService;
use App\Services\ErpTransactionService;
use App\Services\ProjectFinancialService;
use App\Support\TenantContext;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class BuildFlowErpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
        app(TenantContext::class)->reset();
    }

    public function test_villa_fifth_settlement_matches_exact_financial_reference(): void
    {
        $owner = User::where('email', 'owner@arkan.eg')->firstOrFail();
        Sanctum::actingAs($owner);

        $villa = Project::withoutGlobalScopes()->where('code', 'PRJ-2027-001')->firstOrFail();
        $res = $this->getJson("/api/v1/projects/{$villa->id}/financials");

        $res->assertOk();
        $data = $res->json('data');

        $this->assertEquals(850000.00, $data['adjusted_contract_value']);
        $this->assertEquals(650000.00, $data['net_posted_invoices']);
        $this->assertEquals(500000.00, $data['customer_payments']);
        $this->assertEquals(150000.00, $data['customer_receivable']);
        $this->assertEquals(200000.00, $data['unbilled_contract_value']);
        $this->assertEquals(300000.00, $data['cost_breakdown']['materials']);
        $this->assertEquals(100000.00, $data['cost_breakdown']['labor']);
        $this->assertEquals(50000.00, $data['cost_breakdown']['subcontractors']);
        $this->assertEquals(20000.00, $data['cost_breakdown']['other_direct']);
        $this->assertEquals(470000.00, $data['actual_recognized_costs']);
        $this->assertEquals(390000.00, $data['paid_project_costs']);
        $this->assertEquals(80000.00, $data['unpaid_project_liabilities']);
        $this->assertEquals(210000.00, $data['estimated_cost_to_complete']);
        $this->assertEquals(680000.00, $data['forecast_final_cost']);
        $this->assertEquals(170000.00, $data['expected_project_profit']);
        $this->assertEquals(20.00, $data['expected_profit_margin_pct']);
        $this->assertEquals(110000.00, $data['net_cash_flow']);
    }

    public function test_strict_multi_tenant_isolation(): void
    {
        $mimarOwner = User::where('email', 'owner@mimar.eg')->firstOrFail();
        $arkanVilla = Project::withoutGlobalScopes()->where('code', 'PRJ-2027-001')->firstOrFail();

        Sanctum::actingAs($mimarOwner);

        // Mimar user cannot see ARKAN's villa in project list or by direct ID
        $list = $this->getJson('/api/v1/projects')->assertOk()->json('data');
        $codes = array_column($list, 'code');
        $this->assertContains('MIM-2027-001', $codes);
        $this->assertNotContains('PRJ-2027-001', $codes);

        // Attempting to access ARKAN project directly returns 404 due to global tenant scope
        $this->getJson("/api/v1/projects/{$arkanVilla->id}")->assertNotFound();

        // Attempting to forge company_id in customer creation is ignored; created under Mimar's company_id
        $arkanCompany = Company::where('slug', 'arkan-engineering')->firstOrFail();
        $created = $this->postJson('/api/v1/customers', [
            'company_id' => $arkanCompany->id,
            'name' => 'Forged Attempt Customer',
            'phone' => '01011112222',
        ])->assertCreated()->json('data');

        $this->assertEquals($mimarOwner->company_id, $created['company_id']);
        $this->assertNotEquals($arkanCompany->id, $created['company_id']);
    }

    public function test_double_entry_trial_balance_and_immutability_and_idempotency(): void
    {
        $owner = User::where('email', 'owner@arkan.eg')->firstOrFail();
        Sanctum::actingAs($owner);

        // 1. Trial Balance & Balance Sheet must be perfectly balanced
        $tb = $this->getJson('/api/v1/reports/trial-balance')->assertOk()->json();
        $this->assertTrue($tb['is_balanced']);
        $this->assertEquals($tb['total_debit'], $tb['total_credit']);

        $bs = $this->getJson('/api/v1/reports/balance-sheet')->assertOk()->json();
        $this->assertTrue($bs['is_balanced']);

        // 2. Posted journal entry cannot be deleted directly
        $entry = JournalEntry::withoutGlobalScopes()->where('company_id', $owner->company_id)->firstOrFail();
        $this->expectException(RuntimeException::class);
        $entry->delete();
    }

    public function test_payment_idempotency_and_material_and_worker_advance_rules(): void
    {
        $owner = User::where('email', 'owner@arkan.eg')->firstOrFail();
        Sanctum::actingAs($owner);

        $villa = Project::withoutGlobalScopes()->where('code', 'PRJ-2027-001')->firstOrFail();
        $treasury = Treasury::withoutGlobalScopes()->where('company_id', $owner->company_id)->firstOrFail();
        $worker = Worker::withoutGlobalScopes()->where('company_id', $owner->company_id)->firstOrFail();
        $material = Material::withoutGlobalScopes()->where('company_id', $owner->company_id)->firstOrFail();

        // Duplicate idempotency_key returns same payment without double posting
        $payload = [
            'treasury_id' => $treasury->id,
            'project_id' => $villa->id,
            'customer_id' => $villa->customer_id,
            'payment_type' => 'receipt',
            'amount' => 10000,
            'idempotency_key' => 'idem_unique_pay_999',
        ];
        $p1 = $this->postJson('/api/v1/payments', $payload)->assertCreated()->json('data');
        $p2 = $this->postJson('/api/v1/payments', $payload)->assertCreated()->json('data');
        $this->assertEquals($p1['id'], $p2['id']);

        // Worker advance must NOT increase project labor cost (5020)
        $beforeLabor = app(ProjectFinancialService::class)->summary($villa)['cost_breakdown']['labor'];
        $this->postJson('/api/v1/worker-advances', [
            'worker_id' => $worker->id,
            'project_id' => $villa->id,
            'treasury_id' => $treasury->id,
            'amount' => 5000,
            'idempotency_key' => 'adv_test_001',
        ])->assertCreated();
        $afterLabor = app(ProjectFinancialService::class)->summary($villa)['cost_breakdown']['labor'];
        $this->assertEquals($beforeLabor, $afterLabor);

        // Material purchase_to_stock must NOT increase project materials cost until issued
        $beforeMat = app(ProjectFinancialService::class)->summary($villa)['cost_breakdown']['materials'];
        $this->postJson('/api/v1/material-movements', [
            'material_id' => $material->id,
            'movement_type' => 'purchase_to_stock',
            'quantity' => 10,
            'unit_cost' => 200,
        ])->assertCreated();
        $afterStockPurchase = app(ProjectFinancialService::class)->summary($villa)['cost_breakdown']['materials'];
        $this->assertEquals($beforeMat, $afterStockPurchase);

        $this->postJson('/api/v1/material-movements', [
            'material_id' => $material->id,
            'project_id' => $villa->id,
            'movement_type' => 'issue_to_project',
            'quantity' => 5,
            'unit_cost' => 200,
        ])->assertCreated();
        $afterIssue = app(ProjectFinancialService::class)->summary($villa)['cost_breakdown']['materials'];
        $this->assertEquals($beforeMat + 1000.00, $afterIssue);
    }

    public function test_rbac_customer_portal_and_public_website_security(): void
    {
        // 1. Public website leaks zero financial data and excludes non-public projects
        $site = $this->getJson('/api/v1/public/arkan-engineering/site')->assertOk()->json();
        $this->assertNotEmpty($site['portfolio']);
        foreach ($site['portfolio'] as $proj) {
            $this->assertArrayNotHasKey('original_contract_value', $proj);
            $this->assertArrayNotHasKey('budget', $proj);
            $this->assertArrayNotHasKey('estimated_cost', $proj);
        }

        // 2. Public lead capture works
        $this->postJson('/api/v1/public/arkan-engineering/leads', [
            'name' => 'عميل موقع جديد',
            'phone' => '01055667788',
            'request_type' => 'inspection',
        ])->assertCreated();

        // 3. Site Engineer cannot view profit reports or approve payroll
        $engineer = User::where('email', 'engineer@arkan.eg')->firstOrFail();
        Sanctum::actingAs($engineer);
        $this->getJson('/api/v1/reports/project-profitability')->assertForbidden();

        // 4. Customer Portal sees own project only and hides internal costs/profits
        $client = User::where('email', 'client@arkan.eg')->firstOrFail();
        Sanctum::actingAs($client);
        $portalProjects = $this->getJson('/api/v1/portal/projects')->assertOk()->json('data');
        $this->assertCount(1, $portalProjects);
        $villaId = $portalProjects[0]['id'];

        $portalDetail = $this->getJson("/api/v1/portal/projects/{$villaId}")->assertOk()->json();
        $this->assertEquals(850000.00, $portalDetail['project']['contract_value']);
        $this->assertArrayNotHasKey('actual_recognized_costs', $portalDetail['project']);
        $this->assertArrayNotHasKey('expected_project_profit', $portalDetail['project']);
        $this->assertArrayNotHasKey('cost_breakdown', $portalDetail);
    }

    public function test_ai_assistant_demo_mode_permissions_and_safety(): void
    {
        $owner = User::where('email', 'owner@arkan.eg')->firstOrFail();
        Sanctum::actingAs($owner);

        // Profit query returns exact Villa numbers from live DB
        $res = $this->postJson('/api/v1/ai/chat', ['message' => 'مشروع الفيلا هيكسبنا كام؟'])->assertOk()->json();
        $this->assertStringContainsString('170,000', $res['reply']);
        $this->assertTrue($res['metadata']['is_demo_mode']);

        // Read-only guard rejects mutations
        $mut = $this->postJson('/api/v1/ai/chat', ['message' => 'احذف فاتورة مشروع الفيلا'])->assertOk()->json();
        $this->assertTrue($mut['metadata']['read_only']);

        // Structural safety disclaimer
        $safety = $this->postJson('/api/v1/ai/chat', ['message' => 'هل يمكن إزالة عمود خرساني في التصميم الإنشائي؟'])->assertOk()->json();
        $this->assertTrue($safety['metadata']['disclaimer']);

        // Site Engineer is blocked from AI profit queries
        $engineer = User::where('email', 'engineer@arkan.eg')->firstOrFail();
        Sanctum::actingAs($engineer);
        $denied = $this->postJson('/api/v1/ai/chat', ['message' => 'كام صافي الربح المتوقع من مشروع الفيلا؟'])->assertOk()->json();
        $this->assertTrue($denied['metadata']['forbidden']);
    }
}
