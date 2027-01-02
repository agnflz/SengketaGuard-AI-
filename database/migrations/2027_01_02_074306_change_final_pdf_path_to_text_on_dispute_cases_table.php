
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->text('final_pdf_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->string('final_pdf_path')->nullable()->change();
        });
    }
};
