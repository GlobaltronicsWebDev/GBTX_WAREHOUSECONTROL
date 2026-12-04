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
        Schema::create('assemblies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finished_inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('stock_out_id')->nullable()->unique()->constrained('stock_transactions')->restrictOnDelete();
            $table->foreignId('stock_in_id')->nullable()->unique()->constrained('stock_transactions')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('assemblies')->exists()) {
            throw new RuntimeException('Cannot remove assembly history while entries exist.');
        }

        Schema::dropIfExists('assemblies');
    }
};
