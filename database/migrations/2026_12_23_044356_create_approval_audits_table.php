<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('case_id')
                ->constrained('dispute_cases')
                ->cascadeOnDelete();

            $table->foreignId('acted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action');
            $table->text('notes')->nullable();
            $table->string('previous_status')->nullable();
            $table->string('new_status')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_audits');
    }
};
