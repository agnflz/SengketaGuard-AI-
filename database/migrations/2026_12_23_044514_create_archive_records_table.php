<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mock_shopee_inbox', function (Blueprint $table) {
            $table->id();

            $table->foreignId('case_id')
                ->constrained('dispute_cases')
                ->cascadeOnDelete();

            $table->string('external_ticket_id')->nullable()->unique();
            $table->string('order_id')->nullable();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            $table->string('status')->default('received');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('received_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mock_shopee_inbox');
    }
};
