<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->string('logo_url')->nullable();
            $table->string('primary_color', 20)->default('#0F2942');
            $table->string('secondary_color', 20)->default('#475569');
            $table->string('accent_color', 20)->default('#0D9488');
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('tax_number')->nullable();
            $table->string('currency', 10)->default('EGP');
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->string('plan', 30)->default('premium');
            $table->boolean('is_active')->default(true);
            $table->string('invoice_prefix', 20)->default('INV');
            $table->text('invoice_footer')->nullable();
            $table->json('ai_settings')->nullable();
            $table->json('cms_settings')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'is_active']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $table->unsignedBigInteger('customer_id')->nullable()->after('branch_id');
            $table->string('role', 40)->default('employee')->after('email');
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('locale', 10)->default('ar')->after('phone');
            $table->boolean('is_active')->default(true)->after('locale');
            $table->json('allowed_project_ids')->nullable()->after('is_active');
            $table->json('allowed_branch_ids')->nullable()->after('allowed_project_ids');
            $table->json('permissions_override')->nullable()->after('allowed_branch_ids');
            $table->index(['company_id', 'role']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80);
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropForeign(['branch_id']);
            $table->dropColumn([
                'company_id', 'branch_id', 'customer_id', 'role', 'phone',
                'locale', 'is_active', 'allowed_project_ids', 'allowed_branch_ids', 'permissions_override',
            ]);
        });
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
    }
};
