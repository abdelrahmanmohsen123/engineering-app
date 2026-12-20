<?php

namespace Database\Seeders;

use App\Models\BoqItem;
use App\Models\Branch;
use App\Models\CmsItem;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\DailySiteReport;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Lead;
use App\Models\Material;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\ProjectStage;
use App\Models\SubcontractorClaim;
use App\Models\Supplier;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Worker;
use App\Services\AccountingService;
use App\Services\ErpTransactionService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(AccountingService $accounting, ErpTransactionService $erp, TenantContext $tenant): void
    {
        $tenant->bypass(true);

        // 0. Super Admin (Platform level)
        User::firstOrCreate(
            ['email' => 'superadmin@buildflow.app'],
            [
                'name' => 'مدير المنصة - Super Admin',
                'password' => 'Demo@12345',
                'role' => 'super_admin',
                'phone' => '01000000000',
                'locale' => 'ar',
                'is_active' => true,
            ]
        );

        // 1. Primary Demo Company: ARKAN Engineering
        $arkan = Company::create([
            'name' => 'أركان للهندسة والتشطيبات',
            'name_en' => 'ARKAN Engineering',
            'slug' => 'arkan-engineering',
            'primary_color' => '#0F2942',
            'secondary_color' => '#475569',
            'accent_color' => '#0D9488',
            'phone' => '+20 100 555 2027',
            'whatsapp' => '201005552027',
            'email' => 'info@arkan-engineering.eg',
            'address' => 'شارع التسعين الشمالي، التجمع الخامس، القاهرة الجديدة',
            'tax_number' => '412-889-102',
            'currency' => 'EGP',
            'tax_rate' => 0.00,
            'plan' => 'enterprise',
            'invoice_prefix' => 'ARK',
            'invoice_footer' => 'شكرًا لتعاملكم مع أركان للهندسة والتشطيبات - جميع الأعمال تخضع للضمان الهندسي المعتمد.',
            'cms_settings' => [
                'hero_title' => 'نحول رؤيتك الهندسية إلى واقع فاخر بدقة ومواعيد التزام حقيقية',
                'hero_subtitle' => 'أركان للهندسة والتشطيبات — تصميم معماري، تشطيبات فاخرة، مقاولات متكاملة، وإشراف هندسي بأعلى المعايير في مصر.',
                'years_experience' => 14,
                'completed_projects_count' => 185,
                'engineers_count' => 28,
            ],
        ]);

        $accounting->seedDefaultChartOfAccounts($arkan);

        // Branches (3)
        $bCairo = Branch::create(['company_id' => $arkan->id, 'name' => 'فرع التجمع الخامس (المقر الرئيسي)', 'code' => 'CAI-HQ', 'address' => 'التجمع الخامس، القاهرة الجديدة', 'phone' => '01005552027']);
        $bZayed = Branch::create(['company_id' => $arkan->id, 'name' => 'فرع الشيخ زايد', 'code' => 'GIZ-ZYD', 'address' => 'أركان بلازا، الشيخ زايد', 'phone' => '01005552028']);
        $bDamietta = Branch::create(['company_id' => $arkan->id, 'name' => 'فرع دمياط الجديدة', 'code' => 'DAM-NEW', 'address' => 'الحي المركزي، دمياط الجديدة', 'phone' => '01005552029']);

        // Treasuries
        $cashAcc = $accounting->accountByCode($arkan->id, '1010');
        $bankAcc = $accounting->accountByCode($arkan->id, '1020');

        $mainCash = Treasury::create([
            'company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'الخزينة الرئيسية - التجمع',
            'type' => 'cash', 'account_id' => $cashAcc->id, 'opening_balance' => 1500000, 'current_balance' => 1500000,
        ]);
        $nbeBank = Treasury::create([
            'company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'حساب البنك الأهلي المصري',
            'type' => 'bank', 'account_id' => $bankAcc->id, 'bank_name' => 'NBE', 'account_number' => '100234987654',
            'opening_balance' => 3500000, 'current_balance' => 3500000,
        ]);

        // Opening Capital Journal Entry (Balanced)
        $accounting->postJournalEntry(
            companyId: $arkan->id,
            entryDate: '2026-01-01',
            description: 'رصيد افتتاحي رأس المال والخزائن',
            lines: [
                ['account_code' => '1010', 'debit' => 1500000, 'credit' => 0],
                ['account_code' => '1020', 'debit' => 3500000, 'credit' => 0],
                ['account_code' => '3010', 'debit' => 0, 'credit' => 5000000],
            ],
            referenceType: 'opening_balance',
            idempotencyKey: 'arkan_opening_capital'
        );

        // Users for every role
        $owner = User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'م. عبدالرحمن الشريف', 'email' => 'owner@arkan.eg', 'password' => 'Demo@12345', 'role' => 'company_owner', 'phone' => '01010000001']);
        User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'أ. سارة المنصور', 'email' => 'admin@arkan.eg', 'password' => 'Demo@12345', 'role' => 'admin', 'phone' => '01010000002']);
        User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'أ. محمود فتحي (محاسب)', 'email' => 'accountant@arkan.eg', 'password' => 'Demo@12345', 'role' => 'accountant', 'phone' => '01010000003']);
        $pm = User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'م. كريم طارق (مدير مشروعات)', 'email' => 'pm@arkan.eg', 'password' => 'Demo@12345', 'role' => 'project_manager', 'phone' => '01010000004']);
        $eng = User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'م. يوسف حسن (مهندس موقع)', 'email' => 'engineer@arkan.eg', 'password' => 'Demo@12345', 'role' => 'site_engineer', 'phone' => '01010000005']);
        User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'أ. ندى سمير (HR)', 'email' => 'hr@arkan.eg', 'password' => 'Demo@12345', 'role' => 'hr', 'phone' => '01010000006']);
        User::create(['company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'name' => 'أ. حازم عادل (مشتريات)', 'email' => 'purchasing@arkan.eg', 'password' => 'Demo@12345', 'role' => 'purchasing_officer', 'phone' => '01010000007']);
        User::create(['company_id' => $arkan->id, 'branch_id' => $bZayed->id, 'name' => 'م. عمر خالد (موظف)', 'email' => 'employee@arkan.eg', 'password' => 'Demo@12345', 'role' => 'employee', 'phone' => '01010000008']);

        // 25 Egyptian Customers
        $customerNames = [
            'أحمد محمود', 'د. طارق السعيد', 'شركة النخيل للاستثمار العقاري', 'م. هاني عبدالعزيز', 'د. رانيا حسام',
            'شركة الأفق للتطوير التجاري', 'أ. مصطفى الشناوي', 'م. وليد جمال', 'أ. نهال سامي', 'د. شريف كامل',
            'شركة المعادي الطبية', 'أ. إسلام نبيل', 'م. تامر فؤاد', 'أ. ياسمين عادل', 'أ. خالد الدسوقي',
            'م. عمرو البلتاجي', 'أ. ميادة إبراهيم', 'شركة رويال للمطاعم', 'د. محمد الزيات', 'أ. أيمن راشد',
            'أ. هبة الله مجدي', 'م. حسام الدين علي', 'أ. علاء الجندي', 'أ. دعاء السعدني', 'شركة جرين فالي',
        ];

        $customers = [];
        foreach ($customerNames as $idx => $name) {
            $customers[] = Customer::create([
                'company_id' => $arkan->id,
                'branch_id' => [$bCairo->id, $bZayed->id, $bDamietta->id][$idx % 3],
                'name' => $name,
                'phone' => '010' . str_pad((string) (20000000 + $idx), 8, '0', STR_PAD_LEFT),
                'whatsapp' => '2010' . str_pad((string) (20000000 + $idx), 8, '0', STR_PAD_LEFT),
                'email' => "client{$idx}@example.eg",
                'address' => ['التجمع الخامس', 'الشيخ زايد', 'مدينة نصر', 'دمياط الجديدة', 'المعادي'][$idx % 5],
                'type' => str_starts_with($name, 'شركة') ? 'company' : 'individual',
                'source' => ['website', 'referral', 'instagram', 'whatsapp'][$idx % 4],
            ]);
        }

        // Client Portal User for Customer #0 (أحمد محمود)
        User::create([
            'company_id' => $arkan->id,
            'customer_id' => $customers[0]->id,
            'name' => 'أحمد محمود (عميل)',
            'email' => 'client@arkan.eg',
            'password' => 'Demo@12345',
            'role' => 'client',
            'phone' => $customers[0]->phone,
        ]);

        // Leads
        Lead::create(['company_id' => $arkan->id, 'name' => 'أ. باسم رؤوف', 'phone' => '01122334455', 'request_type' => 'inspection', 'project_type' => 'تشطيبات', 'location' => 'مدينتي', 'estimated_area' => 240, 'estimated_budget' => 650000, 'status' => 'new']);
        Lead::create(['company_id' => $arkan->id, 'name' => 'د. سلمى نادر', 'phone' => '01233445566', 'request_type' => 'quotation', 'project_type' => 'تصميم داخلي', 'location' => 'الزمالك', 'estimated_area' => 180, 'estimated_budget' => 420000, 'status' => 'contacted']);

        // 20 Suppliers + 8 Subcontractors
        $suppliers = [];
        $supplierSpecs = ['خامات السباكة', 'خامات الكهرباء', 'أسمنت ومواد بناء', 'دهانات وجوتن', 'سيراميك وبورسلين', 'أخشاب وأبواب', 'رخام وجرانيت', 'ألوميتال وزجاج', 'جبس بورد', 'أدوات صحية'];
        for ($i = 0; $i < 20; $i++) {
            $suppliers[] = Supplier::create([
                'company_id' => $arkan->id,
                'name' => 'مورد ' . $supplierSpecs[$i % 10] . ' #' . ($i + 1),
                'type' => 'supplier',
                'specialty' => $supplierSpecs[$i % 10],
                'phone' => '011' . str_pad((string) (30000000 + $i), 8, '0', STR_PAD_LEFT),
                'payment_terms' => '30 يوم',
            ]);
        }
        $subcontractors = [];
        $subSpecs = ['مقاول كهرباء', 'مقاول سباكة', 'مقاول تكييف مركزي', 'مقاول ألوميتال', 'مقاول رخام', 'مقاول نجارة وأبواب', 'مقاول جبس بورد', 'مقاول واجهات'];
        for ($i = 0; $i < 8; $i++) {
            $subcontractors[] = Supplier::create([
                'company_id' => $arkan->id,
                'name' => 'شركة ' . $subSpecs[$i] . ' المتحدة',
                'type' => 'subcontractor',
                'specialty' => $subSpecs[$i],
                'phone' => '012' . str_pad((string) (40000000 + $i), 8, '0', STR_PAD_LEFT),
                'payment_terms' => 'مستخلصات شهرية',
            ]);
        }

        // 100 Materials
        $matCategories = ['سباكة', 'كهرباء', 'محارة ومباني', 'دهانات', 'أرضيات وسيراميك', 'نجارة وأخشاب', 'جبس بورد', 'عزل', 'أدوات صحية', 'إضاءة'];
        $materials = [];
        for ($i = 0; $i < 100; $i++) {
            $cat = $matCategories[$i % 10];
            $price = 150 + (($i % 20) * 85);
            $materials[] = Material::create([
                'company_id' => $arkan->id,
                'name' => "خامة {$cat} - صنف " . ($i + 1),
                'sku' => 'MAT-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'category' => $cat,
                'unit' => ['قطعة', 'متر', 'شيكارة', 'بستلة', 'م2'][$i % 5],
                'default_supplier_id' => $suppliers[$i % 20]->id,
                'last_purchase_price' => $price,
                'average_cost' => $price,
                'stock_quantity' => 500,
                'reorder_level' => 25,
            ]);
        }

        // 45 Workers
        $crafts = ['نجار', 'كهربائي', 'سباك', 'عامل تأسيس', 'نقاش', 'مبلط', 'حداد', 'عامل بناء', 'عامل عام'];
        $workers = [];
        for ($i = 0; $i < 45; $i++) {
            $workers[] = Worker::create([
                'company_id' => $arkan->id,
                'name' => 'الأسطى ' . ['محمد', 'علي', 'حسن', 'سيد', 'رمضان', 'إبراهيم', 'مصطفى', 'أشرف', 'جمال'][$i % 9] . ' ' . ($i + 1),
                'phone' => '015' . str_pad((string) (50000000 + $i), 8, '0', STR_PAD_LEFT),
                'craft' => $crafts[$i % 9],
                'pay_type' => 'daily',
                'default_rate' => 400 + (($i % 5) * 50),
            ]);
        }

        // 12 Employees
        $empTitles = ['مهندس معماري أول', 'مهندس تصميم داخلي', 'مهندس مكتب فني', 'مهندس موقع', 'محاسب تكاليف', 'مسؤول مشتريات', 'أخصائي موارد بشرية', 'مهندس إشراف', 'منسق مشروعات', 'مصمم 3D', 'محاسب عملاء', 'مدير إداري'];
        for ($i = 0; $i < 12; $i++) {
            Employee::create([
                'company_id' => $arkan->id,
                'branch_id' => [$bCairo->id, $bZayed->id, $bDamietta->id][$i % 3],
                'name' => 'الموظف ' . ($i + 1) . ' - ' . $empTitles[$i],
                'job_title' => $empTitles[$i],
                'department' => $i < 4 ? 'الهندسة والتصميم' : ($i < 8 ? 'التنفيذ والمشروعات' : 'المالية والإدارة'),
                'basic_salary' => 12000 + ($i * 1500),
                'allowances' => 2500,
                'hire_date' => '2025-01-15',
            ]);
        }

        // =========================================================================
        // 15 PROJECTS — Project #1 is the EXACT Reference Benchmark (PRJ-2027-001)
        // =========================================================================
        $villa = Project::create([
            'company_id' => $arkan->id,
            'branch_id' => $bCairo->id,
            'customer_id' => $customers[0]->id, // أحمد محمود
            'code' => 'PRJ-2027-001',
            'name' => 'مشروع فيلا التجمع الخامس',
            'type' => 'finishing',
            'status' => 'in_progress',
            'project_manager_id' => $pm->id,
            'site_engineer_id' => $eng->id,
            'location' => 'التجمع الخامس - كمبوند أليجريا',
            'area_sqm' => 420,
            'original_contract_value' => 850000.00,
            'approved_change_orders_value' => 0.00,
            'estimated_cost' => 680000.00,
            'budget' => 680000.00,
            'estimated_cost_to_complete' => 210000.00,
            'completion_percentage' => 65.00,
            'start_date' => '2026-08-01',
            'expected_end_date' => '2027-03-01',
            'description' => 'تشطيب سوبر لوكس متكامل لفيلا سكنية بالتجمع الخامس تشمل أعمال التأسيس والسباكة والكهرباء والرخام والنجارة واللاندسكيب.',
            'is_public_portfolio' => true,
            'cover_image_url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200',
            'before_image_url' => 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?w=800',
            'after_image_url' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800',
        ]);

        Contract::create([
            'company_id' => $arkan->id, 'project_id' => $villa->id, 'customer_id' => $customers[0]->id,
            'contract_number' => 'CNT-PRJ-2027-001', 'title' => 'عقد تشطيب فيلا التجمع الخامس',
            'contract_value' => 850000.00, 'signed_date' => '2026-07-25', 'status' => 'active',
        ]);

        // Weighted stages summing to 65% completion
        $villaStages = [
            ['المعاينة والتصميم', 10, 100, 'approved'],
            ['التكسير والتأسيس', 15, 100, 'approved'],
            ['السباكة والكهرباء', 20, 100, 'approved'],
            ['المحارة والعزل', 15, 100, 'completed'],
            ['الأرضيات والرخام', 15, 33.33, 'in_progress'],
            ['الدهانات والنجارة', 15, 0, 'pending'],
            ['التشطيبات النهائية والتسليم', 10, 0, 'pending'],
        ];
        foreach ($villaStages as $idx => [$sName, $w, $pct, $st]) {
            ProjectStage::create([
                'company_id' => $arkan->id, 'project_id' => $villa->id, 'name' => $sName,
                'sort_order' => $idx + 1, 'responsible_user_id' => $eng->id,
                'weight' => $w, 'budget' => round(680000 * ($w / 100), 2),
                'completion_percentage' => $pct, 'status' => $st,
            ]);
        }

        // BOQ for Villa
        BoqItem::create(['company_id' => $arkan->id, 'project_id' => $villa->id, 'version' => 1, 'is_approved' => true, 'item_name' => 'تأسيس سباكة ألماني BR', 'category' => 'سباكة', 'unit' => 'حمام', 'quantity' => 5, 'estimated_unit_cost' => 18000, 'unit_sell_price' => 24000, 'total_cost' => 90000, 'total_sell' => 120000, 'expected_margin_pct' => 25]);
        BoqItem::create(['company_id' => $arkan->id, 'project_id' => $villa->id, 'version' => 1, 'is_approved' => true, 'item_name' => 'توريد وتركيب بورسلين إسباني', 'category' => 'أرضيات', 'unit' => 'م2', 'quantity' => 320, 'estimated_unit_cost' => 650, 'unit_sell_price' => 850, 'total_cost' => 208000, 'total_sell' => 272000, 'expected_margin_pct' => 23.53]);

        DailySiteReport::create([
            'company_id' => $arkan->id, 'project_id' => $villa->id, 'engineer_id' => $eng->id,
            'report_date' => now()->subDays(1)->toDateString(),
            'work_summary' => 'تم الانتهاء من تركيب رخام الاستقبال بنسبة 80% واختبار ضغط مواسير السباكة للدور العلوي.',
            'workers_count' => 14, 'materials_used_summary' => '45 شيكارة أسمنت أبيض + 60 م2 رخام جلالة',
        ]);

        ProjectMedia::create([
            'company_id' => $arkan->id, 'project_id' => $villa->id, 'title' => 'واجهة الفيلا بعد التنفيذ',
            'category' => 'after', 'file_url' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800',
            'is_visible_to_client' => true, 'is_public_portfolio' => true, 'uploaded_by' => $eng->id,
        ]);

        // --- Villa Reference Financial Transactions (Exact Match!) ---
        // 1) Sales Invoices = 650,000 (400k + 250k)
        $vInv1 = Invoice::create([
            'company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'project_id' => $villa->id, 'customer_id' => $customers[0]->id,
            'invoice_type' => 'progress_billing', 'invoice_number' => 'ARK-2027-0001', 'issue_date' => '2026-09-01', 'due_date' => '2026-09-15',
            'subtotal' => 400000, 'discount' => 0, 'tax_amount' => 0, 'total' => 400000, 'status' => 'draft', 'created_by' => $owner->id,
        ]);
        InvoiceItem::create(['company_id' => $arkan->id, 'invoice_id' => $vInv1->id, 'description' => 'دفعة تعاقد وتأسيس سباكة وكهرباء', 'unit' => 'دفعة', 'quantity' => 1, 'unit_price' => 400000, 'line_total' => 400000]);
        $erp->postInvoice($vInv1, $owner->id);

        $vInv2 = Invoice::create([
            'company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'project_id' => $villa->id, 'customer_id' => $customers[0]->id,
            'invoice_type' => 'progress_billing', 'invoice_number' => 'ARK-2027-0002', 'issue_date' => '2026-11-01', 'due_date' => '2026-11-20',
            'subtotal' => 250000, 'discount' => 0, 'tax_amount' => 0, 'total' => 250000, 'status' => 'draft', 'created_by' => $owner->id,
        ]);
        InvoiceItem::create(['company_id' => $arkan->id, 'invoice_id' => $vInv2->id, 'description' => 'مستخلص أعمال المحارة والأرضيات', 'unit' => 'دفعة', 'quantity' => 1, 'unit_price' => 250000, 'line_total' => 250000]);
        $erp->postInvoice($vInv2, $owner->id);

        // 2) Customer Payments = 500,000 (400k + 100k) -> Receivable = 150,000
        $erp->recordPayment([
            'company_id' => $arkan->id, 'treasury_id' => $nbeBank->id, 'project_id' => $villa->id,
            'invoice_id' => $vInv1->id, 'customer_id' => $customers[0]->id, 'payment_type' => 'receipt',
            'amount' => 400000, 'payment_date' => '2026-09-05', 'idempotency_key' => 'villa_pay_1', 'notes' => 'تحصيل الدفعة الأولى فيلا التجمع',
        ], $owner->id);
        $erp->recordPayment([
            'company_id' => $arkan->id, 'treasury_id' => $nbeBank->id, 'project_id' => $villa->id,
            'invoice_id' => $vInv2->id, 'customer_id' => $customers[0]->id, 'payment_type' => 'receipt',
            'amount' => 100000, 'payment_date' => '2026-11-10', 'idempotency_key' => 'villa_pay_2', 'notes' => 'تحصيل جزئي الدفعة الثانية فيلا التجمع',
        ], $owner->id);

        // 3) Materials Cost = 300,000 (180k plumbing + 120k flooring direct site)
        $erp->recordMaterialMovement([
            'company_id' => $arkan->id, 'material_id' => $materials[0]->id, 'project_id' => $villa->id,
            'supplier_id' => $suppliers[0]->id, 'movement_type' => 'purchase_direct_site',
            'quantity' => 180, 'unit_cost' => 1000, 'movement_date' => '2026-09-15', 'notes' => 'توريد خامات سباكة فيلا التجمع',
        ], $owner->id);
        $erp->recordMaterialMovement([
            'company_id' => $arkan->id, 'material_id' => $materials[4]->id, 'project_id' => $villa->id,
            'supplier_id' => $suppliers[4]->id, 'movement_type' => 'purchase_direct_site',
            'quantity' => 120, 'unit_cost' => 1000, 'movement_date' => '2026-10-10', 'notes' => 'توريد بورسلين ورخام فيلا التجمع',
        ], $owner->id);

        // 4) Labor Cost = 100,000 (via WorkerTimesheets)
        for ($d = 0; $d < 10; $d++) {
            $erp->recordWorkerTimesheet([
                'company_id' => $arkan->id, 'worker_id' => $workers[$d]->id, 'project_id' => $villa->id,
                'work_date' => now()->subDays(20 - $d)->toDateString(), 'units_completed' => 20, 'rate_applied' => 500,
                'notes' => 'يوميات تنفيذ فيلا التجمع الخامس',
            ], $eng->id);
        }

        // 5) Subcontractor Cost = 50,000
        $vClaim = SubcontractorClaim::create([
            'company_id' => $arkan->id, 'project_id' => $villa->id, 'supplier_id' => $subcontractors[2]->id,
            'claim_number' => 'CLM-2027-0001', 'title' => 'مستخلص تأسيس التكييف المركزي - فيلا التجمع',
            'gross_amount' => 50000, 'retention_amount' => 0, 'deductions' => 0, 'net_amount' => 50000,
            'status' => 'draft', 'claim_date' => '2026-10-20',
        ]);
        $erp->approveSubcontractorClaim($vClaim, $owner->id);

        // 6) Other Direct Expenses = 20,000 (approved cash -> counts in Paid Project Costs)
        $vExp = Expense::create([
            'company_id' => $arkan->id, 'branch_id' => $bCairo->id, 'project_id' => $villa->id,
            'treasury_id' => $mainCash->id, 'category' => 'نقل خامات ومعدات', 'amount' => 20000,
            'expense_date' => '2026-10-25', 'payment_method' => 'cash', 'responsible_user_id' => $eng->id,
            'notes' => 'نقل مخلفات ومعدات موقع فيلا التجمع', 'status' => 'pending',
        ]);
        $erp->approveExpense($vExp, $owner->id);

        // 7) Outflow Payments for Villa Costs = 370,000 (+ 20,000 expense = 390,000 Total Paid -> 80,000 Unpaid Liabilities, 110,000 Net Cash Flow)
        $erp->recordPayment([
            'company_id' => $arkan->id, 'treasury_id' => $nbeBank->id, 'project_id' => $villa->id,
            'supplier_id' => $suppliers[0]->id, 'payment_type' => 'voucher', 'amount' => 250000,
            'payment_date' => '2026-10-15', 'idempotency_key' => 'villa_sup_pay_1', 'notes' => 'سداد جزء من مستحقات مورد الخامات',
        ], $owner->id);
        $erp->recordPayment([
            'company_id' => $arkan->id, 'treasury_id' => $mainCash->id, 'project_id' => $villa->id,
            'worker_id' => $workers[0]->id, 'payment_type' => 'worker_settlement', 'amount' => 80000,
            'payment_date' => '2026-11-05', 'idempotency_key' => 'villa_wrk_pay_1', 'notes' => 'تقفيل يوميات عمال فيلا التجمع',
        ], $owner->id);
        $erp->recordPayment([
            'company_id' => $arkan->id, 'treasury_id' => $nbeBank->id, 'project_id' => $villa->id,
            'supplier_id' => $subcontractors[2]->id, 'subcontractor_claim_id' => $vClaim->id,
            'payment_type' => 'voucher', 'amount' => 40000, 'payment_date' => '2026-11-12',
            'idempotency_key' => 'villa_sub_pay_1', 'notes' => 'دفعة مقاول التكييف المركزي',
        ], $owner->id);

        // --- Remaining 14 Realistic Egyptian Projects ---
        $otherProjects = [
            ['تشطيب شقة بمدينة نصر', 'finishing', 'in_progress', 320000, 240000, 70000, 72, 'مدينة نصر', true],
            ['تصميم وتنفيذ مكتب إداري بالشيخ زايد', 'interior_design', 'in_progress', 475000, 360000, 120000, 58, 'الشيخ زايد', true],
            ['تشطيب فيلا بدمياط الجديدة', 'finishing', 'in_progress', 1250000, 950000, 420000, 48, 'دمياط الجديدة', true],
            ['تصميم داخلي لمطعم رويال', 'interior_design', 'completed', 280000, 195000, 0, 100, 'المعادي', true],
            ['تنفيذ واجهات مبنى تجاري', 'contracting', 'in_progress', 620000, 480000, 210000, 52, 'التجمع الخامس', true],
            ['تشطيب عيادة طبية متكاملة', 'finishing', 'handed_over', 380000, 285000, 0, 100, 'مصر الجديدة', true],
            ['تصميم معماري وإشراف هندسي', 'supervision', 'in_progress', 150000, 90000, 30000, 60, 'الشيخ زايد', false],
            ['تشطيب دوبلكس بالرحاب', 'finishing', 'in_progress', 540000, 420000, 180000, 55, 'الرحاب', false],
            ['تجهيز مقر شركة تقنية بالقرية الذكية', 'contracting', 'in_progress', 920000, 710000, 290000, 62, 'القرية الذكية', true],
            ['ترميم وصيانة فيلا بالمعادي', 'renovation', 'completed', 210000, 155000, 0, 100, 'المعادي', false],
            ['تشطيب صيدلية كبرى بالتجمع', 'finishing', 'in_progress', 310000, 230000, 95000, 50, 'التجمع الخامس', false],
            ['تصميم داخلي لفندق بوتيك بالساحل', 'interior_design', 'planned', 1450000, 1100000, 1100000, 10, 'الساحل الشمالي', false],
            ['إنشاء وتشطيب مستودع إداري بالعاشر', 'contracting', 'in_progress', 780000, 610000, 260000, 45, 'العاشر من رمضان', false],
            ['تشطيب شقة فاخرة بالزمالك', 'finishing', 'on_hold', 490000, 380000, 190000, 35, 'الزمالك', false],
        ];

        $seededProjects = [$villa];
        foreach ($otherProjects as $idx => [$pName, $pType, $pStatus, $pVal, $pBudget, $pEtc, $pPct, $pLoc, $isPub]) {
            $p = Project::create([
                'company_id' => $arkan->id,
                'branch_id' => [$bCairo->id, $bZayed->id, $bDamietta->id][$idx % 3],
                'customer_id' => $customers[($idx + 1) % 25]->id,
                'code' => 'PRJ-2027-' . str_pad((string) ($idx + 2), 3, '0', STR_PAD_LEFT),
                'name' => $pName, 'type' => $pType, 'status' => $pStatus,
                'project_manager_id' => $pm->id, 'site_engineer_id' => $eng->id,
                'location' => $pLoc, 'area_sqm' => 160 + ($idx * 35),
                'original_contract_value' => $pVal, 'budget' => $pBudget, 'estimated_cost' => $pBudget,
                'estimated_cost_to_complete' => $pEtc, 'completion_percentage' => $pPct,
                'start_date' => now()->subDays(90 - ($idx * 3))->toDateString(),
                'expected_end_date' => now()->addDays(45 + ($idx * 10))->toDateString(),
                'is_public_portfolio' => $isPub,
                'cover_image_url' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=1200',
                'before_image_url' => 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?w=800',
                'after_image_url' => 'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?w=800',
            ]);
            $seededProjects[] = $p;

            // Create 4 sales invoices + partial payments per project (60+ total sales invoices)
            for ($k = 1; $k <= 4; $k++) {
                $invAmt = round($pVal * 0.18, 2);
                $inv = Invoice::create([
                    'company_id' => $arkan->id, 'project_id' => $p->id, 'customer_id' => $p->customer_id,
                    'invoice_type' => 'sales', 'invoice_number' => sprintf('ARK-2027-%02d%02d', $idx + 2, $k),
                    'issue_date' => now()->subDays(75 - ($k * 15))->toDateString(),
                    'due_date' => now()->subDays(60 - ($k * 15))->toDateString(),
                    'subtotal' => $invAmt, 'total' => $invAmt, 'status' => 'draft', 'created_by' => $owner->id,
                ]);
                InvoiceItem::create(['company_id' => $arkan->id, 'invoice_id' => $inv->id, 'description' => "دفعة تنفيذ #{$k} - {$pName}", 'quantity' => 1, 'unit_price' => $invAmt, 'line_total' => $invAmt]);
                $erp->postInvoice($inv, $owner->id);

                if ($k <= 3) {
                    $erp->recordPayment([
                        'company_id' => $arkan->id, 'treasury_id' => $nbeBank->id, 'project_id' => $p->id,
                        'invoice_id' => $inv->id, 'customer_id' => $p->customer_id, 'payment_type' => 'receipt',
                        'amount' => $invAmt, 'payment_date' => now()->subDays(70 - ($k * 15))->toDateString(),
                        'idempotency_key' => "p{$p->id}_inv{$k}_pay",
                    ], $owner->id);
                }
            }

            // Create 6 purchase invoices per project (80+ total purchase invoices)
            for ($m = 1; $m <= 6; $m++) {
                $pAmt = round(($pBudget * 0.06), 2);
                $pInv = Invoice::create([
                    'company_id' => $arkan->id, 'project_id' => $p->id, 'supplier_id' => $suppliers[($idx + $m) % 20]->id,
                    'invoice_type' => 'purchase', 'invoice_number' => sprintf('PINV-2027-%02d%02d', $idx + 2, $m),
                    'issue_date' => now()->subDays(60 - ($m * 7))->toDateString(),
                    'due_date' => now()->subDays(30 - ($m * 7))->toDateString(),
                    'subtotal' => $pAmt, 'total' => $pAmt, 'status' => 'draft', 'created_by' => $owner->id,
                ]);
                InvoiceItem::create(['company_id' => $arkan->id, 'invoice_id' => $pInv->id, 'description' => "توريد خامات - {$pName}", 'quantity' => 1, 'unit_price' => $pAmt, 'line_total' => $pAmt]);
                $erp->postInvoice($pInv, $owner->id);
            }
        }

        // Make Project #3 (شقة مدينة نصر) slightly over-budget to trigger real Early-Warning Budget Overrun Alert!
        $overProj = $seededProjects[1];
        $overProj->update(['estimated_cost_to_complete' => 195000]);

        // 150 Expenses (project + admin)
        $expCats = ['نقل خامات', 'مواصلات', 'إيجار المكتب', 'كهرباء وإنترنت', 'معدات', 'صيانة', 'تسويق', 'ضيافة', 'رسوم وتراخيص'];
        for ($e = 0; $e < 150; $e++) {
            $isProj = $e % 3 !== 0;
            $exp = Expense::create([
                'company_id' => $arkan->id,
                'branch_id' => [$bCairo->id, $bZayed->id, $bDamietta->id][$e % 3],
                'project_id' => $isProj ? $seededProjects[1 + ($e % 14)]->id : null,
                'treasury_id' => $mainCash->id,
                'category' => $expCats[$e % count($expCats)],
                'amount' => 450 + (($e % 10) * 250),
                'expense_date' => now()->subDays($e % 85)->toDateString(),
                'payment_method' => 'cash',
                'responsible_user_id' => $eng->id,
                'notes' => 'مصروف تشغيلي #' . ($e + 1),
                'status' => 'pending',
            ]);
            if ($e < 135) {
                $erp->approveExpense($exp, $owner->id);
            }
        }

        // 90 Days of Worker Timesheets across projects (excluding Villa to preserve exact benchmark!)
        for ($day = 0; $day < 90; $day++) {
            $erp->recordWorkerTimesheet([
                'company_id' => $arkan->id,
                'worker_id' => $workers[10 + ($day % 35)]->id,
                'project_id' => $seededProjects[1 + ($day % 14)]->id,
                'work_date' => now()->subDays($day)->toDateString(),
                'attendance_status' => 'present',
                'units_completed' => 1,
            ], $eng->id);
        }

        // CMS Content for ARKAN Public Website
        $cmsRows = [
            ['service', 'التشطيبات الفاخرة المتكاملة', 'تسليم مفتاح', 'تنفيذ أعمال التشطيبات الداخلية والخارجية بأعلى جودة وإشراف هندسي يومي.', 5],
            ['service', 'التصميم المعماري والداخلي', 'رسومات 3D وتنفيذية', 'تصميمات عصرية مدروسة وظيفيًا وجماليًا مع مقايسات كميات دقيقة.', 5],
            ['service', 'المقاولات والإنشاءات', 'سكني وتجاري', 'إدارة وتنفيذ المشروعات السكنية والإدارية والتجارية وفق الجداول الزمنية.', 5],
            ['service', 'الإشراف الهندسي وإدارة التكاليف', 'تحكم كامل بالميزانية', 'متابعة فنية ومالية لحظية تضمن عدم تجاوز الميزانية وجودة التنفيذ.', 5],
            ['team', 'م. عبدالرحمن الشريف', 'المؤسس والمدير التنفيذي', 'خبرة 14 عامًا في إدارة مشروعات التشطيبات والمقاولات الكبرى.', null],
            ['team', 'م. كريم طارق', 'مدير المشروعات', 'متخصص في تخطيط المشروعات وضبط الجودة والجدول الزمني.', null],
            ['team', 'م. يوسف حسن', 'مهندس موقع أول', 'إشراف ميداني يومي وتوثيق مراحل التنفيذ.', null],
            ['testimonial', 'أحمد محمود - مالك فيلا التجمع الخامس', 'تشطيب فيلا سكنية', 'التزام رائع بالمواعيد وشفافية كاملة في الحسابات والفواتير عبر بوابة العملاء.', 5],
            ['testimonial', 'د. طارق السعيد - عيادة مصر الجديدة', 'تشطيب طبي', 'أفضل مكتب هندسي تعاملت معه من حيث الجودة والمتابعة بالصور يوميًا.', 5],
            ['faq', 'كيف أتابع مراحل تنفيذ مشروعي؟', null, 'يحصل كل عميل على حساب خاص في بوابة العملاء لمتابعة نسب الإنجاز والصور والفواتير والمدفوعات لحظيًا.', null],
            ['faq', 'هل يتم تقديم مقايسة تفصيلية قبل التعاقد؟', null, 'نعم، نقوم بعمل معاينة هندسية وإعداد جدول كميات BOQ مفصل بالأسعار والمدد الزمنية.', null],
            ['blog', 'كيف تتحكم في ميزانية تشطيب فيلتك دون مفاجآت؟', 'إدارة التكاليف', 'دليل عملي من مهندسي أركان لتخطيط جدول الكميات ومراقبة الخامات والعمالة.', null],
        ];
        foreach ($cmsRows as $idx => [$t, $title, $sub, $content, $rating]) {
            CmsItem::create([
                'company_id' => $arkan->id, 'item_type' => $t, 'title' => $title,
                'subtitle' => $sub, 'content' => $content, 'rating' => $rating,
                'sort_order' => $idx + 1, 'is_published' => true,
            ]);
        }

        // =========================================================================
        // 2. Second Tenant Company (For Multi-Tenant Isolation Testing)
        // =========================================================================
        $mimar = Company::create([
            'name' => 'معمار للمقاولات الحديثة',
            'name_en' => 'Mimar Contracting',
            'slug' => 'mimar-contracting',
            'primary_color' => '#1E3A5F',
            'accent_color' => '#D97706',
            'currency' => 'EGP',
            'plan' => 'professional',
        ]);
        $accounting->seedDefaultChartOfAccounts($mimar);
        $mBranch = Branch::create(['company_id' => $mimar->id, 'name' => 'فرع الإسكندرية', 'code' => 'ALX-1']);
        User::create([
            'company_id' => $mimar->id, 'branch_id' => $mBranch->id,
            'name' => 'م. شادي منصور', 'email' => 'owner@mimar.eg',
            'password' => 'Demo@12345', 'role' => 'company_owner',
        ]);
        $mCust = Customer::create(['company_id' => $mimar->id, 'name' => 'عميل شركة معمار الخاص', 'phone' => '01099998888']);
        Project::create([
            'company_id' => $mimar->id, 'branch_id' => $mBranch->id, 'customer_id' => $mCust->id,
            'code' => 'MIM-2027-001', 'name' => 'برج سموحة السكني (سري لمعمار)',
            'type' => 'contracting', 'status' => 'in_progress',
            'original_contract_value' => 2500000, 'budget' => 2000000, 'estimated_cost_to_complete' => 1500000,
        ]);

        $tenant->reset();
    }
}
