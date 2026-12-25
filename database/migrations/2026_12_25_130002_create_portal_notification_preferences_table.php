<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('portal_notification_preferences')) {
            return;
        }

        Schema::create('portal_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('digest_enabled')->default(true);
            $table->boolean('attendance_alerts')->default(true);
            $table->boolean('homework_alerts')->default(true);
            $table->boolean('exam_alerts')->default(true);
            $table->boolean('result_alerts')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_notification_preferences');
    }
};
