<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_request_replies')) {
            return;
        }

        Schema::create('student_request_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_request_id')->constrained('student_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_request_replies');
    }
};
