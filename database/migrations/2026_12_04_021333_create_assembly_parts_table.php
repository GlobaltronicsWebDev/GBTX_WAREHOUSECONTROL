<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assembly_parts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assembly_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->foreignId('source_stock_transaction_line_id')->nullable()->constrained('stock_transaction_lines')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['assembly_id', 'inventory_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('assembly_parts')->exists()) {
            throw new RuntimeException('Cannot remove assembly part history while entries exist.');
        }

        Schema::dropIfExists('assembly_parts');
    }
};
