<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_activity_logs', function (Blueprint $table) {
            $table->id();

            // Relasi dengan kasus sengketa
            $table->foreignId('case_id')
                ->constrained('dispute_cases')
                ->cascadeOnDelete();

            // Informasi aktivitas AI
            $table->string('activity_type');
            $table->string('activity_status')->default('pending');
            $table->string('tool_name')->nullable();

            // Detail proses dan hasil
            $table->text('description')->nullable();
            $table->json('input_data')->nullable();
            $table->json('output_data')->nullable();

            // Informasi waktu proses
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_activity_logs');
    }
};
