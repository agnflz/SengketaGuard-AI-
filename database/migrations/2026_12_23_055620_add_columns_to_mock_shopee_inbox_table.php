<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mock_shopee_inbox', function (Blueprint $table) {
            $table->foreignId('case_id')
                ->after('id')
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
        });
    }

    public function down(): void
    {
        Schema::table('mock_shopee_inbox', function (Blueprint $table) {
            $table->dropForeign(['case_id']);
            $table->dropUnique(['external_ticket_id']);

            $table->dropColumn([
                'case_id',
                'external_ticket_id',
                'order_id',
                'subject',
                'message',
                'payload',
                'status',
                'sent_at',
                'received_at',
            ]);
        });
    }
};
