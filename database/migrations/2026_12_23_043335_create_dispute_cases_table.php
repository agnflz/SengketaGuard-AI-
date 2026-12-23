
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispute_cases', function (Blueprint $table) {
            $table->id();

            // Pemilik kasus
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Identitas kasus
            $table->string('case_code')->unique();
            $table->string('marketplace')->default('shopee');
            $table->string('order_id')->nullable();

            // Informasi sengketa
            $table->string('dispute_category')->nullable();
            $table->text('claim_reason')->nullable();
            $table->dateTime('deadline')->nullable();

            // Informasi keuangan
            $table->decimal('sales_amount', 15, 2)->default(0);
            $table->decimal('marketplace_fee', 15, 2)->default(0);
            $table->decimal('expected_payout', 15, 2)->default(0);
            $table->decimal('actual_payout', 15, 2)->default(0);
            $table->decimal('discrepancy_amount', 15, 2)->default(0);

            // Data transaksi hasil pembacaan CSV
            $table->json('transaction_data')->nullable();

            // Hasil AI
            $table->text('ai_recommendation')->nullable();
            $table->longText('appeal_text')->nullable();
            $table->string('final_pdf_path')->nullable();

            // Status proses kasus
            $table->string('status')->default('draft');

            $table->dateTime('submitted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_cases');
    }
};
