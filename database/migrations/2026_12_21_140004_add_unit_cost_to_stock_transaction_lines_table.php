<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transaction_lines', function (Blueprint $table): void {
            $table->decimal('unit_cost_php', 14, 4)->nullable()->after('unit_of_measurement');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transaction_lines', function (Blueprint $table): void {
            $table->dropColumn('unit_cost_php');
        });
    }
};
