<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('billable_categories')) {
            Schema::create('billable_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->string('category_type', 40)->default('tuition');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('billable_items')) {
            Schema::create('billable_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('billable_category_id')->constrained('billable_categories')->restrictOnDelete();
                $table->string('code', 80)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->text('description_en')->nullable();
                $table->text('description_ar')->nullable();
                $table->string('billing_frequency', 30)->default('annual');
                $table->string('source_module', 50)->nullable();
                $table->string('external_account_code', 60)->nullable();
                $table->boolean('is_mandatory')->default(false);
                $table->boolean('allow_installments')->default(true);
                $table->boolean('allow_discounts')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['billable_category_id', 'is_active']);
                $table->index('source_module');
            });
        }

        if (! Schema::hasTable('price_lists')) {
            Schema::create('price_lists', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('educational_stage_id')->nullable()->constrained('educational_stages')->nullOnDelete();
                $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
                $table->string('study_system', 60)->nullable();
                $table->string('code', 80)->unique();
                $table->string('name_en');
                $table->string('name_ar');
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 30)->default('draft');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->char('currency_code', 3)->default('USD');
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['academic_year_id', 'branch_id', 'status'], 'price_lists_scope_status_idx');
                $table->index(['effective_from', 'effective_to'], 'price_lists_effective_dates_idx');
            });
        }

        if (! Schema::hasTable('price_list_items')) {
            Schema::create('price_list_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('price_list_id')->constrained('price_lists')->cascadeOnDelete();
                $table->foreignId('billable_item_id')->constrained('billable_items')->restrictOnDelete();
                $table->foreignId('educational_stage_id')->nullable()->constrained('educational_stages')->nullOnDelete();
                $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->nullOnDelete();
                $table->string('study_system_code', 60)->nullable();
                $table->string('student_category_code', 40)->nullable();
                $table->decimal('price', 12, 2);
                $table->decimal('min_amount', 12, 2)->nullable();
                $table->decimal('max_amount', 12, 2)->nullable();
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['price_list_id', 'billable_item_id', 'is_active'], 'pli_list_item_active_idx');
                $table->index(['educational_stage_id', 'grade_level_id'], 'pli_stage_grade_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('price_list_items');
        Schema::dropIfExists('price_lists');
        Schema::dropIfExists('billable_items');
        Schema::dropIfExists('billable_categories');
    }
};
