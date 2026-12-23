<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->string('csv_file_path')->nullable()->after('transaction_data');
        });
    }

    public function down(): void
    {
        Schema::table('dispute_cases', function (Blueprint $table) {
            $table->dropColumn('csv_file_path');
        });
    }
};
