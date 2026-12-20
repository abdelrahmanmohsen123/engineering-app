<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('type', 20)->default('individual'); // individual | company
            $table->string('tax_number', 50)->nullable();
            $table->string('source', 60)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'name']);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('source', 60)->default('website');
            $table->string('request_type', 40)->default('quotation'); // quotation | inspection | contact
            $table->string('project_type', 60)->nullable();
            $table->string('location')->nullable();
            $table->decimal('estimated_area', 10, 2)->nullable();
            $table->decimal('estimated_budget', 15, 2)->nullable();
            $table->string('status', 30)->default('new');
            $table->text('notes')->nullable();
            $table->foreignId('converted_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name');
            $table->string('type', 50)->default('finishing');
            $table->string('status', 30)->default('in_progress');
            $table->foreignId('project_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('site_engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('location')->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('area_sqm', 10, 2)->nullable();
            $table->decimal('original_contract_value', 15, 2)->default(0);
            $table->decimal('approved_change_orders_value', 15, 2)->default(0);
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('estimated_cost_to_complete', 15, 2)->default(0);
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('expected_end_date')->nullable();
            $table->date('actual_handover_date')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_public_portfolio')->default(false);
            $table->string('cover_image_url')->nullable();
            $table->string('before_image_url')->nullable();
            $table->string('after_image_url')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('contract_number', 50);
            $table->string('title');
            $table->decimal('contract_value', 15, 2)->default(0);
            $table->date('signed_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('scope_of_work')->nullable();
            $table->string('status', 30)->default('active');
            $table->string('file_url')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'project_id']);
        });

        Schema::create('change_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->string('status', 30)->default('pending'); // pending | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('client_approved_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'project_id', 'status']);
        });

        Schema::create('project_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(1);
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('weight', 5, 2)->default(10.00);
            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'project_id']);
        });

        Schema::create('boq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stage_id')->nullable()->constrained('project_stages')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_approved')->default(false);
            $table->string('item_name');
            $table->string('category', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('m2');
            $table->decimal('quantity', 15, 4)->default(0);
            $table->decimal('estimated_unit_cost', 15, 2)->default(0);
            $table->decimal('unit_sell_price', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('total_sell', 15, 2)->default(0);
            $table->decimal('expected_margin_pct', 5, 2)->default(0);
            $table->timestamps();
            $table->index(['company_id', 'project_id', 'version']);
        });

        Schema::create('daily_site_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('report_date');
            $table->text('work_summary');
            $table->unsignedInteger('workers_count')->default(0);
            $table->text('materials_used_summary')->nullable();
            $table->text('issues')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'project_id', 'report_date']);
        });

        Schema::create('project_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stage_id')->nullable()->constrained('project_stages')->nullOnDelete();
            $table->string('title');
            $table->string('category', 30)->default('progress'); // progress | before | after | contract | drawing | document
            $table->string('file_url');
            $table->boolean('is_visible_to_client')->default(true);
            $table->boolean('is_public_portfolio')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'project_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_media');
        Schema::dropIfExists('daily_site_reports');
        Schema::dropIfExists('boq_items');
        Schema::dropIfExists('project_stages');
        Schema::dropIfExists('change_orders');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('customers');
    }
};
