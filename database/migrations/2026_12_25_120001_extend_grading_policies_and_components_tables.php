<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('grading_policies')) {
            Schema::table('grading_policies', function (Blueprint $table): void {
                if (! Schema::hasColumn('grading_policies', 'version')) {
                    $table->unsignedInteger('version')->default(1)->after('status');
                }
                if (! Schema::hasColumn('grading_policies', 'parent_policy_id')) {
                    $table->foreignId('parent_policy_id')
                        ->nullable()
                        ->after('version')
                        ->constrained('grading_policies')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('grading_policies', 'annual_aggregation_rule')) {
                    $table->string('annual_aggregation_rule', 50)
                        ->default('weighted_average')
                        ->after('parent_policy_id');
                }
                if (! Schema::hasColumn('grading_policies', 'class_rank_enabled')) {
                    $table->boolean('class_rank_enabled')->default(false)->after('annual_aggregation_rule');
                }
                if (! Schema::hasColumn('grading_policies', 'is_locked')) {
                    $table->boolean('is_locked')->default(false)->after('class_rank_enabled');
                }
            });
        }

        if (Schema::hasTable('grading_components')) {
            Schema::table('grading_components', function (Blueprint $table): void {
                if (! Schema::hasColumn('grading_components', 'min_score_threshold')) {
                    $table->decimal('min_score_threshold', 6, 2)->nullable()->after('weight');
                }
                if (! Schema::hasColumn('grading_components', 'is_required')) {
                    $table->boolean('is_required')->default(true)->after('min_score_threshold');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('grading_components')) {
            Schema::table('grading_components', function (Blueprint $table): void {
                if (Schema::hasColumn('grading_components', 'is_required')) {
                    $table->dropColumn('is_required');
                }
                if (Schema::hasColumn('grading_components', 'min_score_threshold')) {
                    $table->dropColumn('min_score_threshold');
                }
            });
        }

        if (Schema::hasTable('grading_policies')) {
            Schema::table('grading_policies', function (Blueprint $table): void {
                if (Schema::hasColumn('grading_policies', 'is_locked')) {
                    $table->dropColumn('is_locked');
                }
                if (Schema::hasColumn('grading_policies', 'class_rank_enabled')) {
                    $table->dropColumn('class_rank_enabled');
                }
                if (Schema::hasColumn('grading_policies', 'annual_aggregation_rule')) {
                    $table->dropColumn('annual_aggregation_rule');
                }
                if (Schema::hasColumn('grading_policies', 'parent_policy_id')) {
                    $table->dropConstrainedForeignId('parent_policy_id');
                }
                if (Schema::hasColumn('grading_policies', 'version')) {
                    $table->dropColumn('version');
                }
            });
        }
    }
};
